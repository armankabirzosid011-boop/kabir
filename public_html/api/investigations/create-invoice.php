<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$patientId = (int) ($input['patient_id'] ?? 0);
$orderIds = $input['investigation_ids'] ?? $input['order_ids'] ?? [];
if (!$patientId || !is_array($orderIds) || empty($orderIds)) {
    errorResponse('Patient and at least one investigation order are required.', 422);
}

try {
    requirePatientScope($user, $patientId);
    requirePermission('create_investigation_invoice');
    $db = Database::getInstance();
    $db->beginTransaction();

    $ids = array_values(array_unique(array_filter(array_map('intval', $orderIds))));
    if (empty($ids)) throw new InvalidArgumentException('At least one valid investigation order is required.');

    $orders = [];
    foreach ($ids as $id) {
        $stmt = $db->prepare('
            SELECT i.*, ifl.invoice_id AS existing_invoice_id
            FROM investigations i
            LEFT JOIN investigation_financial_links ifl ON ifl.investigation_id=i.id
            WHERE i.id=:id
        ');
        $stmt->execute([':id' => $id]);
        $order = $stmt->fetch();
        if (!$order) throw new InvalidArgumentException('Investigation order not found.');
        if ((int) $order['patient_id'] !== $patientId) throw new InvalidArgumentException('All investigation orders must belong to the selected patient.');
        if (!empty($order['existing_invoice_id'])) throw new InvalidArgumentException('One of the investigation orders already has an invoice.');
        if (strtolower((string) $order['status']) === 'cancelled') throw new InvalidArgumentException('A cancelled investigation cannot be invoiced.');
        $orders[] = $order;
    }

    $subtotal = 0.0;
    $calculatedItems = [];
    foreach ($orders as $order) {
        $price = 0.0;
        $testId = (int) ($order['test_id'] ?? 0);
        if ($testId) {
            $catalogue = $db->prepare('SELECT test_name, test_category, price_snapshot FROM investigation_catalogue WHERE id=:id AND is_active=1');
            $catalogue->execute([':id' => $testId]);
            $rate = $catalogue->fetch();
            if (!$rate) throw new InvalidArgumentException('Investigation rate is unavailable.');
            $price = (float) $rate['price_snapshot'];
        } else {
            $price = (float) ($order['price_snapshot'] ?? 0);
        }
        $price = round(max(0, $price), 2);
        $subtotal += $price;
        $calculatedItems[] = [
            'order' => $order,
            'price' => $price,
        ];
    }

    $discount = round((float) ($input['discount'] ?? 0), 2);
    if ($discount < 0) throw new InvalidArgumentException('Discount cannot be negative.');
    if ($discount > 0) requirePermission('apply_investigation_discount');
    $discount = min($discount, $subtotal);
    $tax = round((float) ($input['tax'] ?? 0), 2);
    if ($tax < 0) throw new InvalidArgumentException('Tax cannot be negative.');
    $total = round(max(0, $subtotal - $discount + $tax), 2);

    $idempotencyKey = trim((string) ($input['idempotency_key'] ?? ''));
    if ($idempotencyKey !== '') {
        $dup = $db->prepare("SELECT id, invoice_number, total FROM invoices WHERE source_module='investigation' AND notes=:key LIMIT 1");
        $dup->execute([':key' => 'investigation_invoice:' . $idempotencyKey]);
        $existing = $dup->fetch();
        if ($existing) {
            $db->commit();
            successResponse(['id' => (int) $existing['id'], 'invoice_number' => $existing['invoice_number'], 'total' => (float) $existing['total'], 'duplicate_reused' => true], 'Existing investigation invoice reused');
        }
    }

    $year = date('Y');
    $countStmt = $db->prepare('SELECT COUNT(*) FROM invoices WHERE YEAR(invoice_date)=:year');
    $countStmt->execute([':year' => $year]);
    $count = (int) $countStmt->fetchColumn();
    $invoiceNumber = 'INV-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
    for ($attempt = 0; $attempt < 20; $attempt++) {
        $check = $db->prepare('SELECT id FROM invoices WHERE invoice_number=:number');
        $check->execute([':number' => $invoiceNumber]);
        if (!$check->fetch()) break;
        $invoiceNumber = 'INV-' . $year . '-' . str_pad((string) ($count + $attempt + 2), 6, '0', STR_PAD_LEFT);
    }

    $insert = $db->prepare("
        INSERT INTO invoices
            (patient_id, invoice_number, invoice_date, due_date, subtotal, discount, tax,
             total, paid_amount, due_amount, currency, status, notes, created_by,
             source_module, source_record_id)
        VALUES
            (:patient_id, :number, CURRENT_DATE, :due_date, :subtotal, :discount, :tax,
             :total, 0, :total, 'BDT', 'issued', :notes, :actor,
             'investigation', :source_record_id)
    ");
    $insert->execute([
        ':patient_id' => $patientId,
        ':number' => $invoiceNumber,
        ':due_date' => $input['due_date'] ?? null,
        ':subtotal' => $subtotal,
        ':discount' => $discount,
        ':tax' => $tax,
        ':total' => $total,
        ':notes' => $idempotencyKey !== '' ? 'investigation_invoice:' . $idempotencyKey : ($input['notes'] ?? null),
        ':actor' => (int) $user['id'],
        ':source_record_id' => (int) $orders[0]['id'],
    ]);
    $invoiceId = (int) $db->lastInsertId();

    $itemInsert = $db->prepare("
        INSERT INTO invoice_items
            (invoice_id, item_type, description, quantity, unit_price, item_total, discount,
             notes, source_module, source_record_id, service_date)
        VALUES
            (:invoice_id, 'investigation', :description, 1, :unit_price, :item_total, :discount,
             :notes, 'investigation', :source_record_id, CURRENT_DATE)
    ");
    foreach ($calculatedItems as $calculated) {
        $order = $calculated['order'];
        $price = $calculated['price'];
        $itemInsert->execute([
            ':invoice_id' => $invoiceId,
            ':description' => (string) $order['test_name'],
            ':unit_price' => $price,
            ':item_total' => $price,
            ':discount' => 0,
            ':notes' => 'Investigation order #' . (int) $order['id'],
            ':source_record_id' => (int) $order['id'],
        ]);
        $itemId = (int) $db->lastInsertId();
        $db->prepare("
            INSERT INTO investigation_financial_links
                (investigation_id, invoice_id, invoice_item_id, fee_snapshot, currency, created_by)
            VALUES (:investigation_id, :invoice_id, :item_id, :fee, 'BDT', :actor)
        ")->execute([
            ':investigation_id' => (int) $order['id'],
            ':invoice_id' => $invoiceId,
            ':item_id' => $itemId,
            ':fee' => $price,
            ':actor' => (int) $user['id'],
        ]);
        $db->prepare("
            UPDATE investigations
            SET invoice_id=:invoice_id, price_snapshot=:fee, payment_status='invoiced'
            WHERE id=:id
        ")->execute([
            ':invoice_id' => $invoiceId,
            ':fee' => $price,
            ':id' => (int) $order['id'],
        ]);
    }

    $db->commit();
    logAudit((int) $user['id'], $patientId, 'investigation_invoice_created', 'invoice', $invoiceId, null, [
        'investigation_ids' => $ids,
        'total' => $total,
    ]);
    successResponse(['id' => $invoiceId, 'invoice_number' => $invoiceNumber, 'subtotal' => $subtotal, 'discount' => $discount, 'tax' => $tax, 'total' => $total], 'Investigation invoice created');
} catch (InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Create investigation invoice error: ' . $e->getMessage());
    errorResponse('Unable to create investigation invoice.', 500);
}
