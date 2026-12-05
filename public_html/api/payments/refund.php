<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$paymentId = (int) ($input['payment_id'] ?? 0);
$amount = round((float) ($input['amount'] ?? 0), 2);
$reason = trim((string) ($input['reason'] ?? ''));
if (!$paymentId || $amount <= 0) errorResponse('Payment and positive refund amount are required.', 422);
if ($reason === '') errorResponse('Refund reason is required.', 422);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $action = strtolower(trim((string) ($input['action'] ?? 'request')));

    $paymentStmt = $db->prepare('SELECT * FROM payments WHERE id=:id');
    $paymentStmt->execute([':id' => $paymentId]);
    $payment = $paymentStmt->fetch();
    if (!$payment) throw new InvalidArgumentException('Payment not found.');
    requirePatientScope($user, (int) $payment['patient_id']);

    if ($action === 'request') {
        requirePermission('request_refunds');
        $refundStmt = $db->prepare("
            INSERT INTO financial_refunds
                (original_payment_id, invoice_id, patient_id, refund_amount, refund_date,
                 refund_method, reason, status, requested_by)
            VALUES (:payment_id, :invoice_id, :patient_id, :amount, NOW(), :method, :reason, 'requested', :actor)
        ");
        $refundStmt->execute([
            ':payment_id' => $paymentId,
            ':invoice_id' => isset($input['invoice_id']) ? (int) $input['invoice_id'] : null,
            ':patient_id' => (int) $payment['patient_id'],
            ':amount' => $amount,
            ':method' => strtolower(trim((string) ($input['refund_method'] ?? 'cash'))),
            ':reason' => $reason,
            ':actor' => (int) $user['id'],
        ]);
        $refundId = (int) $db->lastInsertId();
        logAudit((int) $user['id'], (int) $payment['patient_id'], 'refund_requested', 'refund', $refundId, null, ['payment_id' => $paymentId, 'amount' => $amount]);
    } else {
        $refundId = (int) ($input['refund_id'] ?? 0);
        if (!$refundId) throw new InvalidArgumentException('Refund ID is required.');
        $refundStmt = $db->prepare('SELECT * FROM financial_refunds WHERE id=:id');
        $refundStmt->execute([':id' => $refundId]);
        $refund = $refundStmt->fetch();
        if (!$refund) throw new InvalidArgumentException('Refund not found.');
        if ((int) $refund['original_payment_id'] !== $paymentId) throw new InvalidArgumentException('Refund does not belong to this payment.');

        $refundedStmt = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds WHERE original_payment_id=:id AND status='processed'");
        $refundedStmt->execute([':id' => $paymentId]);
        $alreadyRefunded = (float) $refundedStmt->fetchColumn();
        $refundAmount = (float) $refund['refund_amount'];
        if ($alreadyRefunded + $refundAmount > (float) $payment['amount'] + 0.001) {
            throw new InvalidArgumentException('Refund exceeds the refundable payment amount.');
        }

        if ($action === 'approve') {
            requirePermission('approve_refunds');
            if ((string) $refund['status'] !== 'requested') throw new InvalidArgumentException('Refund is not in requested status.');
            $db->prepare("UPDATE financial_refunds SET status='approved', approved_by=:actor, approved_at=NOW() WHERE id=:id")
                ->execute([':actor' => (int) $user['id'], ':id' => $refundId]);
            logAudit((int) $user['id'], (int) $payment['patient_id'], 'refund_approved', 'refund', $refundId);
        } elseif ($action === 'process') {
            requirePermission('process_refunds');
            if ((string) $refund['status'] !== 'approved') throw new InvalidArgumentException('Refund must be approved before processing.');
            $db->prepare("UPDATE financial_refunds SET status='processed', processed_by=:actor, processed_at=NOW(), refund_date=NOW() WHERE id=:id")
                ->execute([':actor' => (int) $user['id'], ':id' => $refundId]);
            $db->prepare("UPDATE payments SET status='partially_refunded' WHERE id=:id")->execute([':id' => $paymentId]);
            if (!empty($refund['invoice_id'])) {
                $invoiceId = (int) $refund['invoice_id'];
                $invoiceStmt = $db->prepare('SELECT total FROM invoices WHERE id=:id');
                $invoiceStmt->execute([':id' => $invoiceId]);
                $invoice = $invoiceStmt->fetch();
                if ($invoice) {
                    $allocatedStmt = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE invoice_id=:id');
                    $allocatedStmt->execute([':id' => $invoiceId]);
                    $allocated = (float) $allocatedStmt->fetchColumn();
                    $processedRefundStmt = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds WHERE invoice_id=:id AND status='processed'");
                    $processedRefundStmt->execute([':id' => $invoiceId]);
                    $processedRefund = (float) $processedRefundStmt->fetchColumn();
                    $due = round(max(0, (float) $invoice['total'] - $allocated + $processedRefund), 2);
                    $paid = round(max(0, $allocated - $processedRefund), 2);
                    $status = $due <= 0.001 ? 'paid' : ($paid > 0 ? 'partially_paid' : 'issued');
                    $db->prepare("UPDATE invoices SET paid_amount=:paid, due_amount=:due, status=:status, updated_at=NOW() WHERE id=:id")
                        ->execute([':paid' => $paid, ':due' => $due, ':status' => $status, ':id' => $invoiceId]);
                }
            }
            logAudit((int) $user['id'], (int) $payment['patient_id'], 'refund_processed', 'refund', $refundId, null, ['amount' => $refundAmount]);
        } else {
            throw new InvalidArgumentException('Unsupported refund action.');
        }
    }

    $db->commit();
    $refundStatus = $action === 'request' ? 'requested' : ($action === 'approve' ? 'approved' : 'processed');
    successResponse(['refund_id' => $refundId, 'status' => $refundStatus], 'Refund workflow updated');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Refund error: ' . $e->getMessage());
    errorResponse('Unable to process refund.', 500);
}
