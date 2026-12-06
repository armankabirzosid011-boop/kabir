<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$invoiceId = (int) ($input['invoice_id'] ?? 0);
$amount = round((float) ($input['amount'] ?? 0), 2);
$patientId = (int) ($input['patient_id'] ?? 0);
if (!$invoiceId || $amount <= 0) errorResponse('Invoice and a positive payment amount are required.', 422);

try {
    requirePermission('collect_investigation_payment');
    $db = Database::getInstance();
    $db->beginTransaction();

    $invoiceStmt = $db->prepare("
        SELECT * FROM invoices
        WHERE id=:id AND source_module='investigation'
        FOR UPDATE
    ");
    $invoiceStmt->execute([':id' => $invoiceId]);
    $invoice = $invoiceStmt->fetch();
    if (!$invoice) throw new InvalidArgumentException('Investigation invoice not found.');
    requirePatientScope($user, (int) $invoice['patient_id']);
    if ($patientId && $patientId !== (int) $invoice['patient_id']) throw new InvalidArgumentException('Patient does not match the invoice.');

    $method = strtolower(trim((string) ($input['payment_method'] ?? $input['method'] ?? 'cash')));
    if (!in_array($method, ['cash', 'bank_transfer', 'card', 'bkash', 'nagad', 'other'], true)) {
        throw new InvalidArgumentException('Unsupported payment method.');
    }
    $idempotencyKey = trim((string) ($input['idempotency_key'] ?? ''));
    if ($idempotencyKey !== '') {
        $dup = $db->prepare('SELECT * FROM payments WHERE idempotency_key=:key LIMIT 1');
        $dup->execute([':key' => $idempotencyKey]);
        $existing = $dup->fetch();
        if ($existing) {
            $db->commit();
            successResponse(['id' => (int) $existing['id'], 'transaction_reference' => $existing['transaction_reference'], 'duplicate_reused' => true], 'Existing payment reused');
        }
    }

    $allocatedStmt = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE invoice_id=:id');
    $allocatedStmt->execute([':id' => $invoiceId]);
    $allocated = (float) $allocatedStmt->fetchColumn();
    $refundStmt = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds WHERE invoice_id=:id AND status='processed'");
    $refundStmt->execute([':id' => $invoiceId]);
    $refunded = (float) $refundStmt->fetchColumn();
    $outstanding = round(max(0, (float) $invoice['total'] - $allocated + $refunded), 2);
    if ($amount > $outstanding + 0.001) throw new InvalidArgumentException('Payment cannot exceed the investigation invoice outstanding balance.');

    $year = date('Y');
    $countStmt = $db->prepare('SELECT COUNT(*) FROM payments WHERE YEAR(payment_date)=:year');
    $countStmt->execute([':year' => $year]);
    $count = (int) $countStmt->fetchColumn();
    $reference = 'PAY-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
    $check = $db->prepare('SELECT id FROM payments WHERE transaction_reference=:reference');
    $check->execute([':reference' => $reference]);
    if ($check->fetch()) $reference = 'PAY-' . $year . '-' . str_pad((string) ($count + 2), 6, '0', STR_PAD_LEFT);
    $externalReference = trim((string) ($input['transaction_reference'] ?? $input['external_reference'] ?? '')) ?: null;

    $paymentInsert = $db->prepare("
        INSERT INTO payments
            (patient_id, payment_type, payment_method, amount, discount, reference_number,
             transaction_reference, external_reference, source, currency, unallocated_amount,
             idempotency_key, payment_date, notes, received_by, status)
        VALUES
            (:patient_id, 'investigation', :method, :amount, 0, :external_reference,
             :transaction_reference, :external_reference, 'investigation', 'BDT', 0,
             :idempotency_key, NOW(), :notes, :received_by, 'completed')
    ");
    $paymentInsert->execute([
        ':patient_id' => (int) $invoice['patient_id'],
        ':method' => $method,
        ':amount' => $amount,
        ':external_reference' => $externalReference,
        ':transaction_reference' => $reference,
        ':idempotency_key' => $idempotencyKey ?: null,
        ':notes' => trim((string) ($input['notes'] ?? '')) ?: null,
        ':received_by' => (int) $user['id'],
    ]);
    $paymentId = (int) $db->lastInsertId();

    $linkStmt = $db->prepare('
        SELECT invoice_item_id
        FROM investigation_financial_links
        WHERE invoice_id=:invoice_id
        ORDER BY investigation_id
    ');
    $linkStmt->execute([':invoice_id' => $invoiceId]);
    $links = $linkStmt->fetchAll();
    $remaining = $amount;
    foreach ($links as $link) {
        if ($remaining <= 0.001) break;
        $itemId = (int) $link['invoice_item_id'];
        $itemStmt = $db->prepare('SELECT item_total, discount FROM invoice_items WHERE id=:id');
        $itemStmt->execute([':id' => $itemId]);
        $item = $itemStmt->fetch();
        if (!$item) continue;
        $itemAllocatedStmt = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE invoice_item_id=:id');
        $itemAllocatedStmt->execute([':id' => $itemId]);
        $itemAllocated = (float) $itemAllocatedStmt->fetchColumn();
        $itemRefundStmt = $db->prepare("
            SELECT COALESCE(SUM(fr.refund_amount),0)
            FROM financial_refunds fr
            JOIN payment_allocations pa ON pa.payment_id=fr.original_payment_id
            WHERE pa.invoice_item_id=:id AND fr.status='processed'
        ");
        $itemRefundStmt->execute([':id' => $itemId]);
        $itemRefunded = (float) $itemRefundStmt->fetchColumn();
        $itemOutstanding = max(0, round((float) $item['item_total'] - (float) $item['discount'] - $itemAllocated + $itemRefunded, 2));
        $allocation = min($remaining, $itemOutstanding);
        if ($allocation <= 0) continue;
        $db->prepare("
            INSERT INTO payment_allocations
                (payment_id, invoice_id, invoice_item_id, allocated_amount, allocated_by)
            VALUES (:payment_id, :invoice_id, :item_id, :amount, :actor)
        ")->execute([
            ':payment_id' => $paymentId,
            ':invoice_id' => $invoiceId,
            ':item_id' => $itemId,
            ':amount' => $allocation,
            ':actor' => (int) $user['id'],
        ]);
        $remaining = round($remaining - $allocation, 2);
    }

    $allocatedStmt->execute([':id' => $invoiceId]);
    $newAllocated = (float) $allocatedStmt->fetchColumn();
    $refundStmt->execute([':id' => $invoiceId]);
    $newRefunded = (float) $refundStmt->fetchColumn();
    $paid = max(0, round($newAllocated - $newRefunded, 2));
    $due = round(max(0, (float) $invoice['total'] - $newAllocated + $newRefunded), 2);
    $status = $due <= 0.001 ? 'paid' : ($newAllocated > 0 ? 'partially_paid' : 'issued');
    $db->prepare("
        UPDATE invoices
        SET paid_amount=:paid, due_amount=:due, status=:status, updated_at=NOW()
        WHERE id=:id
    ")->execute([':paid' => $paid, ':due' => $due, ':status' => $status, ':id' => $invoiceId]);

    $receiptNumber = 'RCPT-' . $year . '-' . str_pad((string) $paymentId, 7, '0', STR_PAD_LEFT);
    $db->prepare("
        INSERT INTO financial_receipts
            (receipt_number, payment_id, patient_id, amount_received, payment_method, received_by, invoice_id)
        VALUES (:receipt, :payment_id, :patient_id, :amount, :method, :received_by, :invoice_id)
    ")->execute([
        ':receipt' => $receiptNumber,
        ':payment_id' => $paymentId,
        ':patient_id' => (int) $invoice['patient_id'],
        ':amount' => $amount,
        ':method' => $method,
        ':received_by' => (int) $user['id'],
        ':invoice_id' => $invoiceId,
    ]);

    $linkUpdate = $db->prepare("
        UPDATE investigations i
        JOIN investigation_financial_links ifl ON ifl.investigation_id=i.id
        SET i.payment_status=:payment_status
        WHERE ifl.invoice_id=:invoice_id
    ");
    $linkUpdate->execute([
        ':payment_status' => $status === 'paid' ? 'paid' : 'partially_paid',
        ':invoice_id' => $invoiceId,
    ]);

    $db->commit();
    logAudit((int) $user['id'], (int) $invoice['patient_id'], 'investigation_payment_received', 'payment', $paymentId, null, [
        'invoice_id' => $invoiceId,
        'amount' => $amount,
        'transaction_reference' => $reference,
    ]);
    successResponse([
        'id' => $paymentId,
        'transaction_reference' => $reference,
        'receipt_number' => $receiptNumber,
        'outstanding' => $due,
        'invoice_status' => $status,
    ], 'Investigation payment collected');
} catch (InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Investigation payment collection error: ' . $e->getMessage());
    errorResponse('Unable to collect investigation payment.', 500);
}
