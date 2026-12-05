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
        requirePermission('view_appointment_payment');
        $action = strtolower(trim((string) getParam('action', 'list')));

        if ($action === 'fees') {
            requirePermission('view_appointment_fee');
            $stmt = $db->query("
                SELECT fc.*, u.full_name AS doctor_name
                FROM appointment_fee_config fc
                LEFT JOIN users u ON u.id=fc.doctor_id
                WHERE fc.is_active=1
                ORDER BY u.full_name, fc.appointment_type, fc.effective_start DESC
            ");
            successResponse(['items' => $stmt->fetchAll()], 'Appointment fees loaded');
        }

        if ($action === 'detail') {
            $appointmentId = (int) getParam('appointment_id', 0);
            if (!$appointmentId) errorResponse('Appointment ID is required.', 422);
            $stmt = $db->prepare("
                SELECT a.*, p.full_name AS patient_name, p.register_number, p.phone AS patient_phone,
                       u.full_name AS doctor_name
                FROM appointments a
                LEFT JOIN patients p ON p.id=a.patient_id
                LEFT JOIN users u ON u.id=a.doctor_id
                WHERE a.id=:id
            ");
            $stmt->execute([':id' => $appointmentId]);
            $appointment = $stmt->fetch();
            if (!$appointment) errorResponse('Appointment not found.', 404);
            if (!empty($appointment['patient_id'])) {
                requirePatientReadScope($user, (int) $appointment['patient_id'], 'view_appointment_payment');
            }

            $feeCategory = (string) ($appointment['type'] ?: 'regular');
            $feeStmt = $db->prepare("
                SELECT * FROM appointment_fee_config
                WHERE is_active=1
                  AND effective_start<=:date
                  AND (effective_end IS NULL OR effective_end>=:date)
                  AND appointment_type=:category
                  AND (:doctor_id=0 OR doctor_id=:doctor_id)
                ORDER BY CASE WHEN doctor_id=:doctor_id THEN 0 ELSE 1 END, effective_start DESC
                LIMIT 1
            ");
            $feeStmt->execute([
                ':date' => $appointment['appointment_date'],
                ':category' => $feeCategory,
                ':doctor_id' => (int) ($appointment['doctor_id'] ?? 0),
            ]);
            $fee = $feeStmt->fetch();
            $feeAmount = $fee ? (float) $fee['fee'] : (float) ($appointment['fee_snapshot'] ?? 0);

            $linkStmt = $db->prepare('SELECT * FROM appointment_financial_links WHERE appointment_id=:id');
            $linkStmt->execute([':id' => $appointmentId]);
            $link = $linkStmt->fetch();
            $invoice = null;
            $payments = [];
            $receipts = [];
            if ($link) {
                $invoiceStmt = $db->prepare('SELECT * FROM invoices WHERE id=:id');
                $invoiceStmt->execute([':id' => (int) $link['invoice_id']]);
                $invoice = $invoiceStmt->fetch();
                $allocatedStmt = $db->prepare("
                    SELECT pa.*, pay.payment_method, pay.payment_date, pay.transaction_reference
                    FROM payment_allocations pa
                    LEFT JOIN payments pay ON pay.id=pa.payment_id
                    WHERE pa.invoice_id=:invoice_id
                    ORDER BY pa.allocation_date DESC
                ");
                $allocatedStmt->execute([':invoice_id' => (int) $link['invoice_id']]);
                $payments = $allocatedStmt->fetchAll();
                $receiptStmt = $db->prepare("
                    SELECT * FROM financial_receipts
                    WHERE invoice_id=:invoice_id
                    ORDER BY receipt_date DESC
                ");
                $receiptStmt->execute([':invoice_id' => (int) $link['invoice_id']]);
                $receipts = $receiptStmt->fetchAll();
            }

            $allocated = 0.0;
            foreach ($payments as $payment) $allocated += (float) $payment['allocated_amount'];
            $refundStmt = $db->prepare("
                SELECT COALESCE(SUM(refund_amount),0)
                FROM financial_refunds
                WHERE status='processed' AND invoice_id=:invoice_id
            ");
            $refunded = 0.0;
            $advanceStmt = $db->prepare("
                SELECT id, transaction_reference, amount, unallocated_amount, payment_date, payment_method
                FROM payments
                WHERE patient_id=:patient_id
                  AND status!='cancelled'
                  AND COALESCE(unallocated_amount, amount)>0
                ORDER BY payment_date DESC
            ");
            $advanceStmt->execute([':patient_id' => (int) $appointment['patient_id']]);
            $advances = $advanceStmt->fetchAll();
            if ($link) {
                $refundStmt->execute([':invoice_id' => (int) $link['invoice_id']]);
                $refunded = (float) $refundStmt->fetchColumn();
            }
            $outstanding = $invoice ? max(0, round((float) $invoice['total'] - $allocated + $refunded, 2)) : $feeAmount;

            successResponse([
                'appointment' => $appointment,
                'fee' => [
                    'amount' => $feeAmount,
                    'category' => $feeCategory,
                    'currency' => $fee ? (string) $fee['currency'] : 'BDT',
                    'fee_config_id' => $fee ? (int) $fee['id'] : null,
                ],
                'invoice' => $invoice,
                'payments' => $payments,
                'receipts' => $receipts,
                'previously_paid' => round($allocated - $refunded, 2),
                'outstanding' => $outstanding,
                'advances' => $advances,
            ], 'Appointment payment detail loaded');
        }

        $where = ["a.status NOT IN ('cancelled','no_show')"];
        $params = [];
        $date = trim((string) getParam('date', ''));
        $doctorId = (int) getParam('doctor_id', 0);
        $paymentStatus = strtolower(trim((string) getParam('payment_status', '')));
        $search = trim((string) getParam('search', ''));
        if ($date !== '') {
            $where[] = 'a.appointment_date=:date';
            $params[':date'] = $date;
        }
        if ($doctorId) {
            $where[] = 'a.doctor_id=:doctor_id';
            $params[':doctor_id'] = $doctorId;
        }
        if ($search !== '') {
            $where[] = '(COALESCE(p.full_name,a.patient_name) LIKE :search OR p.register_number LIKE :search OR a.request_number LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        $scope = patientScopeFilter($user, $params, 'a.patient_id');
        if ($scope !== null) $where[] = $scope;

        $pagination = getPaginationParams();
        $countSql = "SELECT COUNT(*) FROM appointments a LEFT JOIN patients p ON p.id=a.patient_id WHERE " . implode(' AND ', $where);
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT a.id, a.patient_id, a.request_number, a.appointment_date, a.appointment_time,
                   a.type, a.status, a.doctor_id, a.fee_snapshot, a.currency,
                   COALESCE(p.full_name,a.patient_name) AS patient_name,
                   p.register_number, p.phone AS patient_phone,
                   u.full_name AS doctor_name,
                   afl.invoice_id, afl.fee_snapshot AS linked_fee_snapshot,
                   i.total AS invoice_total, i.status AS invoice_status
            FROM appointments a
            LEFT JOIN patients p ON p.id=a.patient_id
            LEFT JOIN users u ON u.id=a.doctor_id
            LEFT JOIN appointment_financial_links afl ON afl.appointment_id=a.id
            LEFT JOIN invoices i ON i.id=afl.invoice_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY a.appointment_date DESC, a.appointment_time ASC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) $stmt->bindValue($key, $value);
        $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $paid = 0.0;
            $refunded = 0.0;
            if ($row['invoice_id']) {
                $allocStmt = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE invoice_id=:id');
                $allocStmt->execute([':id' => (int) $row['invoice_id']]);
                $paid = (float) $allocStmt->fetchColumn();
                $refundStmt = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds WHERE invoice_id=:id AND status='processed'");
                $refundStmt->execute([':id' => (int) $row['invoice_id']]);
                $refunded = (float) $refundStmt->fetchColumn();
            }
            $fee = (float) ($row['linked_fee_snapshot'] ?? $row['fee_snapshot'] ?? 0);
            $total = $row['invoice_total'] !== null ? (float) $row['invoice_total'] : $fee;
            $outstanding = max(0, round($total - $paid + $refunded, 2));
            $status = $outstanding <= 0.001 ? 'paid' : ($paid > $refunded ? 'partial' : 'unpaid');
            if ($paymentStatus !== '' && $status !== $paymentStatus) continue;
            $row['fee'] = $fee;
            $row['total'] = $total;
            $row['paid'] = round($paid - $refunded, 2);
            $row['outstanding'] = $outstanding;
            $row['payment_status'] = $status;
            $items[] = $row;
        }
        paginatedResponse($items, $total, $pagination['page'], $pagination['limit']);
    }

    requireMethod('POST');
    $input = getJsonInput();
    $action = strtolower(trim((string) ($input['action'] ?? '')));

    if ($action === 'manage_fee') {
        requirePermission('manage_appointment_fee');
        $doctorId = (int) ($input['doctor_id'] ?? 0);
        $category = trim((string) ($input['appointment_type'] ?? 'regular'));
        $fee = round((float) ($input['fee'] ?? 0), 2);
        $effectiveStart = trim((string) ($input['effective_start'] ?? date('Y-m-d')));
        if ($fee < 0 || $category === '') errorResponse('Valid fee and appointment type are required.', 422);
        $db->beginTransaction();
        $id = (int) ($input['id'] ?? 0);
        if ($id) {
            $db->prepare("
                UPDATE appointment_fee_config
                SET doctor_id=:doctor_id, department=:department, appointment_type=:category,
                    fee=:fee, currency=:currency, effective_start=:effective_start,
                    effective_end=:effective_end, is_active=:is_active, updated_by=:actor
                WHERE id=:id
            ")->execute([
                ':doctor_id' => $doctorId ?: null,
                ':department' => trim((string) ($input['department'] ?? '')) ?: null,
                ':category' => $category,
                ':fee' => $fee,
                ':currency' => 'BDT',
                ':effective_start' => $effectiveStart,
                ':effective_end' => trim((string) ($input['effective_end'] ?? '')) ?: null,
                ':is_active' => filter_var($input['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':actor' => (int) $user['id'],
                ':id' => $id,
            ]);
            logAudit((int) $user['id'], null, 'appointment_fee_updated', 'appointment_fee', $id);
        } else {
            $db->prepare("
                INSERT INTO appointment_fee_config
                    (doctor_id, department, appointment_type, fee, currency, effective_start,
                     effective_end, is_active, created_by, updated_by)
                VALUES
                    (:doctor_id, :department, :category, :fee, 'BDT', :effective_start,
                     :effective_end, :is_active, :actor, :actor)
            ")->execute([
                ':doctor_id' => $doctorId ?: null,
                ':department' => trim((string) ($input['department'] ?? '')) ?: null,
                ':category' => $category,
                ':fee' => $fee,
                ':effective_start' => $effectiveStart,
                ':effective_end' => trim((string) ($input['effective_end'] ?? '')) ?: null,
                ':is_active' => filter_var($input['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':actor' => (int) $user['id'],
            ]);
            $id = (int) $db->lastInsertId();
            logAudit((int) $user['id'], null, 'appointment_fee_created', 'appointment_fee', $id);
        }
        $db->commit();
        successResponse(['id' => $id], 'Appointment fee saved');
    }

    $appointmentId = (int) ($input['appointment_id'] ?? 0);
    if (!$appointmentId) errorResponse('Appointment ID is required.', 422);
    $appointmentStmt = $db->prepare('SELECT * FROM appointments WHERE id=:id');
    $appointmentStmt->execute([':id' => $appointmentId]);
    $appointment = $appointmentStmt->fetch();
    if (!$appointment) errorResponse('Appointment not found.', 404);
    if (!empty($appointment['patient_id'])) requirePatientScope($user, (int) $appointment['patient_id']);

    if ($action === 'ensure_invoice') {
        requirePermission('create_appointment_invoice');
        $db->beginTransaction();
        $lock = $db->prepare('SELECT * FROM appointment_financial_links WHERE appointment_id=:id FOR UPDATE');
        $lock->execute([':id' => $appointmentId]);
        $existingLink = $lock->fetch();
        if ($existingLink) {
            $db->commit();
            successResponse(['invoice_id' => (int) $existingLink['invoice_id'], 'duplicate_reused' => true], 'Existing appointment invoice reused');
        }

        $category = (string) ($appointment['type'] ?: 'regular');
        $feeStmt = $db->prepare("
            SELECT * FROM appointment_fee_config
            WHERE is_active=1
              AND effective_start<=:date
              AND (effective_end IS NULL OR effective_end>=:date)
              AND appointment_type=:category
              AND (:doctor_id=0 OR doctor_id=:doctor_id)
            ORDER BY CASE WHEN doctor_id=:doctor_id THEN 0 ELSE 1 END, effective_start DESC
            LIMIT 1
        ");
        $feeStmt->execute([
            ':date' => $appointment['appointment_date'],
            ':category' => $category,
            ':doctor_id' => (int) ($appointment['doctor_id'] ?? 0),
        ]);
        $fee = $feeStmt->fetch();
        $feeAmount = $fee ? (float) $fee['fee'] : (float) ($appointment['fee_snapshot'] ?? 0);
        $feeConfigId = $fee ? (int) $fee['id'] : null;
        if ($feeAmount <= 0) throw new InvalidArgumentException('A valid server-configured appointment fee is required.');

        $invoiceStmt = $db->prepare("
            INSERT INTO invoices
                (patient_id, invoice_number, invoice_date, due_date, subtotal, discount, tax, total,
                 paid_amount, due_amount, currency, status, notes, created_by, source_module, source_record_id)
            VALUES
                (:patient_id, :invoice_number, :invoice_date, :due_date, :subtotal, 0, 0, :total,
                 0, :due_amount, 'BDT', 'issued', :notes, :created_by, 'appointment', :appointment_id)
        ");
        $year = date('Y');
        $count = (int) $db->query("SELECT COUNT(*) FROM invoices WHERE YEAR(invoice_date)={$year}")->fetchColumn();
        $invoiceNumber = 'INV-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
        $invoiceStmt->execute([
            ':patient_id' => (int) $appointment['patient_id'],
            ':invoice_number' => $invoiceNumber,
            ':invoice_date' => $appointment['appointment_date'],
            ':due_date' => $appointment['appointment_date'],
            ':subtotal' => $feeAmount,
            ':total' => $feeAmount,
            ':due_amount' => $feeAmount,
            ':notes' => 'Appointment consultation fee',
            ':created_by' => (int) $user['id'],
            ':appointment_id' => $appointmentId,
        ]);
        $invoiceId = (int) $db->lastInsertId();

        $itemStmt = $db->prepare("
            INSERT INTO invoice_items
                (invoice_id, item_type, description, quantity, unit_price, item_total, discount,
                 source_module, source_record_id, service_date)
            VALUES
                (:invoice_id, 'service', :description, 1, :unit_price, :item_total, 0,
                 'appointment', :appointment_id, :service_date)
        ");
        $itemStmt->execute([
            ':invoice_id' => $invoiceId,
            ':description' => 'Appointment consultation',
            ':unit_price' => $feeAmount,
            ':item_total' => $feeAmount,
            ':appointment_id' => $appointmentId,
            ':service_date' => $appointment['appointment_date'],
        ]);
        $itemId = (int) $db->lastInsertId();

        $linkStmt = $db->prepare("
            INSERT INTO appointment_financial_links
                (appointment_id, invoice_id, invoice_item_id, fee_snapshot, fee_category,
                 currency, fee_config_id, doctor_id, created_by)
            VALUES
                (:appointment_id, :invoice_id, :item_id, :fee_snapshot, :fee_category,
                 'BDT', :fee_config_id, :doctor_id, :created_by)
        ");
        $linkStmt->execute([
            ':appointment_id' => $appointmentId,
            ':invoice_id' => $invoiceId,
            ':item_id' => $itemId,
            ':fee_snapshot' => $feeAmount,
            ':fee_category' => $category,
            ':fee_config_id' => $feeConfigId,
            ':doctor_id' => (int) ($appointment['doctor_id'] ?? 0) ?: null,
            ':created_by' => (int) $user['id'],
        ]);
        $db->prepare("
            UPDATE appointments
            SET fee_snapshot=:fee, fee_category=:category, fee_config_id=:fee_config_id,
                currency='BDT', updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':fee' => $feeAmount,
            ':category' => $category,
            ':fee_config_id' => $feeConfigId,
            ':id' => $appointmentId,
        ]);
        logAudit((int) $user['id'], (int) $appointment['patient_id'], 'appointment_invoice_created', 'appointment', $appointmentId, null, ['invoice_id' => $invoiceId, 'fee' => $feeAmount]);
        $db->commit();
        successResponse(['invoice_id' => $invoiceId, 'invoice_number' => $invoiceNumber, 'fee' => $feeAmount], 'Appointment invoice created');
    }

    if ($action === 'record_payment') {
        requirePermission('record_appointment_payment');
        $amount = round((float) ($input['amount'] ?? 0), 2);
        if ($amount <= 0) throw new InvalidArgumentException('Payment amount must be positive.');
        $method = strtolower(trim((string) ($input['payment_method'] ?? 'cash')));
        $allowedMethods = ['cash', 'card', 'bank_transfer', 'bkash', 'nagad', 'other'];
        if (!in_array($method, $allowedMethods, true)) throw new InvalidArgumentException('Unsupported payment method.');
        $db->beginTransaction();

        $linkStmt = $db->prepare('SELECT * FROM appointment_financial_links WHERE appointment_id=:id');
        $linkStmt->execute([':id' => $appointmentId]);
        $link = $linkStmt->fetch();
        if (!$link) throw new InvalidArgumentException('Create the appointment invoice before recording payment.');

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
        if ($amount > $outstanding + 0.001) throw new InvalidArgumentException('Payment exceeds the server-calculated outstanding balance.');

        $idempotencyKey = trim((string) ($input['idempotency_key'] ?? ''));
        if ($idempotencyKey !== '') {
            $dupStmt = $db->prepare('SELECT id FROM payments WHERE idempotency_key=:key');
            $dupStmt->execute([':key' => $idempotencyKey]);
            if ($dup = $dupStmt->fetch()) {
                $db->commit();
                successResponse(['payment_id' => (int) $dup['id'], 'duplicate_reused' => true], 'Existing appointment payment reused');
            }
        }

        $year = date('Y');
        $count = (int) $db->query("SELECT COUNT(*) FROM payments WHERE YEAR(payment_date)={$year}")->fetchColumn();
        $reference = 'PAY-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
        $paymentStmt = $db->prepare("
            INSERT INTO payments
                (patient_id, payment_type, payment_method, amount, discount, reference_number,
                 transaction_reference, external_reference, source, currency, unallocated_amount,
                 idempotency_key, payment_date, notes, received_by, status)
            VALUES
                (:patient_id, 'appointment', :method, :amount, 0, :external_reference,
                 :transaction_reference, :external_reference, 'appointment', 'BDT', 0,
                 :idempotency_key, :payment_date, :notes, :received_by, 'completed')
        ");
        $paymentStmt->execute([
            ':patient_id' => (int) $appointment['patient_id'],
            ':method' => $method,
            ':amount' => $amount,
            ':external_reference' => trim((string) ($input['external_reference'] ?? '')) ?: null,
            ':transaction_reference' => $reference,
            ':idempotency_key' => $idempotencyKey ?: null,
            ':payment_date' => $input['payment_date'] ?? date('Y-m-d H:i:s'),
            ':notes' => 'Appointment payment for ' . (string) $appointment['request_number'],
            ':received_by' => (int) $user['id'],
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

        $receiptStmt = $db->prepare("
            INSERT INTO financial_receipts
                (receipt_number, payment_id, patient_id, amount_received, payment_method, received_by, invoice_id)
            VALUES (:receipt_number, :payment_id, :patient_id, :amount, :method, :received_by, :invoice_id)
        ");
        $receiptStmt->execute([
            ':receipt_number' => 'RCPT-APT-' . str_pad((string) $paymentId, 7, '0', STR_PAD_LEFT),
            ':payment_id' => $paymentId,
            ':patient_id' => (int) $appointment['patient_id'],
            ':amount' => $amount,
            ':method' => $method,
            ':received_by' => (int) $user['id'],
            ':invoice_id' => (int) $link['invoice_id'],
        ]);
        $receiptId = (int) $db->lastInsertId();

        $paidNow = round($allocated + $amount - $refunded, 2);
        $dueNow = round(max(0, (float) $invoice['total'] - $paidNow), 2);
        $db->prepare("
            UPDATE invoices
            SET paid_amount=:paid, due_amount=:due,
                status=:status, updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':paid' => max(0, $paidNow),
            ':due' => $dueNow,
            ':status' => $dueNow <= 0.001 ? 'paid' : 'partially_paid',
            ':id' => (int) $link['invoice_id'],
        ]);

        logAudit((int) $user['id'], (int) $appointment['patient_id'], 'appointment_payment_received', 'appointment', $appointmentId, null, [
            'payment_id' => $paymentId,
            'receipt_id' => $receiptId,
            'amount' => $amount,
        ]);
        $db->commit();
        successResponse([
            'payment_id' => $paymentId,
            'receipt_id' => $receiptId,
            'transaction_reference' => $reference,
            'outstanding' => $dueNow,
        ], 'Appointment payment recorded');
    }

    if ($action === 'apply_advance') {
        requirePermission('apply_appointment_advance');
        $advancePaymentId = (int) ($input['advance_payment_id'] ?? 0);
        $amount = round((float) ($input['amount'] ?? 0), 2);
        if (!$advancePaymentId || $amount <= 0) throw new InvalidArgumentException('Advance payment and positive amount are required.');
        $db->beginTransaction();
        $linkStmt = $db->prepare('SELECT * FROM appointment_financial_links WHERE appointment_id=:id');
        $linkStmt->execute([':id' => $appointmentId]);
        $link = $linkStmt->fetch();
        if (!$link) throw new InvalidArgumentException('Create the appointment invoice before applying an advance.');

        $advanceStmt = $db->prepare('SELECT * FROM payments WHERE id=:id');
        $advanceStmt->execute([':id' => $advancePaymentId]);
        $advance = $advanceStmt->fetch();
        if (!$advance) throw new InvalidArgumentException('Advance payment not found.');
        if ((int) $advance['patient_id'] !== (int) $appointment['patient_id']) {
            throw new InvalidArgumentException('This advance belongs to another patient.');
        }

        $unallocated = (float) ($advance['unallocated_amount'] ?? $advance['amount']);
        if ($amount > $unallocated + 0.001) throw new InvalidArgumentException('Amount exceeds the available advance balance.');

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
        if ($amount > $outstanding + 0.001) throw new InvalidArgumentException('Amount exceeds the appointment invoice outstanding balance.');

        $db->prepare("
            INSERT INTO payment_allocations
                (payment_id, invoice_id, invoice_item_id, allocated_amount, allocated_by)
            VALUES (:payment_id, :invoice_id, :item_id, :amount, :actor)
        ")->execute([
            ':payment_id' => $advancePaymentId,
            ':invoice_id' => (int) $link['invoice_id'],
            ':item_id' => (int) $link['invoice_item_id'],
            ':amount' => $amount,
            ':actor' => (int) $user['id'],
        ]);
        $db->prepare('UPDATE payments SET unallocated_amount=:amount WHERE id=:id')
            ->execute([':amount' => round($unallocated - $amount, 2), ':id' => $advancePaymentId]);
        $paidNow = round($allocated + $amount - $refunded, 2);
        $dueNow = round(max(0, (float) $invoice['total'] - $paidNow), 2);
        $db->prepare("UPDATE invoices SET paid_amount=:paid, due_amount=:due, status=:status, updated_at=NOW() WHERE id=:id")
            ->execute([
                ':paid' => max(0, $paidNow),
                ':due' => $dueNow,
                ':status' => $dueNow <= 0.001 ? 'paid' : 'partially_paid',
                ':id' => (int) $link['invoice_id'],
            ]);
        logAudit((int) $user['id'], (int) $appointment['patient_id'], 'appointment_advance_allocated', 'appointment', $appointmentId, null, [
            'advance_payment_id' => $advancePaymentId,
            'amount' => $amount,
        ]);
        $db->commit();
        successResponse(['advance_payment_id' => $advancePaymentId, 'allocated_amount' => $amount, 'outstanding' => $dueNow], 'Advance applied');
    }

    throw new InvalidArgumentException('Unsupported appointment payment action.');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Appointment payment error: ' . $e->getMessage());
    errorResponse('Unable to process appointment payment.', 500);
}
