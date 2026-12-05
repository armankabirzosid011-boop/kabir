<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
$user = requireAuth();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $db = Database::getInstance();

    if ($method === 'GET') {
        requirePermission('view_procedure_orders');
        $action = strtolower(trim((string) getParam('action', 'list')));

        if ($action === 'catalogue') {
            requirePermission('view_procedure_catalogue');
            $search = trim((string) getParam('search', ''));
            $params = [];
            $where = 'pc.is_active=1';
            if ($search !== '') {
                $where .= ' AND (pc.procedure_name LIKE :search OR pc.procedure_code LIKE :search OR pc.category LIKE :search)';
                $params[':search'] = '%' . $search . '%';
            }
            $stmt = $db->prepare("SELECT pc.*, u.full_name AS provider_name FROM procedure_catalogue pc LEFT JOIN users u ON u.id=pc.provider_id WHERE {$where} ORDER BY pc.category, pc.procedure_name");
            $stmt->execute($params);
            successResponse(['items' => $stmt->fetchAll()], 'Procedure catalogue loaded');
        }

        if ($action === 'detail') {
            $orderId = (int) getParam('order_id', 0);
            if (!$orderId) errorResponse('Procedure order ID is required.', 422);
            $stmt = $db->prepare("
                SELECT po.*, p.full_name AS patient_name, p.register_number, p.phone,
                       op.full_name AS ordering_provider_name, pp.full_name AS performing_provider_name
                FROM procedure_orders po
                LEFT JOIN patients p ON p.id=po.patient_id
                LEFT JOIN users op ON op.id=po.ordering_provider_id
                LEFT JOIN users pp ON pp.id=po.performing_provider_id
                WHERE po.id=:id
            ");
            $stmt->execute([':id' => $orderId]);
            $order = $stmt->fetch();
            if (!$order) errorResponse('Procedure order not found.', 404);
            requirePatientReadScope($user, (int) $order['patient_id'], 'view_procedure_orders');

            $linkStmt = $db->prepare('SELECT * FROM procedure_financial_links WHERE procedure_order_id=:id');
            $linkStmt->execute([':id' => $orderId]);
            $link = $linkStmt->fetch();
            $invoice = null;
            $payments = [];
            $receipts = [];
            if ($link) {
                $invoiceStmt = $db->prepare('SELECT * FROM invoices WHERE id=:id');
                $invoiceStmt->execute([':id' => (int) $link['invoice_id']]);
                $invoice = $invoiceStmt->fetch();
                $paymentStmt = $db->prepare("
                    SELECT pa.*, pay.payment_method, pay.payment_date, pay.transaction_reference
                    FROM payment_allocations pa
                    LEFT JOIN payments pay ON pay.id=pa.payment_id
                    WHERE pa.invoice_id=:invoice_id
                    ORDER BY pa.allocation_date DESC
                ");
                $paymentStmt->execute([':invoice_id' => (int) $link['invoice_id']]);
                $payments = $paymentStmt->fetchAll();
                $receiptStmt = $db->prepare("SELECT * FROM financial_receipts WHERE invoice_id=:invoice_id ORDER BY receipt_date DESC");
                $receiptStmt->execute([':invoice_id' => (int) $link['invoice_id']]);
                $receipts = $receiptStmt->fetchAll();
            }
            $allocated = 0.0;
            foreach ($payments as $payment) $allocated += (float) $payment['allocated_amount'];
            $refund = 0.0;
            if ($link) {
                $refundStmt = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds WHERE invoice_id=:id AND status='processed'");
                $refundStmt->execute([':id' => (int) $link['invoice_id']]);
                $refund = (float) $refundStmt->fetchColumn();
            }
            $total = $invoice ? (float) $invoice['total'] : (float) $order['fee_snapshot'];
            $outstanding = max(0, round($total - $allocated + $refund, 2));

            $advanceStmt = $db->prepare("
                SELECT id, transaction_reference, amount, unallocated_amount, payment_date, payment_method
                FROM payments
                WHERE patient_id=:patient_id
                  AND status!='cancelled'
                  AND COALESCE(unallocated_amount, amount)>0
                ORDER BY payment_date DESC
            ");
            $advanceStmt->execute([':patient_id' => (int) $order['patient_id']]);

            successResponse([
                'order' => $order,
                'invoice' => $invoice,
                'payments' => $payments,
                'receipts' => $receipts,
                'previously_paid' => round($allocated - $refund, 2),
                'outstanding' => $outstanding,
                'advances' => $advanceStmt->fetchAll(),
            ], 'Procedure order detail loaded');
        }

        $pagination = getPaginationParams();
        $where = ['1=1'];
        $params = [];
        $patientId = (int) getParam('patient_id', 0);
        $providerId = (int) getParam('provider_id', 0);
        $category = trim((string) getParam('category', ''));
        $date = trim((string) getParam('date', ''));
        $search = trim((string) getParam('search', ''));
        if ($patientId) {
            requirePatientReadScope($user, $patientId, 'view_procedure_orders');
            $where[] = 'po.patient_id=:patient_id';
            $params[':patient_id'] = $patientId;
        } else {
            $scope = patientScopeFilter($user, $params, 'po.patient_id');
            if ($scope !== null) $where[] = $scope;
        }
        if ($providerId) {
            $where[] = 'po.performing_provider_id=:provider_id';
            $params[':provider_id'] = $providerId;
        }
        if ($date !== '') {
            $where[] = 'DATE(po.planned_at)=:date';
            $params[':date'] = $date;
        }
        if ($category !== '') {
            $where[] = 'pc.category=:category';
            $params[':category'] = $category;
        }
        if ($search !== '') {
            $where[] = '(p.full_name LIKE :search OR p.register_number LIKE :search OR po.procedure_name_snapshot LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        $countStmt = $db->prepare("
            SELECT COUNT(*)
            FROM procedure_orders po
            LEFT JOIN patients p ON p.id=po.patient_id
            LEFT JOIN procedure_catalogue pc ON pc.id=po.procedure_id
            WHERE " . implode(' AND ', $where)
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $db->prepare("
            SELECT po.*, p.full_name AS patient_name, p.register_number,
                   pc.category, op.full_name AS ordering_provider_name,
                   pp.full_name AS performing_provider_name,
                   pfl.invoice_id
            FROM procedure_orders po
            LEFT JOIN patients p ON p.id=po.patient_id
            LEFT JOIN procedure_catalogue pc ON pc.id=po.procedure_id
            LEFT JOIN users op ON op.id=po.ordering_provider_id
            LEFT JOIN users pp ON pp.id=po.performing_provider_id
            LEFT JOIN procedure_financial_links pfl ON pfl.procedure_order_id=po.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY COALESCE(po.planned_at, po.created_at) DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $key => $value) $stmt->bindValue($key, $value);
        $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $allocated = 0.0;
            $refunded = 0.0;
            $totalFee = (float) $row['fee_snapshot'];
            if (!empty($row['invoice_id'])) {
                $a = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE invoice_id=:id');
                $a->execute([':id' => (int) $row['invoice_id']]);
                $allocated = (float) $a->fetchColumn();
                $r = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds WHERE invoice_id=:id AND status='processed'");
                $r->execute([':id' => (int) $row['invoice_id']]);
                $refunded = (float) $r->fetchColumn();
                $i = $db->prepare('SELECT total FROM invoices WHERE id=:id');
                $i->execute([':id' => (int) $row['invoice_id']]);
                $invoice = $i->fetch();
                if ($invoice) $totalFee = (float) $invoice['total'];
            }
            $outstanding = max(0, round($totalFee - $allocated + $refunded, 2));
            $row['paid'] = round($allocated - $refunded, 2);
            $row['outstanding'] = $outstanding;
            $row['payment_status'] = $outstanding <= 0.001 ? 'paid'
                : ($allocated > $refunded ? 'partial' : 'unpaid');
        }
        paginatedResponse($rows, $total, $pagination['page'], $pagination['limit']);
    }

    requireMethod('POST');
    $input = getJsonInput();
    $action = strtolower(trim((string) ($input['action'] ?? '')));

    if ($action === 'manage_catalogue') {
        requirePermission('manage_procedure_catalogue');
        $name = trim((string) ($input['procedure_name'] ?? ''));
        $fee = round((float) ($input['default_fee'] ?? 0), 2);
        if ($name === '' || $fee < 0) errorResponse('Procedure name and a valid fee are required.', 422);
        $db->beginTransaction();
        $id = (int) ($input['id'] ?? 0);
        if ($id) {
            $db->prepare("
                UPDATE procedure_catalogue
                SET procedure_code=:code, procedure_name=:name, category=:category,
                    description=:description, default_fee=:fee, currency='BDT',
                    department=:department, provider_id=:provider_id, is_active=:active, updated_by=:actor
                WHERE id=:id
            ")->execute([
                ':code' => trim((string) ($input['procedure_code'] ?? '')) ?: null,
                ':name' => $name,
                ':category' => trim((string) ($input['category'] ?? '')) ?: null,
                ':description' => trim((string) ($input['description'] ?? '')) ?: null,
                ':fee' => $fee,
                ':department' => trim((string) ($input['department'] ?? '')) ?: null,
                ':provider_id' => (int) ($input['provider_id'] ?? 0) ?: null,
                ':active' => filter_var($input['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':actor' => (int) $user['id'],
                ':id' => $id,
            ]);
            logAudit((int) $user['id'], null, 'procedure_catalogue_updated', 'procedure_catalogue', $id);
        } else {
            $db->prepare("
                INSERT INTO procedure_catalogue
                    (procedure_code, procedure_name, category, description, default_fee, currency,
                     department, provider_id, is_active, created_by, updated_by)
                VALUES
                    (:code, :name, :category, :description, :fee, 'BDT',
                     :department, :provider_id, :active, :actor, :actor)
            ")->execute([
                ':code' => trim((string) ($input['procedure_code'] ?? '')) ?: null,
                ':name' => $name,
                ':category' => trim((string) ($input['category'] ?? '')) ?: null,
                ':description' => trim((string) ($input['description'] ?? '')) ?: null,
                ':fee' => $fee,
                ':department' => trim((string) ($input['department'] ?? '')) ?: null,
                ':provider_id' => (int) ($input['provider_id'] ?? 0) ?: null,
                ':active' => filter_var($input['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':actor' => (int) $user['id'],
            ]);
            $id = (int) $db->lastInsertId();
            logAudit((int) $user['id'], null, 'procedure_catalogue_created', 'procedure_catalogue', $id);
        }
        $db->commit();
        successResponse(['id' => $id], 'Procedure catalogue saved');
    }

    if ($action === 'create_order') {
        requirePermission('create_procedure_order');
        $patientId = (int) ($input['patient_id'] ?? 0);
        $procedureId = (int) ($input['procedure_id'] ?? 0);
        if (!$patientId || !$procedureId) errorResponse('Patient and procedure are required.', 422);
        requirePatientScope($user, $patientId);
        $db->beginTransaction();
        $procedureStmt = $db->prepare('SELECT * FROM procedure_catalogue WHERE id=:id AND is_active=1');
        $procedureStmt->execute([':id' => $procedureId]);
        $procedure = $procedureStmt->fetch();
        if (!$procedure) throw new InvalidArgumentException('Procedure is unavailable.');
        $idempotencyKey = trim((string) ($input['idempotency_key'] ?? ''));
        if ($idempotencyKey !== '') {
            $keyStmt = $db->prepare('SELECT id FROM procedure_orders WHERE created_by=:actor AND procedure_id=:procedure_id AND patient_id=:patient_id AND planned_at=:planned AND created_at>=DATE_SUB(NOW(), INTERVAL 10 MINUTE)');
            $keyStmt->execute([
                ':actor' => (int) $user['id'],
                ':procedure_id' => $procedureId,
                ':patient_id' => $patientId,
                ':planned' => $input['planned_at'] ?? date('Y-m-d H:i:s'),
            ]);
            if ($existing = $keyStmt->fetch()) {
                $db->commit();
                successResponse(['order_id' => (int) $existing['id'], 'duplicate_reused' => true], 'Existing procedure order reused');
            }
        }
        $fee = (float) $procedure['default_fee'];
        $orderStmt = $db->prepare("
            INSERT INTO procedure_orders
                (patient_id, procedure_id, procedure_name_snapshot, procedure_code_snapshot,
                 ordering_provider_id, performing_provider_id, appointment_id, admission_id,
                 encounter_id, clinical_indication, planned_at, clinical_status, fee_snapshot,
                 currency, created_by)
            VALUES
                (:patient_id, :procedure_id, :procedure_name, :procedure_code,
                 :ordering_provider, :performing_provider, :appointment_id, :admission_id,
                 :encounter_id, :indication, :planned_at, 'ordered', :fee,
                 'BDT', :created_by)
        ");
        $orderStmt->execute([
            ':patient_id' => $patientId,
            ':procedure_id' => $procedureId,
            ':procedure_name' => $procedure['procedure_name'],
            ':procedure_code' => $procedure['procedure_code'],
            ':ordering_provider' => (int) ($input['ordering_provider_id'] ?? $user['id']) ?: null,
            ':performing_provider' => (int) ($input['performing_provider_id'] ?? 0) ?: null,
            ':appointment_id' => (int) ($input['appointment_id'] ?? 0) ?: null,
            ':admission_id' => (int) ($input['admission_id'] ?? 0) ?: null,
            ':encounter_id' => (int) ($input['encounter_id'] ?? 0) ?: null,
            ':indication' => trim((string) ($input['clinical_indication'] ?? '')) ?: null,
            ':planned_at' => $input['planned_at'] ?? null,
            ':fee' => $fee,
            ':created_by' => (int) $user['id'],
        ]);
        $orderId = (int) $db->lastInsertId();
        logAudit((int) $user['id'], $patientId, 'procedure_order_created', 'procedure_order', $orderId);
        $db->commit();
        successResponse(['order_id' => $orderId, 'fee' => $fee], 'Procedure order created');
    }

    $orderId = (int) ($input['order_id'] ?? 0);
    if (!$orderId) errorResponse('Procedure order ID is required.', 422);
    $stmt = $db->prepare('SELECT * FROM procedure_orders WHERE id=:id');
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();
    if (!$order) errorResponse('Procedure order not found.', 404);
    requirePatientScope($user, (int) $order['patient_id']);

    if ($action === 'update_clinical_status') {
        requirePermission('update_procedure_clinical_status');
        $allowed = ['ordered', 'scheduled', 'in_progress', 'completed', 'cancelled', 'not_performed'];
        $status = strtolower(trim((string) ($input['clinical_status'] ?? '')));
        if (!in_array($status, $allowed, true)) throw new InvalidArgumentException('Invalid clinical procedure status.');
        $db->beginTransaction();
        $db->prepare("
            UPDATE procedure_orders
            SET clinical_status=:status,
                performed_at=:performed_at,
                updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':status' => $status,
            ':performed_at' => $status === 'completed' ? ($input['performed_at'] ?? date('Y-m-d H:i:s')) : null,
            ':id' => $orderId,
        ]);
        logAudit((int) $user['id'], (int) $order['patient_id'], 'procedure_status_updated', 'procedure_order', $orderId, null, ['clinical_status' => $status]);
        $db->commit();
        successResponse(['order_id' => $orderId, 'clinical_status' => $status], 'Clinical procedure status updated');
    }

    if ($action === 'ensure_invoice') {
        requirePermission('create_procedure_invoice');
        $db->beginTransaction();
        $existingStmt = $db->prepare('SELECT * FROM procedure_financial_links WHERE procedure_order_id=:id');
        $existingStmt->execute([':id' => $orderId]);
        if ($existing = $existingStmt->fetch()) {
            $db->commit();
            successResponse(['invoice_id' => (int) $existing['invoice_id'], 'duplicate_reused' => true], 'Existing procedure invoice reused');
        }
        $fee = (float) $order['fee_snapshot'];
        if ($fee <= 0) throw new InvalidArgumentException('Procedure fee snapshot must be greater than zero.');
        $year = date('Y');
        $count = (int) $db->query("SELECT COUNT(*) FROM invoices WHERE YEAR(invoice_date)={$year}")->fetchColumn();
        $invoiceNumber = 'INV-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
        $invoiceStmt = $db->prepare("
            INSERT INTO invoices
                (patient_id, invoice_number, invoice_date, due_date, subtotal, discount, tax, total,
                 paid_amount, due_amount, currency, status, notes, created_by, source_module, source_record_id)
            VALUES
                (:patient_id, :invoice_number, :invoice_date, :invoice_date, :fee, 0, 0, :fee,
                 0, :fee, 'BDT', 'issued', 'Procedure charge', :created_by, 'procedure', :order_id)
        ");
        $invoiceStmt->execute([
            ':patient_id' => (int) $order['patient_id'],
            ':invoice_number' => $invoiceNumber,
            ':invoice_date' => date('Y-m-d'),
            ':fee' => $fee,
            ':created_by' => (int) $user['id'],
            ':order_id' => $orderId,
        ]);
        $invoiceId = (int) $db->lastInsertId();
        $itemStmt = $db->prepare("
            INSERT INTO invoice_items
                (invoice_id, item_type, description, quantity, unit_price, item_total, discount,
                 source_module, source_record_id, service_date)
            VALUES
                (:invoice_id, 'service', :description, 1, :fee, :fee, 0,
                 'procedure', :order_id, :service_date)
        ");
        $itemStmt->execute([
            ':invoice_id' => $invoiceId,
            ':description' => $order['procedure_name_snapshot'],
            ':fee' => $fee,
            ':order_id' => $orderId,
            ':service_date' => date('Y-m-d'),
        ]);
        $itemId = (int) $db->lastInsertId();
        $db->prepare("
            INSERT INTO procedure_financial_links
                (procedure_order_id, invoice_id, invoice_item_id, fee_snapshot, currency, created_by)
            VALUES (:order_id, :invoice_id, :item_id, :fee, 'BDT', :created_by)
        ")->execute([
            ':order_id' => $orderId,
            ':invoice_id' => $invoiceId,
            ':item_id' => $itemId,
            ':fee' => $fee,
            ':created_by' => (int) $user['id'],
        ]);
        logAudit((int) $user['id'], (int) $order['patient_id'], 'procedure_invoice_created', 'procedure_order', $orderId, null, ['invoice_id' => $invoiceId, 'fee' => $fee]);
        $db->commit();
        successResponse(['invoice_id' => $invoiceId, 'invoice_number' => $invoiceNumber], 'Procedure invoice created');
    }

    if ($action === 'record_payment') {
        requirePermission('collect_procedure_payment');
        $amount = round((float) ($input['amount'] ?? 0), 2);
        $method = strtolower(trim((string) ($input['payment_method'] ?? 'cash')));
        if ($amount <= 0) throw new InvalidArgumentException('Payment amount must be positive.');
        $allowed = ['cash', 'card', 'bank_transfer', 'bkash', 'nagad', 'other'];
        if (!in_array($method, $allowed, true)) throw new InvalidArgumentException('Unsupported payment method.');
        $db->beginTransaction();
        $linkStmt = $db->prepare('SELECT * FROM procedure_financial_links WHERE procedure_order_id=:id');
        $linkStmt->execute([':id' => $orderId]);
        $link = $linkStmt->fetch();
        if (!$link) throw new InvalidArgumentException('Create the procedure invoice before payment.');
        $invoiceStmt = $db->prepare('SELECT * FROM invoices WHERE id=:id');
        $invoiceStmt->execute([':id' => (int) $link['invoice_id']]);
        $invoice = $invoiceStmt->fetch();
        $allocatedStmt = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE invoice_id=:id');
        $allocatedStmt->execute([':id' => (int) $link['invoice_id']]);
        $allocated = (float) $allocatedStmt->fetchColumn();
        $refundStmt = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds WHERE invoice_id=:id AND status='processed'");
        $refundStmt->execute([':id' => (int) $link['invoice_id']]);
        $refunded = (float) $refundStmt->fetchColumn();
        $outstanding = round(max(0, (float) $invoice['total'] - $allocated + $refunded), 2);
        if ($amount > $outstanding + 0.001) throw new InvalidArgumentException('Payment exceeds outstanding procedure balance.');

        $key = trim((string) ($input['idempotency_key'] ?? ''));
        if ($key !== '') {
            $dupStmt = $db->prepare('SELECT id FROM payments WHERE idempotency_key=:key');
            $dupStmt->execute([':key' => $key]);
            if ($dup = $dupStmt->fetch()) {
                $db->commit();
                successResponse(['payment_id' => (int) $dup['id'], 'duplicate_reused' => true], 'Existing procedure payment reused');
            }
        }
        $year = date('Y');
        $count = (int) $db->query("SELECT COUNT(*) FROM payments WHERE YEAR(payment_date)={$year}")->fetchColumn();
        $reference = 'PAY-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
        $db->prepare("
            INSERT INTO payments
                (patient_id, payment_type, payment_method, amount, discount, reference_number,
                 transaction_reference, source, currency, unallocated_amount, idempotency_key,
                 payment_date, notes, received_by, status)
            VALUES
                (:patient_id, 'procedure', :method, :amount, 0, :external, :transaction,
                 'procedure', 'BDT', 0, :key, :date, :notes, :actor, 'completed')
        ")->execute([
            ':patient_id' => (int) $order['patient_id'],
            ':method' => $method,
            ':amount' => $amount,
            ':external' => trim((string) ($input['external_reference'] ?? '')) ?: null,
            ':transaction' => $reference,
            ':key' => $key ?: null,
            ':date' => $input['payment_date'] ?? date('Y-m-d H:i:s'),
            ':notes' => 'Procedure payment: ' . $order['procedure_name_snapshot'],
            ':actor' => (int) $user['id'],
        ]);
        $paymentId = (int) $db->lastInsertId();
        $db->prepare("
            INSERT INTO payment_allocations
                (payment_id, invoice_id, invoice_item_id, allocated_amount, allocated_by)
            VALUES (:payment_id, :invoice_id, :item_id, :amount, :actor)
        ")->execute([
            ':payment_id' => $paymentId,
            ':invoice_id' => (int) $link['invoice_id'],
            ':item_id' => (int) $link['invoice_item_id'],
            ':amount' => $amount,
            ':actor' => (int) $user['id'],
        ]);
        $db->prepare("
            INSERT INTO financial_receipts
                (receipt_number, payment_id, patient_id, amount_received, payment_method, received_by, invoice_id)
            VALUES (:receipt, :payment_id, :patient_id, :amount, :method, :actor, :invoice_id)
        ")->execute([
            ':receipt' => 'RCPT-PROC-' . str_pad((string) $paymentId, 7, '0', STR_PAD_LEFT),
            ':payment_id' => $paymentId,
            ':patient_id' => (int) $order['patient_id'],
            ':amount' => $amount,
            ':method' => $method,
            ':actor' => (int) $user['id'],
            ':invoice_id' => (int) $link['invoice_id'],
        ]);
        $paidNow = round($allocated + $amount - $refunded, 2);
        $dueNow = round(max(0, (float) $invoice['total'] - $paidNow), 2);
        $db->prepare("UPDATE invoices SET paid_amount=:paid, due_amount=:due, status=:status, updated_at=NOW() WHERE id=:id")
            ->execute([
                ':paid' => max(0, $paidNow),
                ':due' => $dueNow,
                ':status' => $dueNow <= 0.001 ? 'paid' : 'partially_paid',
                ':id' => (int) $link['invoice_id'],
            ]);
        logAudit((int) $user['id'], (int) $order['patient_id'], 'procedure_payment_received', 'procedure_order', $orderId, null, ['payment_id' => $paymentId, 'amount' => $amount]);
        $db->commit();
        successResponse(['payment_id' => $paymentId, 'transaction_reference' => $reference, 'outstanding' => $dueNow], 'Procedure payment recorded');
    }

    if ($action === 'apply_advance') {
        requirePermission('apply_procedure_advance');
        $advanceId = (int) ($input['advance_payment_id'] ?? 0);
        $amount = round((float) ($input['amount'] ?? 0), 2);
        if (!$advanceId || $amount <= 0) throw new InvalidArgumentException('Advance and positive amount are required.');
        $db->beginTransaction();
        $advanceStmt = $db->prepare('SELECT * FROM payments WHERE id=:id');
        $advanceStmt->execute([':id' => $advanceId]);
        $advance = $advanceStmt->fetch();
        if (!$advance) throw new InvalidArgumentException('Advance not found.');
        if ((int) $advance['patient_id'] !== (int) $order['patient_id']) throw new InvalidArgumentException('Advance belongs to another patient.');
        $available = (float) ($advance['unallocated_amount'] ?? $advance['amount']);
        if ($amount > $available + 0.001) throw new InvalidArgumentException('Amount exceeds advance balance.');
        $linkStmt = $db->prepare('SELECT * FROM procedure_financial_links WHERE procedure_order_id=:id');
        $linkStmt->execute([':id' => $orderId]);
        $link = $linkStmt->fetch();
        if (!$link) throw new InvalidArgumentException('Create procedure invoice before applying advance.');
        $allocatedStmt = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE invoice_id=:id');
        $allocatedStmt->execute([':id' => (int) $link['invoice_id']]);
        $allocated = (float) $allocatedStmt->fetchColumn();
        $invoiceStmt = $db->prepare('SELECT total FROM invoices WHERE id=:id');
        $invoiceStmt->execute([':id' => (int) $link['invoice_id']]);
        $invoice = $invoiceStmt->fetch();
        $refundStmt = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds WHERE invoice_id=:id AND status='processed'");
        $refundStmt->execute([':id' => (int) $link['invoice_id']]);
        $refunded = (float) $refundStmt->fetchColumn();
        $outstanding = round(max(0, (float) $invoice['total'] - $allocated + $refunded), 2);
        if ($amount > $outstanding + 0.001) throw new InvalidArgumentException('Amount exceeds procedure outstanding balance.');
        $db->prepare("
            INSERT INTO payment_allocations
                (payment_id, invoice_id, invoice_item_id, allocated_amount, allocated_by)
            VALUES (:payment_id, :invoice_id, :item_id, :amount, :actor)
        ")->execute([
            ':payment_id' => $advanceId,
            ':invoice_id' => (int) $link['invoice_id'],
            ':item_id' => (int) $link['invoice_item_id'],
            ':amount' => $amount,
            ':actor' => (int) $user['id'],
        ]);
        $db->prepare('UPDATE payments SET unallocated_amount=:available WHERE id=:id')
            ->execute([':available' => round($available - $amount, 2), ':id' => $advanceId]);
        $due = round(max(0, (float) $invoice['total'] - $allocated - $amount + $refunded), 2);
        $db->prepare("UPDATE invoices SET paid_amount=:paid, due_amount=:due, status=:status, updated_at=NOW() WHERE id=:id")
            ->execute([
                ':paid' => max(0, round($allocated + $amount - $refunded, 2)),
                ':due' => $due,
                ':status' => $due <= 0.001 ? 'paid' : 'partially_paid',
                ':id' => (int) $link['invoice_id'],
            ]);
        logAudit((int) $user['id'], (int) $order['patient_id'], 'procedure_advance_allocated', 'procedure_order', $orderId, null, ['advance_payment_id' => $advanceId, 'amount' => $amount]);
        $db->commit();
        successResponse(['advance_payment_id' => $advanceId, 'allocated_amount' => $amount, 'outstanding' => $due], 'Procedure advance applied');
    }

    if ($action === 'cancel') {
        requirePermission('cancel_procedure_order');
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($reason === '') throw new InvalidArgumentException('Cancellation reason is required.');
        $db->beginTransaction();
        $db->prepare("
            UPDATE procedure_orders
            SET clinical_status='cancelled', cancellation_reason=:reason,
                cancellation_fee=:fee, cancelled_by=:actor, cancelled_at=NOW(), updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':reason' => $reason,
            ':fee' => max(0, (float) ($input['cancellation_fee'] ?? 0)),
            ':actor' => (int) $user['id'],
            ':id' => $orderId,
        ]);
        logAudit((int) $user['id'], (int) $order['patient_id'], 'procedure_cancelled', 'procedure_order', $orderId, null, ['reason' => $reason]);
        $db->commit();
        successResponse(['order_id' => $orderId, 'clinical_status' => 'cancelled'], 'Procedure cancelled');
    }

    throw new InvalidArgumentException('Unsupported procedure action.');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Procedure payment error: ' . $e->getMessage());
    errorResponse('Unable to process procedure request.', 500);
}
