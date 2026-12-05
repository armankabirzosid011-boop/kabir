<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
requirePermission('allocate_payments');
$input = getJsonInput();
$paymentId = (int) ($input['payment_id'] ?? 0);
$invoiceId = (int) ($input['invoice_id'] ?? 0);
$amount = round((float) ($input['amount'] ?? 0), 2);
if (!$paymentId || !$invoiceId || $amount <= 0) errorResponse('Payment, invoice and positive allocation amount are required.', 422);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $paymentStmt = $db->prepare('SELECT * FROM payments WHERE id=:id');
    $paymentStmt->execute([':id' => $paymentId]);
    $payment = $paymentStmt->fetch();
    if (!$payment) throw new InvalidArgumentException('Payment not found.');
    requirePatientScope($user, (int) $payment['patient_id']);

    $invoiceStmt = $db->prepare('SELECT * FROM invoices WHERE id=:id');
    $invoiceStmt->execute([':id' => $invoiceId]);
    $invoice = $invoiceStmt->fetch();
    if (!$invoice) throw new InvalidArgumentException('Invoice not found.');
    if ((int) $invoice['patient_id'] !== (int) $payment['patient_id']) {
        throw new InvalidArgumentException('Payment and invoice belong to different patients.');
    }

    $allocatedStmt = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE payment_id=:id');
    $allocatedStmt->execute([':id' => $paymentId]);
    $allocatedByPayment = (float) $allocatedStmt->fetchColumn();
    $availablePayment = round((float) $payment['amount'] - $allocatedByPayment, 2);
    if ($amount > $availablePayment + 0.001) throw new InvalidArgumentException('Allocation exceeds the payment unallocated balance.');

    $invoiceAllocatedStmt = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE invoice_id=:id');
    $invoiceAllocatedStmt->execute([':id' => $invoiceId]);
    $invoiceAllocated = (float) $invoiceAllocatedStmt->fetchColumn();
    $refundStmt = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds WHERE invoice_id=:id AND status='processed'");
    $refundStmt->execute([':id' => $invoiceId]);
    $refunded = (float) $refundStmt->fetchColumn();
    $invoiceOutstanding = round((float) $invoice['total'] - $invoiceAllocated + $refunded, 2);
    if ($amount > $invoiceOutstanding + 0.001) throw new InvalidArgumentException('Allocation exceeds the invoice outstanding balance.');

    $db->prepare("
        INSERT INTO payment_allocations
            (payment_id, invoice_id, invoice_item_id, allocated_amount, allocated_by)
        VALUES (:payment_id, :invoice_id, :item_id, :amount, :allocated_by)
    ")->execute([
        ':payment_id' => $paymentId,
        ':invoice_id' => $invoiceId,
        ':item_id' => isset($input['invoice_item_id']) ? (int) $input['invoice_item_id'] : null,
        ':amount' => $amount,
        ':allocated_by' => (int) $user['id'],
    ]);
    $db->prepare('UPDATE payments SET unallocated_amount=:amount WHERE id=:id')
        ->execute([':amount' => round($availablePayment - $amount, 2), ':id' => $paymentId]);
    $invoicePaidStmt = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE invoice_id=:id');
    $invoicePaidStmt->execute([':id' => $invoiceId]);
    $invoicePaid = (float) $invoicePaidStmt->fetchColumn();
    $invoiceDue = round(max(0, (float) $invoice['total'] - $invoicePaid + $refunded), 2);
    $invoiceStatus = $invoiceDue <= 0.001 ? 'paid' : ($invoicePaid > 0 ? 'partially_paid' : 'issued');
    $db->prepare("UPDATE invoices SET paid_amount=:paid, due_amount=:due, status=:status, updated_at=NOW() WHERE id=:id")
        ->execute([
            ':paid' => max(0, $invoicePaid - $refunded),
            ':due' => $invoiceDue,
            ':status' => $invoiceStatus,
            ':id' => $invoiceId,
        ]);
    logAudit((int) $user['id'], (int) $payment['patient_id'], 'payment_allocated', 'payment', $paymentId, null, [
        'invoice_id' => $invoiceId,
        'amount' => $amount,
    ]);
    $db->commit();
    successResponse(['payment_id' => $paymentId, 'invoice_id' => $invoiceId, 'allocated_amount' => $amount], 'Payment allocated');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Payment allocation error: ' . $e->getMessage());
    errorResponse('Unable to allocate payment.', 500);
}
