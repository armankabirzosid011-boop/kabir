<?php
/**
 * Payments API - Create
 * 
 * POST /api/payments/create.php
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();

$missing = validateRequired($input, ['patient_id', 'amount', 'payment_date']);
if ($missing) {
    errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
}
requirePatientScope($user, (int) $input['patient_id']);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    requirePermission('process_payments');

    $amount = round((float) $input['amount'], 2);
    if ($amount <= 0) throw new InvalidArgumentException('Payment amount must be greater than zero.');
    $patientId = (int) $input['patient_id'];
    $method = strtolower(trim((string) ($input['payment_method'] ?? 'cash')));
    if (!in_array($method, ['cash', 'card', 'bank_transfer', 'bkash', 'nagad', 'other'], true)) {
        throw new InvalidArgumentException('Unsupported payment method.');
    }
    $idempotencyKey = trim((string) ($input['idempotency_key'] ?? $input['idempotencyKey'] ?? ''));
    $externalReference = trim((string) ($input['external_reference'] ?? $input['reference'] ?? $input['reference_number'] ?? ''));
    if ($idempotencyKey !== '') {
        $dup = $db->prepare('SELECT * FROM payments WHERE idempotency_key=:key LIMIT 1');
        $dup->execute([':key' => $idempotencyKey]);
        $existingPayment = $dup->fetch();
        if ($existingPayment) {
            $db->commit();
            successResponse(['id' => (int) $existingPayment['id'], 'duplicate_reused' => true], 'Existing payment reused');
        }
    }

    $year = date('Y');
    $count = (int) $db->query("SELECT COUNT(*) FROM payments WHERE YEAR(payment_date)={$year}")->fetchColumn();
    $transactionReference = 'PAY-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
    $n = 0;
    do {
        $check = $db->prepare('SELECT id FROM payments WHERE transaction_reference=:ref LIMIT 1');
        $check->execute([':ref' => $transactionReference]);
        if (!$check->fetch()) break;
        $n++;
        $transactionReference = 'PAY-' . $year . '-' . str_pad((string) ($count + $n + 1), 6, '0', STR_PAD_LEFT);
    } while ($n < 100);

    $stmt = $db->prepare('
        INSERT INTO payments (
            patient_id, payment_type, payment_method, amount, discount, reference_number,
            transaction_reference, external_reference, source, currency, unallocated_amount,
            idempotency_key, payment_date, notes, received_by, status
        )
        VALUES (
            :patient_id, :payment_type, :payment_method, :amount, :discount, :reference_number,
            :transaction_reference, :external_reference, :source, :currency, :unallocated_amount,
            :idempotency_key, :payment_date, :notes, :received_by, :status
        )
    ');
    $stmt->execute([
        ':patient_id' => $patientId,
        ':payment_type' => $input['payment_type'] ?? $input['source'] ?? 'manual',
        ':payment_method' => $method,
        ':amount' => $amount,
        ':discount' => (float)($input['discount'] ?? 0),
        ':reference_number' => $externalReference ?: null,
        ':transaction_reference' => $transactionReference,
        ':external_reference' => $externalReference ?: null,
        ':source' => trim((string) ($input['source'] ?? 'manual')),
        ':currency' => 'BDT',
        ':unallocated_amount' => $amount,
        ':idempotency_key' => $idempotencyKey ?: null,
        ':payment_date' => $input['payment_date'],
        ':notes' => $input['notes'] ?? null,
        ':received_by' => $user['id'],
        ':status' => 'completed',
    ]);
    $paymentId = (int)$db->lastInsertId();
    $remaining = $amount;

    $allocations = $input['allocations'] ?? [];
    if (!is_array($allocations) && isset($input['invoice_id'])) {
        $allocations = [['invoice_id' => (int) $input['invoice_id'], 'amount' => $amount]];
    }
    foreach ($allocations as $allocation) {
        $invoiceId = (int) ($allocation['invoice_id'] ?? 0);
        $allocatedAmount = round((float) ($allocation['amount'] ?? 0), 2);
        if ($invoiceId <= 0 || $allocatedAmount <= 0) continue;
        if ($allocatedAmount > $remaining + 0.001) throw new InvalidArgumentException('Payment cannot be allocated above its available amount.');

        $invoiceStmt = $db->prepare('SELECT * FROM invoices WHERE id=:id');
        $invoiceStmt->execute([':id' => $invoiceId]);
        $invoice = $invoiceStmt->fetch();
        if (!$invoice) throw new InvalidArgumentException('Invoice not found.');
        if ((int) $invoice['patient_id'] !== $patientId) throw new InvalidArgumentException('Invoice does not belong to the selected patient.');

        $paidStmt = $db->prepare("
            SELECT COALESCE(SUM(allocated_amount),0)
            FROM payment_allocations
            WHERE invoice_id=:invoice_id
        ");
        $paidStmt->execute([':invoice_id' => $invoiceId]);
        $allocated = (float) $paidStmt->fetchColumn();
        $refundStmt = $db->prepare("
            SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds
            WHERE invoice_id=:invoice_id AND status='processed'
        ");
        $refundStmt->execute([':invoice_id' => $invoiceId]);
        $refunded = (float) $refundStmt->fetchColumn();
        $outstanding = round((float) $invoice['total'] - $allocated + $refunded, 2);
        if ($allocatedAmount > $outstanding + 0.001) throw new InvalidArgumentException('Payment allocation exceeds the invoice outstanding balance.');

        $db->prepare("
            INSERT INTO payment_allocations
                (payment_id, invoice_id, invoice_item_id, allocated_amount, allocated_by)
            VALUES (:payment_id, :invoice_id, :item_id, :amount, :allocated_by)
        ")->execute([
            ':payment_id' => $paymentId,
            ':invoice_id' => $invoiceId,
            ':item_id' => isset($allocation['invoice_item_id']) ? (int) $allocation['invoice_item_id'] : null,
            ':amount' => $allocatedAmount,
            ':allocated_by' => (int) $user['id'],
        ]);
        $remaining = round($remaining - $allocatedAmount, 2);
        $invoiceAllocatedNowStmt = $db->prepare('
            SELECT COALESCE(SUM(allocated_amount),0)
            FROM payment_allocations
            WHERE invoice_id=:invoice_id
        ');
        $invoiceAllocatedNowStmt->execute([':invoice_id' => $invoiceId]);
        $invoiceAllocatedNow = (float) $invoiceAllocatedNowStmt->fetchColumn();
        $invoiceRefundNowStmt = $db->prepare("
            SELECT COALESCE(SUM(refund_amount),0)
            FROM financial_refunds
            WHERE invoice_id=:invoice_id AND status='processed'
        ");
        $invoiceRefundNowStmt->execute([':invoice_id' => $invoiceId]);
        $invoiceRefundNow = (float) $invoiceRefundNowStmt->fetchColumn();
        $invoicePaidNow = round($invoiceAllocatedNow - $invoiceRefundNow, 2);
        $invoiceDueNow = round(max(0, (float) $invoice['total'] - $invoiceAllocatedNow + $invoiceRefundNow), 2);
        $invoiceStatusNow = $invoiceDueNow <= 0.001 ? 'paid'
            : ($invoiceAllocatedNow > 0 ? 'partially_paid' : 'issued');
        $db->prepare("
            UPDATE invoices
            SET paid_amount=:paid_amount, due_amount=:due_amount, status=:status, updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':paid_amount' => max(0, $invoicePaidNow),
            ':due_amount' => $invoiceDueNow,
            ':status' => $invoiceStatusNow,
            ':id' => $invoiceId,
        ]);
    }
    $db->prepare('UPDATE payments SET unallocated_amount=:amount WHERE id=:id')
        ->execute([':amount' => $remaining, ':id' => $paymentId]);

    $receiptNumber = 'RCPT-' . $year . '-' . str_pad((string) ($paymentId), 7, '0', STR_PAD_LEFT);
    $invoiceIdForReceipt = isset($allocations[0]['invoice_id']) ? (int) $allocations[0]['invoice_id'] : null;
    $db->prepare("
        INSERT INTO financial_receipts
            (receipt_number, payment_id, patient_id, amount_received, payment_method, received_by, invoice_id)
        VALUES (:receipt_number, :payment_id, :patient_id, :amount, :method, :received_by, :invoice_id)
    ")->execute([
        ':receipt_number' => $receiptNumber,
        ':payment_id' => $paymentId,
        ':patient_id' => $patientId,
        ':amount' => $amount,
        ':method' => $method,
        ':received_by' => (int) $user['id'],
        ':invoice_id' => $invoiceIdForReceipt,
    ]);

    $db->commit();
    logAudit($user['id'], $patientId, 'payment_received', 'payment', $paymentId, null, [
        'amount' => $amount,
        'transaction_reference' => $transactionReference,
    ]);
    successResponse(['id' => $paymentId, 'transaction_reference' => $transactionReference, 'unallocated_amount' => $remaining], 'Payment recorded successfully');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Create payment error: ' . $e->getMessage());
    errorResponse('Failed to record payment', 500);
}
