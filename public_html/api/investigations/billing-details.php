<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');
$user = requireAuth();
$investigationId = (int) getParam('investigation_id', 0);
$invoiceId = (int) getParam('invoice_id', 0);
if (!$investigationId && !$invoiceId) errorResponse('Investigation or invoice ID is required.', 422);

try {
    $db = Database::getInstance();
    if ($investigationId) {
        $stmt = $db->prepare('
            SELECT i.*, p.full_name AS patient_name, p.register_number
            FROM investigations i LEFT JOIN patients p ON p.id=i.patient_id
            WHERE i.id=:id
        ');
        $stmt->execute([':id' => $investigationId]);
        $investigation = $stmt->fetch();
        if (!$investigation) errorResponse('Investigation order not found.', 404);
        requirePatientReadScope($user, (int) $investigation['patient_id'], 'view_investigation_orders');
        $link = $db->prepare('SELECT * FROM investigation_financial_links WHERE investigation_id=:id');
        $link->execute([':id' => $investigationId]);
        $financialLink = $link->fetch();
        $invoiceId = $financialLink ? (int) $financialLink['invoice_id'] : 0;
    } else {
        $invoiceStmt = $db->prepare('SELECT patient_id FROM invoices WHERE id=:id');
        $invoiceStmt->execute([':id' => $invoiceId]);
        $invoiceOwner = $invoiceStmt->fetch();
        if (!$invoiceOwner) errorResponse('Invoice not found.', 404);
        requirePatientReadScope($user, (int) $invoiceOwner['patient_id'], 'view_finances');
    }

    $invoice = null;
    $items = [];
    $payments = [];
    $receipts = [];
    $refunds = [];
    if ($invoiceId) {
        $invoiceStmt = $db->prepare('SELECT i.*, p.full_name AS patient_name, p.register_number FROM invoices i LEFT JOIN patients p ON p.id=i.patient_id WHERE i.id=:id');
        $invoiceStmt->execute([':id' => $invoiceId]);
        $invoice = $invoiceStmt->fetch();
        $itemStmt = $db->prepare('SELECT * FROM invoice_items WHERE invoice_id=:id');
        $itemStmt->execute([':id' => $invoiceId]);
        $items = $itemStmt->fetchAll();
        $paymentStmt = $db->prepare("
            SELECT pa.*, pay.payment_method, pay.payment_date, pay.transaction_reference
            FROM payment_allocations pa LEFT JOIN payments pay ON pay.id=pa.payment_id
            WHERE pa.invoice_id=:id ORDER BY pa.allocation_date DESC
        ");
        $paymentStmt->execute([':id' => $invoiceId]);
        $payments = $paymentStmt->fetchAll();
        $receiptStmt = $db->prepare('SELECT * FROM financial_receipts WHERE invoice_id=:id ORDER BY receipt_date DESC');
        $receiptStmt->execute([':id' => $invoiceId]);
        $receipts = $receiptStmt->fetchAll();
        $refundStmt = $db->prepare('SELECT * FROM financial_refunds WHERE invoice_id=:id ORDER BY created_at DESC');
        $refundStmt->execute([':id' => $invoiceId]);
        $refunds = $refundStmt->fetchAll();
    }
    successResponse([
        'investigation' => $investigation ?? null,
        'invoice' => $invoice,
        'items' => $items,
        'payments' => $payments,
        'receipts' => $receipts,
        'refunds' => $refunds,
    ], 'Investigation billing detail loaded');
} catch (Throwable $e) {
    error_log('Investigation billing detail error: ' . $e->getMessage());
    errorResponse('Unable to load investigation billing detail.', 500);
}
