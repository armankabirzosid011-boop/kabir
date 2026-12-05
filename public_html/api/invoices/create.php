<?php
/**
 * Invoices API - Create
 * 
 * POST /api/invoices/create.php
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();

$missing = validateRequired($input, ['patient_id', 'items']);
if ($missing) {
    errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
}

if (!is_array($input['items']) || empty($input['items'])) {
    errorResponse('At least one invoice item is required', 400);
}
requirePatientScope($user, (int) $input['patient_id']);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    requirePermission('process_payments');
    
    // Generate invoice number within the transaction with a database-stable sequence.
    $year = date('Y');
    $count = (int) $db->query("SELECT COUNT(*) FROM invoices WHERE YEAR(invoice_date)={$year}")->fetchColumn();
    $invoiceNumber = 'INV-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
    
    // Calculate totals
    $subtotal = 0.0;
    foreach ($input['items'] as $item) {
        $qty = (int)($item['quantity'] ?? 1);
        $price = (float)($item['unit_price'] ?? 0);
        $discount = (float)($item['discount'] ?? 0);
        if ($qty <= 0 || $price < 0 || $discount < 0) {
            throw new InvalidArgumentException('Invalid invoice item quantity, price or discount.');
        }
        $subtotal += max(0, $qty * $price - $discount);
    }
    
    $discount = (float)($input['discount'] ?? 0);
    $tax = (float)($input['tax'] ?? 0);
    if ($discount < 0 || $tax < 0) throw new InvalidArgumentException('Invoice discount and tax cannot be negative.');
    $discount = min($discount, $subtotal);
    $total = $subtotal - $discount + $tax;
    $total = round(max(0, $total), 2);
    
    $stmt = $db->prepare('
        INSERT INTO invoices (
            patient_id, invoice_number, invoice_date, due_date, subtotal, discount, tax,
            total, paid_amount, due_amount, currency, status, notes, created_by,
            source_module, source_record_id
        )
        VALUES (
            :patient_id, :invoice_number, :invoice_date, :due_date, :subtotal, :discount, :tax,
            :total, 0, :due_amount, :currency, :status, :notes, :created_by,
            :source_module, :source_record_id
        )
    ');
    
    $stmt->execute([
        ':patient_id' => (int)$input['patient_id'],
        ':invoice_number' => $invoiceNumber,
        ':invoice_date' => $input['invoice_date'] ?? date('Y-m-d'),
        ':due_date' => $input['due_date'] ?? null,
        ':subtotal' => $subtotal,
        ':discount' => $discount,
        ':tax' => $tax,
        ':total' => $total,
        ':due_amount' => $total,
        ':currency' => 'BDT',
        ':status' => $input['status'] ?? 'issued',
        ':notes' => $input['notes'] ?? null,
        ':created_by' => $user['id'],
        ':source_module' => $input['source_module'] ?? null,
        ':source_record_id' => isset($input['source_record_id']) ? (int) $input['source_record_id'] : null,
    ]);
    
    $invoiceId = (int)$db->lastInsertId();
    
    // Insert items
    $itemStmt = $db->prepare('
        INSERT INTO invoice_items (
            invoice_id, item_type, description, quantity, unit_price, item_total,
            discount, notes, source_module, source_record_id, service_date
        )
        VALUES (
            :invoice_id, :item_type, :description, :quantity, :unit_price, :item_total,
            :discount, :notes, :source_module, :source_record_id, :service_date
        )
    ');
    
    foreach ($input['items'] as $item) {
        $itemStmt->execute([
            ':invoice_id' => $invoiceId,
            ':item_type' => $item['item_type'] ?? 'service',
            ':description' => $item['description'] ?? '',
            ':quantity' => (int)($item['quantity'] ?? 1),
            ':unit_price' => (float)($item['unit_price'] ?? 0),
            ':item_total' => round(max(0, (int)($item['quantity'] ?? 1) * (float)($item['unit_price'] ?? 0) - (float)($item['discount'] ?? 0)), 2),
            ':discount' => (float)($item['discount'] ?? 0),
            ':notes' => $item['notes'] ?? null,
            ':source_module' => $item['source_module'] ?? $input['source_module'] ?? null,
            ':source_record_id' => isset($item['source_record_id']) ? (int) $item['source_record_id'] : (isset($input['source_record_id']) ? (int) $input['source_record_id'] : null),
            ':service_date' => $item['service_date'] ?? $input['invoice_date'] ?? date('Y-m-d'),
        ]);
    }
    
    $db->commit();
    
    logAudit($user['id'], (int)$input['patient_id'], 'create', 'invoice', $invoiceId);
    
    successResponse([
        'id' => $invoiceId,
        'invoice_number' => $invoiceNumber,
        'total' => $total,
    ], 'Invoice created successfully');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Create invoice error: ' . $e->getMessage());
    errorResponse('Failed to create invoice', 500);
}
