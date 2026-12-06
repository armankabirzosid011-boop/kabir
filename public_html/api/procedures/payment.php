<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
$user = requireAuth();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $db = Database::getInstance();

    $recordProcedureEvent = function(PDO $db, int $orderId, array $actor, string $action, ?string $previous, ?string $new, ?string $reason = null, array $metadata = []) use ($user): void {
        $db->prepare("
            INSERT INTO procedure_events
                (procedure_order_id, actor_user_id, action, previous_status, new_status, reason, metadata)
            VALUES (:order_id, :actor, :action, :previous, :new, :reason, :metadata)
        ")->execute([
            ':order_id' => $orderId,
            ':actor' => (int) $actor['id'],
            ':action' => $action,
            ':previous' => $previous,
            ':new' => $new,
            ':reason' => $reason,
            ':metadata' => $metadata ? json_encode($metadata) : null,
        ]);
    };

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
            $eventsStmt = $db->prepare('
                SELECT pe.*, u.full_name AS actor_name
                FROM procedure_events pe
                LEFT JOIN users u ON u.id=pe.actor_user_id
                WHERE pe.procedure_order_id=:id
                ORDER BY pe.created_at DESC, pe.id DESC
            ');
            $eventsStmt->execute([':id' => $orderId]);
            $events = $eventsStmt->fetchAll();
            $documentationStmt = $db->prepare('
                SELECT * FROM procedure_documentation
                WHERE procedure_order_id=:id
                ORDER BY created_at DESC, id DESC
            ');
            $documentationStmt->execute([':id' => $orderId]);
            $documentation = $documentationStmt->fetchAll();
            if (($user['session_type'] ?? '') === 'patient') {
                $events = [];
                $documentation = array_values(array_filter($documentation, fn($row) =>
                    (int) ($row['patient_visible'] ?? 0) === 1
                    && in_array((string) ($row['documentation_state'] ?? ''), ['finalized', 'released'], true)
                ));
                foreach ($documentation as &$patientDocument) {
                    unset(
                        $patientDocument['created_by'], $patientDocument['finalized_by'],
                        $patientDocument['performing_clinician_id'], $patientDocument['supporting_staff'],
                        $patientDocument['consent_document_ref'], $patientDocument['pre_procedure_assessment_ref'],
                        $patientDocument['amendment_reason'], $patientDocument['original_documentation_id']
                    );
                }
                unset($patientDocument);
                unset($order['reviewed_by'], $order['scheduled_by'], $order['supporting_staff']);
                unset($order['not_performed_reason'], $order['entered_in_error_reason'], $order['reschedule_reason']);
                unset($order['cancellation_reason'], $order['performed_clinician_id'], $order['clinical_note_id']);
            }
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
                'events' => $events,
                'documentation' => $documentation,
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
            if (!empty($row['invoice_id'])) {
                $receiptStmt = $db->prepare("
                    SELECT receipt_number, receipt_date, amount_received, status
                    FROM financial_receipts
                    WHERE invoice_id=:invoice_id
                    ORDER BY receipt_date DESC, id DESC
                    LIMIT 5
                ");
                $receiptStmt->execute([':invoice_id' => (int) $row['invoice_id']]);
                $row['receipts'] = $receiptStmt->fetchAll();
            } else {
                $row['receipts'] = [];
            }
            if (($user['session_type'] ?? '') === 'patient') {
                if ((int) ($row['patient_visible'] ?? 0) !== 1) {
                    $row['follow_up_instructions'] = null;
                }
                unset(
                    $row['reviewed_by'], $row['scheduled_by'], $row['supporting_staff'],
                    $row['not_performed_reason'], $row['entered_in_error_reason'],
                    $row['reschedule_reason'], $row['cancellation_reason'],
                    $row['performed_clinician_id'], $row['clinical_note_id'],
                    $row['consent_document_ref'], $row['pre_procedure_assessment_ref']
                );
            }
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
        $admissionId = (int) ($input['admission_id'] ?? 0) ?: null;
        if ($admissionId) {
            $admissionStmt = $db->prepare('SELECT patient_id FROM admissions WHERE id=:id');
            $admissionStmt->execute([':id' => $admissionId]);
            $admission = $admissionStmt->fetch();
            if (!$admission || (int) $admission['patient_id'] !== $patientId) {
                throw new InvalidArgumentException('Admission does not belong to the selected patient.');
            }
        }
        $encounterId = (int) ($input['encounter_id'] ?? 0) ?: null;
        if ($encounterId) {
            $encounterTable = $db->prepare("
                SELECT COUNT(*) FROM information_schema.TABLES
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounters'
            ");
            $encounterTable->execute();
            if ((int) $encounterTable->fetchColumn() > 0) {
                $encounterStmt = $db->prepare('SELECT patient_id FROM encounters WHERE id=:id');
                $encounterStmt->execute([':id' => $encounterId]);
                $encounter = $encounterStmt->fetch();
                if (!$encounter || (int) $encounter['patient_id'] !== $patientId) {
                    throw new InvalidArgumentException('Encounter does not belong to the selected patient.');
                }
            }
        }
        $idempotencyKey = trim((string) ($input['idempotency_key'] ?? ''));
        if ($idempotencyKey !== '') {
            $keyStmt = $db->prepare('SELECT id FROM procedure_orders WHERE idempotency_key=:key LIMIT 1');
            $keyStmt->execute([':key' => $idempotencyKey]);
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
                 currency, priority, department, location, consent_required, consent_status,
                 pre_procedure_assessment_ref, created_by, idempotency_key)
            VALUES
                (:patient_id, :procedure_id, :procedure_name, :procedure_code,
                 :ordering_provider, :performing_provider, :appointment_id, :admission_id,
                 :encounter_id, :indication, :planned_at, 'requested', :fee,
                 'BDT', :priority, :department, :location, :consent_required, :consent_status,
                 :assessment_ref, :created_by, :idempotency_key)
        ");
        $orderStmt->execute([
            ':patient_id' => $patientId,
            ':procedure_id' => $procedureId,
            ':procedure_name' => $procedure['procedure_name'],
            ':procedure_code' => $procedure['procedure_code'],
            ':ordering_provider' => (int) $user['id'],
            ':performing_provider' => (int) ($input['performing_provider_id'] ?? 0) ?: null,
            ':appointment_id' => (int) ($input['appointment_id'] ?? 0) ?: null,
            ':admission_id' => (int) ($input['admission_id'] ?? 0) ?: null,
            ':encounter_id' => (int) ($input['encounter_id'] ?? 0) ?: null,
            ':indication' => trim((string) ($input['clinical_indication'] ?? '')) ?: null,
            ':planned_at' => $input['planned_at'] ?? null,
            ':fee' => $fee,
            ':priority' => in_array(strtolower(trim((string) ($input['priority'] ?? 'routine'))), ['routine','urgent','stat'], true)
                ? strtolower(trim((string) $input['priority'])) : 'routine',
            ':department' => trim((string) ($input['department'] ?? $procedure['department'] ?? '')) ?: null,
            ':location' => trim((string) ($input['location'] ?? '')) ?: null,
            ':consent_required' => filter_var($input['consent_required'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            ':consent_status' => 'not_recorded',
            ':assessment_ref' => trim((string) ($input['pre_procedure_assessment_ref'] ?? '')) ?: null,
            ':created_by' => (int) $user['id'],
            ':idempotency_key' => $idempotencyKey ?: null,
        ]);
        $orderId = (int) $db->lastInsertId();
        $recordProcedureEvent($db, $orderId, $user, 'requested', null, 'requested');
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
        $status = strtolower(trim((string) ($input['clinical_status'] ?? '')));
        $previous = strtolower((string) $order['clinical_status']);
        $allowedTransitions = [
            'requested' => ['pending_review','approved','cancelled','postponed','entered_in_error'],
            'pending_review' => ['requested','approved','rejected','cancelled','entered_in_error'],
            'approved' => ['scheduled','cancelled','postponed','entered_in_error'],
            'scheduled' => ['in_progress','not_performed','cancelled','postponed','entered_in_error'],
            'in_progress' => ['completed','not_performed','cancelled','postponed','entered_in_error'],
            'postponed' => ['approved','scheduled','cancelled','entered_in_error'],
            'not_performed' => ['entered_in_error'],
            'completed' => [],
            'cancelled' => [],
            'rejected' => [],
            'entered_in_error' => [],
        ];
        if (!in_array($status, $allowedTransitions[$previous] ?? [], true)) {
            throw new InvalidArgumentException("Invalid procedure status transition from {$previous} to {$status}.");
        }
        if ($status === 'completed') throw new InvalidArgumentException('Use the procedure documentation workflow to complete a procedure.');
        if (in_array($status, ['cancelled','postponed','not_performed','entered_in_error'], true)
            && trim((string) ($input['reason'] ?? '')) === '') {
            throw new InvalidArgumentException('A reason is required for this procedure status.');
        }
        $db->beginTransaction();
        $db->prepare("
            UPDATE procedure_orders
            SET clinical_status=:status,
                cancellation_reason=:cancellation_reason,
                reschedule_reason=:reschedule_reason,
                not_performed_reason=:not_performed_reason,
                entered_in_error_reason=:entered_in_error_reason,
                cancelled_by=:cancelled_by,
                cancelled_at=:cancelled_at,
                postponed_at=:postponed_at,
                updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':status' => $status,
            ':cancellation_reason' => $status === 'cancelled' ? trim((string) $input['reason']) : null,
            ':reschedule_reason' => $status === 'postponed' ? trim((string) $input['reason']) : null,
            ':not_performed_reason' => $status === 'not_performed' ? trim((string) $input['reason']) : null,
            ':entered_in_error_reason' => $status === 'entered_in_error' ? trim((string) $input['reason']) : null,
            ':cancelled_by' => in_array($status,['cancelled','entered_in_error'],true) ? (int) $user['id'] : null,
            ':cancelled_at' => $status === 'cancelled' ? date('Y-m-d H:i:s') : null,
            ':postponed_at' => $status === 'postponed' ? date('Y-m-d H:i:s') : null,
            ':id' => $orderId,
        ]);
        $recordProcedureEvent($db, $orderId, $user, 'status_changed', $previous, $status, trim((string) ($input['reason'] ?? '')) ?: null);
        logAudit((int) $user['id'], (int) $order['patient_id'], 'procedure_status_updated', 'procedure_order', $orderId, null, ['clinical_status' => $status]);
        $db->commit();
        successResponse(['order_id' => $orderId, 'clinical_status' => $status], 'Clinical procedure status updated');
    }

    if ($action === 'approve' || $action === 'reject') {
        requirePermission('update_procedure_clinical_status');
        $previous = strtolower((string) $order['clinical_status']);
        if (!in_array($previous, ['requested','pending_review'], true)) {
            throw new InvalidArgumentException('This procedure request cannot be reviewed in its current status.');
        }
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($action === 'reject' && $reason === '') throw new InvalidArgumentException('Rejection reason is required.');
        $newStatus = $action === 'approve' ? 'approved' : 'rejected';
        $db->beginTransaction();
        $db->prepare("
            UPDATE procedure_orders
            SET clinical_status=:status, reviewed_by=:actor, reviewed_at=NOW(), updated_by=:actor, updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':status' => $newStatus,
            ':actor' => (int) $user['id'],
            ':id' => $orderId,
        ]);
        $recordProcedureEvent($db, $orderId, $user, $action, $previous, $newStatus, $reason ?: null);
        logAudit((int) $user['id'], (int) $order['patient_id'], 'procedure_'.$action, 'procedure_order', $orderId, null, ['reason' => $reason]);
        $db->commit();
        successResponse(['order_id' => $orderId, 'clinical_status' => $newStatus], 'Procedure request '.$action.'d');
    }

    if ($action === 'schedule' || $action === 'reschedule') {
        requirePermission('update_procedure_clinical_status');
        $plannedAt = trim((string) ($input['planned_at'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/', $plannedAt)) {
            throw new InvalidArgumentException('A valid planned date and time is required.');
        }
        $plannedAt = str_replace('T', ' ', $plannedAt);
        $performingProviderId = (int) ($input['performing_provider_id'] ?? $order['performing_provider_id'] ?? 0) ?: null;
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($action === 'reschedule' && $reason === '') throw new InvalidArgumentException('Rescheduling reason is required.');
        $previous = strtolower((string) $order['clinical_status']);
        if ($action === 'schedule' && !in_array($previous, ['approved','postponed'], true)) {
            throw new InvalidArgumentException('Only an approved or postponed procedure can be scheduled.');
        }
        if ($action === 'reschedule' && !in_array($previous, ['scheduled','approved','postponed'], true)) {
            throw new InvalidArgumentException('This procedure cannot be rescheduled in its current status.');
        }
        $db->beginTransaction();
        if ($performingProviderId) {
            $providerConflict = $db->prepare("
                SELECT id, planned_at
                FROM procedure_orders
                WHERE id<>:order_id
                  AND performing_provider_id=:provider_id
                  AND planned_at BETWEEN TIMESTAMP(DATE_SUB(STR_TO_DATE(:planned_at, '%Y-%m-%d %H:%i'), INTERVAL 30 MINUTE)
                                             ) AND TIMESTAMP(DATE_ADD(STR_TO_DATE(:planned_at, '%Y-%m-%d %H:%i'), INTERVAL 30 MINUTE))
                  AND clinical_status NOT IN ('cancelled','completed','not_performed','entered_in_error')
                LIMIT 1
            ");
            $providerConflict->execute([
                ':order_id' => $orderId,
                ':provider_id' => $performingProviderId,
                ':planned_at' => $plannedAt,
            ]);
            if ($providerConflict->fetch()) throw new InvalidArgumentException('The responsible clinician has a conflicting procedure at this time.');
        }
        $db->prepare("
            UPDATE procedure_orders
            SET clinical_status='scheduled', planned_at=:planned_at,
                performing_provider_id=:provider_id,
                department=:department, location=:location,
                supporting_staff=:supporting_staff,
                scheduled_by=:actor, scheduled_at=NOW(),
                reschedule_reason=:reason, updated_by=:actor, updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':planned_at' => $plannedAt,
            ':provider_id' => $performingProviderId,
            ':department' => trim((string) ($input['department'] ?? $order['department'] ?? '')) ?: null,
            ':location' => trim((string) ($input['location'] ?? $order['location'] ?? '')) ?: null,
            ':supporting_staff' => trim((string) ($input['supporting_staff'] ?? '')) ?: null,
            ':actor' => (int) $user['id'],
            ':reason' => $action === 'reschedule' ? $reason : null,
            ':id' => $orderId,
        ]);
        $recordProcedureEvent($db, $orderId, $user, $action, $previous, 'scheduled', $reason ?: null, [
            'planned_at' => $plannedAt,
            'performing_provider_id' => $performingProviderId,
        ]);
        logAudit((int) $user['id'], (int) $order['patient_id'], 'procedure_'.$action, 'procedure_order', $orderId, null, ['planned_at' => $plannedAt]);
        $db->commit();
        successResponse(['order_id' => $orderId, 'clinical_status' => 'scheduled', 'planned_at' => $plannedAt], 'Procedure '.$action.'d');
    }

    if ($action === 'record_documentation') {
        requirePermission('update_procedure_clinical_status');
        $previous = strtolower((string) $order['clinical_status']);
        if (!in_array($previous, ['scheduled','in_progress','completed'], true)) {
            throw new InvalidArgumentException('Procedure documentation can only be recorded for scheduled or in-progress procedures.');
        }
        $performedAt = trim((string) ($input['performed_at'] ?? date('Y-m-d H:i:s')));
        $state = strtolower(trim((string) ($input['documentation_state'] ?? 'draft')));
        if (!in_array($state, ['draft','finalized','released'], true)) throw new InvalidArgumentException('Invalid documentation state.');
        $patientVisible = filter_var($input['patient_visible'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($patientVisible && $state !== 'released') throw new InvalidArgumentException('Patient-visible documentation must be released.');
        $documentationId = (int) ($input['documentation_id'] ?? 0);
        $amendmentReason = trim((string) ($input['amendment_reason'] ?? ''));
        if ($documentationId) {
            $existingDocStmt = $db->prepare('SELECT * FROM procedure_documentation WHERE id=:id');
            $existingDocStmt->execute([':id' => $documentationId]);
            $existingDoc = $existingDocStmt->fetch();
            if (!$existingDoc || (int) $existingDoc['procedure_order_id'] !== $orderId) {
                throw new InvalidArgumentException('Documentation record not found for this procedure.');
            }
            if ($amendmentReason === '') throw new InvalidArgumentException('Amendment reason is required.');
        }
        $consentStatus = strtolower(trim((string) ($input['consent_status'] ?? 'not_recorded')));
        if (!in_array($consentStatus, ['not_recorded','obtained','declined','waived','not_required'], true)) {
            throw new InvalidArgumentException('Invalid consent status.');
        }
        $db->beginTransaction();
        $insert = $db->prepare("
            INSERT INTO procedure_documentation
                (procedure_order_id, clinical_note_id, performed_at, performing_clinician_id,
                 supporting_staff, pre_procedure_assessment_ref, consent_status, consent_document_ref,
                 findings, technique, outcome, complications, post_procedure_condition,
                 follow_up_instructions, documentation_state, patient_visible,
                 original_documentation_id, amendment_reason, created_by, finalized_by, finalized_at)
            VALUES
                (:order_id, :clinical_note_id, :performed_at, :performing_id,
                 :supporting_staff, :assessment_ref, :consent_status, :consent_ref,
                 :findings, :technique, :outcome, :complications, :post_condition,
                 :follow_up, :state, :patient_visible,
                 :original_id, :amendment_reason, :created_by, :finalized_by, :finalized_at)
        ");
        $finalized = in_array($state, ['finalized','released'], true);
        $insert->execute([
            ':order_id' => $orderId,
            ':clinical_note_id' => (int) ($input['clinical_note_id'] ?? 0) ?: null,
            ':performed_at' => $performedAt,
            ':performing_id' => (int) ($input['performing_clinician_id'] ?? $user['id']),
            ':supporting_staff' => trim((string) ($input['supporting_staff'] ?? '')) ?: null,
            ':assessment_ref' => trim((string) ($input['pre_procedure_assessment_ref'] ?? '')) ?: null,
            ':consent_status' => $consentStatus,
            ':consent_ref' => trim((string) ($input['consent_document_ref'] ?? '')) ?: null,
            ':findings' => trim((string) ($input['findings'] ?? '')) ?: null,
            ':technique' => trim((string) ($input['technique'] ?? '')) ?: null,
            ':outcome' => trim((string) ($input['outcome'] ?? '')) ?: null,
            ':complications' => trim((string) ($input['complications'] ?? '')) ?: null,
            ':post_condition' => trim((string) ($input['post_procedure_condition'] ?? '')) ?: null,
            ':follow_up' => trim((string) ($input['follow_up_instructions'] ?? '')) ?: null,
            ':state' => $state,
            ':patient_visible' => $patientVisible ? 1 : 0,
            ':original_id' => $documentationId ?: null,
            ':amendment_reason' => $documentationId ? $amendmentReason : null,
            ':created_by' => (int) $user['id'],
            ':finalized_by' => $finalized ? (int) $user['id'] : null,
            ':finalized_at' => $finalized ? date('Y-m-d H:i:s') : null,
        ]);
        $newDocumentationId = (int) $db->lastInsertId();
        $db->prepare("
            UPDATE procedure_orders
            SET consent_status=:consent_status,
                consent_document_ref=:consent_ref,
                consent_recorded_by=:actor,
                consent_recorded_at=NOW(),
                pre_procedure_assessment_ref=:assessment_ref,
                supporting_staff=:supporting_staff,
                performed_clinician_id=:performing_id,
                clinical_note_id=:clinical_note_id,
                follow_up_instructions=:follow_up,
                patient_visible=:patient_visible,
                updated_by=:actor, updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':consent_status' => $consentStatus,
            ':consent_ref' => trim((string) ($input['consent_document_ref'] ?? '')) ?: null,
            ':assessment_ref' => trim((string) ($input['pre_procedure_assessment_ref'] ?? '')) ?: null,
            ':supporting_staff' => trim((string) ($input['supporting_staff'] ?? '')) ?: null,
            ':performing_id' => (int) ($input['performing_clinician_id'] ?? $user['id']),
            ':clinical_note_id' => (int) ($input['clinical_note_id'] ?? 0) ?: null,
            ':follow_up' => trim((string) ($input['follow_up_instructions'] ?? '')) ?: null,
            ':patient_visible' => $patientVisible ? 1 : 0,
            ':actor' => (int) $user['id'],
            ':id' => $orderId,
        ]);
        $recordProcedureEvent($db, $orderId, $user, $documentationId ? 'documentation_amended' : 'documentation_recorded', $previous, $previous, $documentationId ? $amendmentReason : null, ['documentation_id' => $newDocumentationId, 'state' => $state]);
        logAudit((int) $user['id'], (int) $order['patient_id'], $documentationId ? 'procedure_documentation_amended' : 'procedure_documentation_recorded', 'procedure_order', $orderId, null, ['documentation_id' => $newDocumentationId, 'state' => $state]);
        $db->commit();
        successResponse(['documentation_id' => $newDocumentationId, 'documentation_state' => $state], 'Procedure documentation recorded');
    }

    if ($action === 'complete') {
        requirePermission('update_procedure_clinical_status');
        $previous = strtolower((string) $order['clinical_status']);
        if (!in_array($previous, ['scheduled','in_progress'], true)) {
            throw new InvalidArgumentException('Only scheduled or in-progress procedures can be completed.');
        }
        $docStmt = $db->prepare("
            SELECT * FROM procedure_documentation
            WHERE procedure_order_id=:id AND documentation_state IN ('finalized','released')
            ORDER BY created_at DESC, id DESC LIMIT 1
        ");
        $docStmt->execute([':id' => $orderId]);
        $documentation = $docStmt->fetch();
        if (!$documentation) throw new InvalidArgumentException('Finalized procedure documentation is required before completion.');
        if ((int) $order['consent_required'] === 1 && (string) $order['consent_status'] !== 'obtained' && (string) $order['consent_status'] !== 'waived') {
            throw new InvalidArgumentException('Valid consent or authorized waiver is required before completion.');
        }
        $performedAt = trim((string) ($input['performed_at'] ?? $documentation['performed_at'] ?? date('Y-m-d H:i:s')));
        $db->beginTransaction();
        $db->prepare("
            UPDATE procedure_orders
            SET clinical_status='completed', performed_at=:performed_at,
                finalized_by=:actor, finalized_at=NOW(), updated_by=:actor, updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':performed_at' => $performedAt,
            ':actor' => (int) $user['id'],
            ':id' => $orderId,
        ]);
        $recordProcedureEvent($db, $orderId, $user, 'completed', $previous, 'completed', null, ['documentation_id' => (int) $documentation['id']]);
        logAudit((int) $user['id'], (int) $order['patient_id'], 'procedure_completed', 'procedure_order', $orderId, null, ['documentation_id' => (int) $documentation['id']]);
        $db->commit();
        successResponse(['order_id' => $orderId, 'clinical_status' => 'completed'], 'Procedure completed');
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
        $discount = round((float) ($input['discount'] ?? 0), 2);
        if ($discount < 0) throw new InvalidArgumentException('Discount cannot be negative.');
        if ($discount > 0) requirePermission('apply_procedure_advance');
        $discount = min($discount, $fee);
        $tax = round((float) ($input['tax'] ?? 0), 2);
        if ($tax < 0) throw new InvalidArgumentException('Tax cannot be negative.');
        $total = round(max(0, $fee - $discount + $tax), 2);
        $year = date('Y');
        $count = (int) $db->query("SELECT COUNT(*) FROM invoices WHERE YEAR(invoice_date)={$year}")->fetchColumn();
        $invoiceNumber = 'INV-' . $year . '-' . str_pad((string) ($count + 1), 6, '0', STR_PAD_LEFT);
        $invoiceStmt = $db->prepare("
            INSERT INTO invoices
                (patient_id, invoice_number, invoice_date, due_date, subtotal, discount, tax, total,
                 paid_amount, due_amount, currency, status, notes, created_by, source_module, source_record_id)
            VALUES
                (:patient_id, :invoice_number, :invoice_date, :invoice_date, :subtotal, :discount, :tax, :total,
                 0, :total, 'BDT', 'issued', 'Procedure charge', :created_by, 'procedure', :order_id)
        ");
        $invoiceStmt->execute([
            ':patient_id' => (int) $order['patient_id'],
            ':invoice_number' => $invoiceNumber,
            ':invoice_date' => date('Y-m-d'),
            ':subtotal' => $fee,
            ':discount' => $discount,
            ':tax' => $tax,
            ':total' => $total,
            ':created_by' => (int) $user['id'],
            ':order_id' => $orderId,
        ]);
        $invoiceId = (int) $db->lastInsertId();
        $itemStmt = $db->prepare("
            INSERT INTO invoice_items
                (invoice_id, item_type, description, quantity, unit_price, item_total, discount,
                 source_module, source_record_id, service_date)
            VALUES
                (:invoice_id, 'service', :description, 1, :fee, :item_total, :discount,
                 'procedure', :order_id, :service_date)
        ");
        $itemStmt->execute([
            ':invoice_id' => $invoiceId,
            ':description' => $order['procedure_name_snapshot'],
            ':fee' => $fee,
            ':item_total' => round(max(0, $fee - $discount), 2),
            ':discount' => $discount,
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
        $previous = strtolower((string) $order['clinical_status']);
        if (in_array($previous,['completed','cancelled','entered_in_error'],true)) {
            throw new InvalidArgumentException('This procedure cannot be cancelled in its current status.');
        }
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
        $recordProcedureEvent($db, $orderId, $user, 'cancelled', $previous, 'cancelled', $reason);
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
