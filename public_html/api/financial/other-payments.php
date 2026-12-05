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
        $action = strtolower(trim((string) getParam('action', 'categories')));
        if ($action === 'categories') {
            requirePermission('view_other_payments');
            $stmt = $db->query("
                SELECT id, category_name, description, default_amount, amount_mode,
                       patient_required, invoice_required, is_active
                FROM financial_payment_categories
                WHERE is_active=1
                ORDER BY category_name
            ");
            successResponse(['items' => $stmt->fetchAll()], 'Payment categories loaded');
        }
        if ($action === 'advance') {
            requirePermission('view_patient_advance');
            $patientId = (int) getParam('patient_id', 0);
            if (!$patientId) errorResponse('Patient ID is required.', 422);
            requirePatientReadScope($user, $patientId, 'view_finances');
            $payments = $db->prepare("
                SELECT id, transaction_reference, external_reference, amount, unallocated_amount,
                       payment_method, payment_date, notes, status
                FROM payments
                WHERE patient_id=:patient_id
                  AND payment_type='advance'
                  AND status!='cancelled'
                ORDER BY payment_date DESC
            ");
            $payments->execute([':patient_id' => $patientId]);
            $rows = $payments->fetchAll();
            $total = 0.0;
            $available = 0.0;
            foreach ($rows as $row) {
                $total += (float) $row['amount'];
                $available += (float) ($row['unallocated_amount'] ?? $row['amount']);
            }
            successResponse([
                'payments' => $rows,
                'total_received' => round($total, 2),
                'available_balance' => round($available, 2),
            ], 'Advance balance loaded');
        }
        requirePermission('view_other_payments');
        $pagination = getPaginationParams();
        $where = ["(p.payment_type='other' OR p.payment_type='advance')"];
        $params = [];
        $patientId = (int) getParam('patient_id', 0);
        $search = trim((string) getParam('search', ''));
        $methodFilter = strtolower(trim((string) getParam('payment_method', '')));
        if ($patientId) {
            requirePatientReadScope($user, $patientId, 'view_finances');
            $where[] = 'p.patient_id=:patient_id';
            $params[':patient_id'] = $patientId;
        } else {
            $scope = patientScopeFilter($user, $params, 'p.patient_id');
            if ($scope !== null) $where[] = $scope;
        }
        if ($search !== '') {
            $where[] = '(pt.full_name LIKE :search OR pt.register_number LIKE :search OR p.transaction_reference LIKE :search OR p.reference_number LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        if ($methodFilter !== '') {
            $where[] = 'p.payment_method=:method';
            $params[':method'] = $methodFilter;
        }
        $count = $db->prepare("
            SELECT COUNT(*) FROM payments p
            LEFT JOIN patients pt ON pt.id=p.patient_id
            WHERE " . implode(' AND ', $where)
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $stmt = $db->prepare("
            SELECT p.*, pt.full_name AS patient_name, pt.register_number,
                   u.full_name AS received_by_name,
                   r.receipt_number
            FROM payments p
            LEFT JOIN patients pt ON pt.id=p.patient_id
            LEFT JOIN users u ON u.id=p.received_by
            LEFT JOIN financial_receipts r ON r.payment_id=p.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.payment_date DESC, p.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $key => $value) $stmt->bindValue($key, $value);
        $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();
        paginatedResponse($stmt->fetchAll(), $total, $pagination['page'], $pagination['limit']);
    }

    requireMethod('POST');
    $input = getJsonInput();
    $action = strtolower(trim((string) ($input['action'] ?? '')));

    if ($action === 'manage_category') {
        requirePermission('manage_other_payment_categories');
        $name = trim((string) ($input['category_name'] ?? ''));
        if ($name === '') errorResponse('Category name is required.', 422);
        $db->beginTransaction();
        $id = (int) ($input['id'] ?? 0);
        $amountMode = in_array(strtolower((string) ($input['amount_mode'] ?? 'editable')), ['fixed', 'editable'], true)
            ? strtolower((string) $input['amount_mode']) : 'editable';
        if ($id) {
            $db->prepare("
                UPDATE financial_payment_categories
                SET category_name=:name, description=:description, default_amount=:default_amount,
                    amount_mode=:amount_mode, patient_required=:patient_required,
                    invoice_required=:invoice_required, is_active=:is_active, updated_by=:actor
                WHERE id=:id
            ")->execute([
                ':name' => $name,
                ':description' => trim((string) ($input['description'] ?? '')) ?: null,
                ':default_amount' => isset($input['default_amount']) ? round((float) $input['default_amount'], 2) : null,
                ':amount_mode' => $amountMode,
                ':patient_required' => filter_var($input['patient_required'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':invoice_required' => filter_var($input['invoice_required'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':is_active' => filter_var($input['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':actor' => (int) $user['id'],
                ':id' => $id,
            ]);
        } else {
            $db->prepare("
                INSERT INTO financial_payment_categories
                    (category_name, description, default_amount, amount_mode, patient_required,
                     invoice_required, is_active, created_by, updated_by)
                VALUES
                    (:name, :description, :default_amount, :amount_mode, :patient_required,
                     :invoice_required, :is_active, :actor, :actor)
            ")->execute([
                ':name' => $name,
                ':description' => trim((string) ($input['description'] ?? '')) ?: null,
                ':default_amount' => isset($input['default_amount']) ? round((float) $input['default_amount'], 2) : null,
                ':amount_mode' => $amountMode,
                ':patient_required' => filter_var($input['patient_required'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':invoice_required' => filter_var($input['invoice_required'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':is_active' => filter_var($input['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':actor' => (int) $user['id'],
            ]);
            $id = (int) $db->lastInsertId();
        }
        logAudit((int) $user['id'], null, 'other_payment_category_changed', 'financial_category', $id);
        $db->commit();
        successResponse(['id' => $id], 'Payment category saved');
    }

    $action = strtolower(trim((string) ($input['action'] ?? 'record')));
    $patientId = (int) ($input['patient_id'] ?? 0);
    $amount = round((float) ($input['amount'] ?? 0), 2);
    $method = strtolower(trim((string) ($input['payment_method'] ?? 'cash')));
    $allowedMethods = ['cash', 'card', 'bank_transfer', 'bkash', 'nagad', 'other'];
    if ($amount <= 0) throw new InvalidArgumentException('Payment amount must be positive.');
    if (!in_array($method, $allowedMethods, true)) throw new InvalidArgumentException('Unsupported payment method.');
    $db->beginTransaction();

    if ($action === 'receive_advance') {
        requirePermission('receive_patient_advance');
        if (!$patientId) throw new InvalidArgumentException('Patient ID is required for an advance.');
        requirePatientScope($user, $patientId);
        $key = trim((string) ($input['idempotency_key'] ?? ''));
        if ($key !== '') {
            $dup = $db->prepare('SELECT id FROM payments WHERE idempotency_key=:key');
            $dup->execute([':key' => $key]);
            if ($existing = $dup->fetch()) {
                $db->commit();
                successResponse(['payment_id' => (int) $existing['id'], 'duplicate_reused' => true], 'Existing advance reused');
            }
        }
        $year = date('Y');
        $count = (int) $db->query("SELECT COUNT(*) FROM payments WHERE YEAR(payment_date)={$year}")->fetchColumn();
        $reference = 'ADV-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
        $db->prepare("
            INSERT INTO payments
                (patient_id, payment_type, payment_method, amount, discount, reference_number,
                 transaction_reference, external_reference, source, currency, unallocated_amount,
                 idempotency_key, payment_date, notes, received_by, status)
            VALUES
                (:patient_id, 'advance', :method, :amount, 0, :external,
                 :transaction, :external, 'other', 'BDT', :amount,
                 :key, :date, :notes, :actor, 'completed')
        ")->execute([
            ':patient_id' => $patientId,
            ':method' => $method,
            ':amount' => $amount,
            ':external' => trim((string) ($input['external_reference'] ?? '')) ?: null,
            ':transaction' => $reference,
            ':key' => $key ?: null,
            ':date' => $input['payment_date'] ?? date('Y-m-d H:i:s'),
            ':notes' => trim((string) ($input['notes'] ?? '')) ?: null,
            ':actor' => (int) $user['id'],
        ]);
        $paymentId = (int) $db->lastInsertId();
        $db->prepare("
            INSERT INTO financial_receipts
                (receipt_number, payment_id, patient_id, amount_received, payment_method, received_by)
            VALUES (:receipt, :payment_id, :patient_id, :amount, :method, :actor)
        ")->execute([
            ':receipt' => 'RCPT-ADV-' . str_pad((string) $paymentId, 7, '0', STR_PAD_LEFT),
            ':payment_id' => $paymentId,
            ':patient_id' => $patientId,
            ':amount' => $amount,
            ':method' => $method,
            ':actor' => (int) $user['id'],
        ]);
        logAudit((int) $user['id'], $patientId, 'advance_received', 'payment', $paymentId, null, ['amount' => $amount]);
        $db->commit();
        successResponse(['payment_id' => $paymentId, 'transaction_reference' => $reference], 'Advance received');
    }

    if ($action === 'record_payment') {
        requirePermission('create_other_payment');
        $categoryId = (int) ($input['category_id'] ?? 0);
        if (!$categoryId) throw new InvalidArgumentException('Payment category is required.');
        $categoryStmt = $db->prepare('SELECT * FROM financial_payment_categories WHERE id=:id AND is_active=1');
        $categoryStmt->execute([':id' => $categoryId]);
        $category = $categoryStmt->fetch();
        if (!$category) throw new InvalidArgumentException('Payment category is unavailable.');
        if ((int) $category['patient_required'] === 1 && !$patientId) throw new InvalidArgumentException('Patient is required for this category.');
        if ($patientId) requirePatientScope($user, $patientId);
        if ((string) $category['amount_mode'] === 'fixed'
            && (float) $category['default_amount'] !== $amount
            && !hasPermission($user, 'override_fixed_payment')) {
            throw new InvalidArgumentException('This category has a fixed fee.');
        }

        $key = trim((string) ($input['idempotency_key'] ?? ''));
        if ($key !== '') {
            $dup = $db->prepare('SELECT id FROM payments WHERE idempotency_key=:key');
            $dup->execute([':key' => $key]);
            if ($existing = $dup->fetch()) {
                $db->commit();
                successResponse(['payment_id' => (int) $existing['id'], 'duplicate_reused' => true], 'Existing payment reused');
            }
        }

        $invoiceId = null;
        if ((int) $category['invoice_required'] === 1) {
            if (!$patientId) throw new InvalidArgumentException('An invoice requires a patient.');
            $year = date('Y');
            $count = (int) $db->query("SELECT COUNT(*) FROM invoices WHERE YEAR(invoice_date)={$year}")->fetchColumn();
            $invoiceNumber = 'INV-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
            $db->prepare("
                INSERT INTO invoices
                    (patient_id, invoice_number, invoice_date, due_date, subtotal, discount, tax, total,
                     paid_amount, due_amount, currency, status, notes, created_by, source_module)
                VALUES
                    (:patient_id, :invoice_number, :date, :date, :amount, 0, 0, :amount,
                     0, :amount, 'BDT', 'issued', :notes, :actor, 'other')
            ")->execute([
                ':patient_id' => $patientId,
                ':invoice_number' => $invoiceNumber,
                ':date' => $input['payment_date'] ?? date('Y-m-d'),
                ':amount' => $amount,
                ':notes' => trim((string) ($input['notes'] ?? '')) ?: null,
                ':actor' => (int) $user['id'],
            ]);
            $invoiceId = (int) $db->lastInsertId();
            $db->prepare("
                INSERT INTO invoice_items
                    (invoice_id, item_type, description, quantity, unit_price, item_total, discount, source_module)
                VALUES (:invoice_id, 'service', :description, 1, :amount, :amount, 0, 'other')
            ")->execute([
                ':invoice_id' => $invoiceId,
                ':description' => $category['category_name'],
                ':amount' => $amount,
            ]);
        }

        $year = date('Y');
        $count = (int) $db->query("SELECT COUNT(*) FROM payments WHERE YEAR(payment_date)={$year}")->fetchColumn();
        $reference = 'OTH-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
        $db->prepare("
            INSERT INTO payments
                (patient_id, payment_type, payment_method, amount, discount, reference_number,
                 transaction_reference, external_reference, source, currency, unallocated_amount,
                 idempotency_key, payment_date, notes, received_by, status)
            VALUES
                (:patient_id, 'other', :method, :amount, 0, :external, :transaction,
                 :external, 'other', 'BDT', :unallocated, :key, :date, :notes, :actor, 'completed')
        ")->execute([
            ':patient_id' => $patientId ?: null,
            ':method' => $method,
            ':amount' => $amount,
            ':external' => trim((string) ($input['external_reference'] ?? '')) ?: null,
            ':transaction' => $reference,
            ':unallocated' => $invoiceId ? 0 : $amount,
            ':key' => $key ?: null,
            ':date' => $input['payment_date'] ?? date('Y-m-d H:i:s'),
            ':notes' => trim((string) ($input['notes'] ?? '')) ?: null,
            ':actor' => (int) $user['id'],
        ]);
        $paymentId = (int) $db->lastInsertId();
        if ($invoiceId) {
            $db->prepare("
                INSERT INTO payment_allocations
                    (payment_id, invoice_id, allocated_amount, allocated_by)
                VALUES (:payment_id, :invoice_id, :amount, :actor)
            ")->execute([
                ':payment_id' => $paymentId,
                ':invoice_id' => $invoiceId,
                ':amount' => $amount,
                ':actor' => (int) $user['id'],
            ]);
            $db->prepare("UPDATE invoices SET paid_amount=:amount, due_amount=0, status='paid', updated_at=NOW() WHERE id=:id")
                ->execute([':amount' => $amount, ':id' => $invoiceId]);
        }
        $db->prepare("
            INSERT INTO financial_receipts
                (receipt_number, payment_id, patient_id, amount_received, payment_method, received_by, invoice_id)
            VALUES (:receipt, :payment_id, :patient_id, :amount, :method, :actor, :invoice_id)
        ")->execute([
            ':receipt' => 'RCPT-OTH-' . str_pad((string) $paymentId, 7, '0', STR_PAD_LEFT),
            ':payment_id' => $paymentId,
            ':patient_id' => $patientId ?: null,
            ':amount' => $amount,
            ':method' => $method,
            ':actor' => (int) $user['id'],
            ':invoice_id' => $invoiceId,
        ]);
        logAudit((int) $user['id'], $patientId ?: null, 'other_payment_received', 'payment', $paymentId, null, ['amount' => $amount, 'category_id' => $categoryId]);
        $db->commit();
        successResponse(['payment_id' => $paymentId, 'invoice_id' => $invoiceId, 'transaction_reference' => $reference], 'Other payment recorded');
    }

    throw new InvalidArgumentException('Unsupported other payment action.');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Other payment error: ' . $e->getMessage());
    errorResponse('Unable to process other payment.', 500);
}
