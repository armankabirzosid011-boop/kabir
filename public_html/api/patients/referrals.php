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
        $referralId = (int) getParam('id', 0);
        $patientId = (int) getParam('patient_id', 0);

        if ($referralId) {
            $stmt = $db->prepare('
                SELECT pr.*, ru.full_name AS receiving_clinician_name,
                       fu.full_name AS referring_clinician_name
                FROM patient_referrals pr
                LEFT JOIN users ru ON ru.id=pr.receiving_user_id
                LEFT JOIN users fu ON fu.id=pr.referring_user_id
                WHERE pr.id=:id
            ');
            $stmt->execute([':id' => $referralId]);
            $referral = $stmt->fetch();
            if (!$referral) errorResponse('Referral not found.', 404);
            requirePatientReadScope($user, (int) $referral['patient_id'], 'view_patients');

            $isPatient = ($user['session_type'] ?? '') === 'patient';
            if ($isPatient
                && ((int) ($referral['patient_visible'] ?? 0) !== 1
                    || in_array((string) $referral['status'], ['draft'], true))) {
                errorResponse('This referral is not released to the patient.', 403);
            }

            $eventStmt = $db->prepare('
                SELECT e.*, u.full_name AS actor_name
                FROM patient_referral_events e
                LEFT JOIN users u ON u.id=e.actor_user_id
                WHERE e.referral_id=:id
                ORDER BY e.created_at DESC, e.id DESC
            ');
            $eventStmt->execute([':id' => $referralId]);
            $events = $isPatient ? [] : $eventStmt->fetchAll();

            $docStmt = $db->prepare('
                SELECT id, document_type, original_filename, mime_type, file_size,
                       visibility, created_at
                FROM patient_referral_documents
                WHERE referral_id=:id
            ');
            $docStmt->execute([':id' => $referralId]);
            $documents = $docStmt->fetchAll();
            if ($isPatient) {
                $documents = array_values(array_filter($documents, fn($row) =>
                    (string) $row['visibility'] === 'patient'
                ));
            }

            logAudit((int) ($user['id'] ?? 0), (int) $referral['patient_id'], 'referral_viewed', 'referral', $referralId);
            successResponse([
                'referral' => $referral,
                'events' => $events,
                'documents' => $documents,
            ], 'Referral detail loaded');
        }

        if (!$patientId) errorResponse('Patient ID is required.', 422);
        requirePatientReadScope($user, $patientId, 'view_patients');
        $stmt = $db->prepare('
            SELECT pr.*, ru.full_name AS receiving_clinician_name,
                   fu.full_name AS referring_clinician_name
            FROM patient_referrals pr
            LEFT JOIN users ru ON ru.id=pr.receiving_user_id
            LEFT JOIN users fu ON fu.id=pr.referring_user_id
            WHERE pr.patient_id=:patient_id
            ORDER BY pr.referral_date DESC, pr.id DESC
        ');
        $stmt->execute([':patient_id' => $patientId]);
        $rows = $stmt->fetchAll();
        if (($user['session_type'] ?? '') === 'patient') {
            $rows = array_values(array_filter($rows, fn($row) =>
                (int) ($row['patient_visible'] ?? 0) === 1
                && (string) $row['status'] !== 'draft'
            ));
            foreach ($rows as &$row) {
                unset($row['internal_note'], $row['response_summary'], $row['amendment_reason']);
            }
            unset($row);
        }
        successResponse(['items' => $rows], 'Referrals loaded');
    }

    requireMethod('POST');
    $input = getJsonInput();
    $action = strtolower(trim((string) ($input['action'] ?? 'create')));
    $allowedCreateActions = ['create', 'draft', 'submit'];

    if (in_array($action, $allowedCreateActions, true)) {
        requirePermission('create_referral');
        $patientId = (int) ($input['patient_id'] ?? 0);
        $reason = trim((string) ($input['referral_reason'] ?? ''));
        $referralType = strtolower(trim((string) ($input['referral_type'] ?? 'external')));
        if (!$patientId || $reason === '') errorResponse('Patient and referral reason are required.', 422);
        if (!in_array($referralType, ['internal', 'external'], true)) {
            errorResponse('Referral type must be internal or external.', 422);
        }
        requirePatientScope($user, $patientId);

        $admissionId = (int) ($input['admission_id'] ?? 0) ?: null;
        if ($admissionId) {
            $admission = $db->prepare('SELECT patient_id FROM admissions WHERE id=:id');
            $admission->execute([':id' => $admissionId]);
            $admissionRow = $admission->fetch();
            if (!$admissionRow || (int) $admissionRow['patient_id'] !== $patientId) {
                errorResponse('Admission does not belong to the selected patient.', 422);
            }
        }
        $encounterId = (int) ($input['encounter_id'] ?? 0) ?: null;
        if ($encounterId) {
            $encounterTable = $db->query("
                SELECT COUNT(*) FROM information_schema.TABLES
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounters'
            ")->fetchColumn();
            if ((int) $encounterTable > 0) {
                $encounter = $db->prepare('SELECT patient_id FROM encounters WHERE id=:id');
                $encounter->execute([':id' => $encounterId]);
                $encounterRow = $encounter->fetch();
                if (!$encounterRow || (int) $encounterRow['patient_id'] !== $patientId) {
                    errorResponse('Encounter does not belong to the selected patient.', 422);
                }
            }
        }

        $priority = strtolower(trim((string) ($input['priority'] ?? 'routine')));
        if (!in_array($priority, ['routine', 'urgent', 'emergency'], true)) {
            errorResponse('Invalid referral priority.', 422);
        }
        $status = $action === 'draft' ? 'draft'
            : ($action === 'submit' ? 'submitted' : 'draft');
        $idempotencyKey = trim((string) ($input['idempotency_key'] ?? ''));

        $db->beginTransaction();
        if ($idempotencyKey !== '') {
            $dup = $db->prepare('SELECT id FROM patient_referrals WHERE idempotency_key=:key LIMIT 1');
            $dup->execute([':key' => $idempotencyKey]);
            if ($existing = $dup->fetch()) {
                $db->commit();
                successResponse(['id' => (int) $existing['id'], 'duplicate_reused' => true], 'Existing referral reused');
            }
        }

        $insert = $db->prepare("
            INSERT INTO patient_referrals
                (patient_id, referring_user_id, referring_department,
                 referral_type, referral_reason, clinical_summary, diagnosis_context,
                 referral_destination_department, receiving_user_id, receiving_facility,
                 receiving_clinician_name, facility_contact, encounter_id, admission_id,
                 priority, referral_date, requested_appointment_date, status,
                 patient_visible, internal_note, external_delivery_status,
                 follow_up_instructions, idempotency_key)
            VALUES
                (:patient_id, :referring_user_id, :referring_department,
                 :referral_type, :reason, :clinical_summary, :diagnosis_context,
                 :destination_department, :receiving_user_id, :receiving_facility,
                 :receiving_clinician_name, :facility_contact, :encounter_id, :admission_id,
                 :priority, :referral_date, :requested_date, :status,
                 :patient_visible, :internal_note, :delivery_status,
                 :follow_up, :idempotency_key)
        ");
        $insert->execute([
            ':patient_id' => $patientId,
            ':referring_user_id' => (int) $user['id'],
            ':referring_department' => trim((string) ($input['referring_department'] ?? '')) ?: null,
            ':referral_type' => $referralType,
            ':reason' => $reason,
            ':clinical_summary' => trim((string) ($input['clinical_summary'] ?? '')) ?: null,
            ':diagnosis_context' => trim((string) ($input['diagnosis_context'] ?? '')) ?: null,
            ':destination_department' => trim((string) ($input['destination_department'] ?? $input['department'] ?? '')) ?: null,
            ':receiving_user_id' => (int) ($input['receiving_user_id'] ?? 0) ?: null,
            ':receiving_facility' => trim((string) ($input['receiving_facility'] ?? $input['hospital'] ?? '')) ?: null,
            ':receiving_clinician_name' => trim((string) ($input['receiving_clinician_name'] ?? '')) ?: null,
            ':facility_contact' => trim((string) ($input['facility_contact'] ?? '')) ?: null,
            ':encounter_id' => $encounterId,
            ':admission_id' => $admissionId,
            ':priority' => $priority,
            ':referral_date' => trim((string) ($input['referral_date'] ?? date('Y-m-d H:i:s'))),
            ':requested_date' => trim((string) ($input['requested_appointment_date'] ?? '')) ?: null,
            ':status' => $status,
            ':patient_visible' => filter_var($input['patient_visible'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            ':internal_note' => trim((string) ($input['internal_note'] ?? '')) ?: null,
            ':delivery_status' => $referralType === 'external' ? 'prepared' : 'not_applicable',
            ':follow_up' => trim((string) ($input['follow_up_instructions'] ?? '')) ?: null,
            ':idempotency_key' => $idempotencyKey ?: null,
        ]);
        $referralId = (int) $db->lastInsertId();
        $db->prepare("
            INSERT INTO patient_referral_events
                (referral_id, actor_user_id, action, previous_status, new_status, reason)
            VALUES (:referral_id, :actor, :action, NULL, :status, :reason)
        ")->execute([
            ':referral_id' => $referralId,
            ':actor' => (int) $user['id'],
            ':action' => $action,
            ':status' => $status,
            ':reason' => trim((string) ($input['reason_note'] ?? '')) ?: null,
        ]);

        if ($status === 'submitted' && $referralType === 'internal' && !empty($input['receiving_user_id'])) {
            try {
                $db->prepare("
                    INSERT INTO notifications
                        (user_id, patient_id, type, title, message, link_url, created_by)
                    VALUES (:user_id, :patient_id, 'referral', :title, :message, :link_url, :created_by)
                ")->execute([
                    ':user_id' => (int) $input['receiving_user_id'],
                    ':patient_id' => $patientId,
                    ':title' => 'New internal referral',
                    ':message' => 'A referral requires review.',
                    ':link_url' => '/PatientProfile?id=' . $patientId,
                    ':created_by' => (int) $user['id'],
                ]);
            } catch (Throwable $notificationError) {
                error_log('Referral notification not created: ' . $notificationError->getMessage());
            }
        }

        logAudit((int) $user['id'], $patientId, 'patient_referral_created', 'referral', $referralId, null, [
            'status' => $status,
            'referral_type' => $referralType,
        ]);
        $db->commit();
        successResponse(['id' => $referralId, 'status' => $status], 'Referral saved');
    }

    $referralId = (int) ($input['referral_id'] ?? $input['id'] ?? 0);
    if (!$referralId) errorResponse('Referral ID is required.', 422);
    $stmt = $db->prepare('SELECT * FROM patient_referrals WHERE id=:id');
    $stmt->execute([':id' => $referralId]);
    $referral = $stmt->fetch();
    if (!$referral) errorResponse('Referral not found.', 404);
    requirePatientScope($user, (int) $referral['patient_id']);

    if ($action === 'amend') {
        requirePermission('create_referral');
        $reason = trim((string) ($input['reason'] ?? $input['amendment_reason'] ?? ''));
        if ($reason === '') errorResponse('Amendment reason is required.', 422);
        $db->beginTransaction();
        $db->prepare("
            UPDATE patient_referrals
            SET referral_reason=:reason_text,
                clinical_summary=:clinical_summary,
                diagnosis_context=:diagnosis_context,
                follow_up_instructions=:follow_up,
                amendment_reason=:amendment_reason,
                amended_by=:actor,
                amended_at=NOW(),
                updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':reason_text' => trim((string) ($input['referral_reason'] ?? $referral['referral_reason'])) ?: $referral['referral_reason'],
            ':clinical_summary' => trim((string) ($input['clinical_summary'] ?? $referral['clinical_summary'])) ?: null,
            ':diagnosis_context' => trim((string) ($input['diagnosis_context'] ?? $referral['diagnosis_context'])) ?: null,
            ':follow_up' => trim((string) ($input['follow_up_instructions'] ?? $referral['follow_up_instructions'])) ?: null,
            ':amendment_reason' => $reason,
            ':actor' => (int) $user['id'],
            ':id' => $referralId,
        ]);
        $db->prepare("
            INSERT INTO patient_referral_events
                (referral_id, actor_user_id, action, previous_status, new_status, reason)
            VALUES (:referral_id, :actor, 'amended', :status, :status, :reason)
        ")->execute([
            ':referral_id' => $referralId,
            ':actor' => (int) $user['id'],
            ':status' => (string) $referral['status'],
            ':reason' => $reason,
        ]);
        logAudit((int) $user['id'], (int) $referral['patient_id'], 'patient_referral_amended', 'referral', $referralId, null, ['reason' => $reason]);
        $db->commit();
        successResponse(['id' => $referralId], 'Referral amended');
    }

    if ($action === 'response') {
        requirePermission('create_referral');
        $summary = trim((string) ($input['response_summary'] ?? $input['outcome'] ?? ''));
        $followUp = trim((string) ($input['follow_up_instructions'] ?? ''));
        $db->beginTransaction();
        $db->prepare("
            UPDATE patient_referrals
            SET response_summary=:summary,
                follow_up_instructions=:follow_up,
                responded_by=:actor,
                responded_at=NOW(),
                updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':summary' => $summary ?: null,
            ':follow_up' => $followUp ?: null,
            ':actor' => (int) $user['id'],
            ':id' => $referralId,
        ]);
        $db->prepare("
            INSERT INTO patient_referral_events
                (referral_id, actor_user_id, action, previous_status, new_status, reason)
            VALUES (:referral_id, :actor, 'response_recorded', :status, :status, :reason)
        ")->execute([
            ':referral_id' => $referralId,
            ':actor' => (int) $user['id'],
            ':status' => (string) $referral['status'],
            ':reason' => $summary ?: null,
        ]);
        logAudit((int) $user['id'], (int) $referral['patient_id'], 'patient_referral_response_recorded', 'referral', $referralId);
        $db->commit();
        successResponse(['id' => $referralId], 'Referral response recorded');
    }

    if ($action === 'create_appointment') {
        requirePermission('manage_appointments');
        $patientId = (int) $referral['patient_id'];
        $appointmentDate = trim((string) ($input['appointment_date'] ?? ''));
        $appointmentTime = trim((string) ($input['appointment_time'] ?? ''));
        $doctorId = (int) ($input['doctor_id'] ?? $referral['receiving_user_id'] ?? 0) ?: null;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $appointmentDate)) {
            errorResponse('A valid appointment date is required.', 422);
        }
        if ($appointmentTime !== '' && !preg_match('/^\d{2}:\d{2}/', $appointmentTime)) {
            errorResponse('Invalid appointment time.', 422);
        }
        $db->beginTransaction();
        $existingLink = $db->prepare('
            SELECT pa.appointment_id
            FROM patient_referral_appointments pa
            JOIN appointments a ON a.id=pa.appointment_id
            WHERE pa.referral_id=:referral_id
              AND a.status NOT IN (\'cancelled\',\'no_show\')
            LIMIT 1
        ');
        $existingLink->execute([':referral_id' => $referralId]);
        if ($existingLink->fetch()) {
            $db->commit();
            successResponse(['duplicate_reused' => true], 'A referral appointment already exists');
        }
        if ($doctorId && $appointmentTime !== '') {
            $conflict = $db->prepare("
                SELECT id FROM appointments
                WHERE appointment_date=:date AND doctor_id=:doctor_id
                  AND appointment_time=:time
                  AND status NOT IN ('cancelled','no_show','completed')
                LIMIT 1
            ");
            $conflict->execute([
                ':date' => $appointmentDate,
                ':doctor_id' => $doctorId,
                ':time' => $appointmentTime,
            ]);
            if ($conflict->fetch()) throw new InvalidArgumentException('The receiving clinician already has an appointment at this time.');
        }
        $month = date('Ym', strtotime($appointmentDate));
        $sequence = $db->prepare("
            INSERT INTO appointment_number_sequences (sequence_month, last_number)
            VALUES (:month, 1)
            ON DUPLICATE KEY UPDATE last_number=last_number+1
        ");
        $sequence->execute([':month' => $month]);
        $sequenceRead = $db->prepare('SELECT last_number FROM appointment_number_sequences WHERE sequence_month=:month');
        $sequenceRead->execute([':month' => $month]);
        $requestNumber = sprintf('APT-%s-%06d', $month, (int) $sequenceRead->fetchColumn());
        $serialStmt = $db->prepare("
            SELECT COALESCE(MAX(serial_number),0)+1
            FROM appointments
            WHERE appointment_date=:date AND doctor_id=:doctor_id
        ");
        $serialStmt->execute([
            ':date' => $appointmentDate,
            ':doctor_id' => $doctorId,
        ]);
        $serialNumber = (int) $serialStmt->fetchColumn();
        $appointmentInsert = $db->prepare("
            INSERT INTO appointments
                (patient_id, patient_name, patient_phone, doctor_id, appointment_date, appointment_time,
                 serial_number, request_number, booking_source, type, status, chief_complaint, notes,
                 is_public_request, created_by)
            VALUES
                (:patient_id, :patient_name, :patient_phone, :doctor_id, :appointment_date, :appointment_time,
                 :serial_number, :request_number, 'referral', 'consultation', 'scheduled',
                 :chief_complaint, :notes, 0, :created_by)
        ");
        $patientStmt = $db->prepare('SELECT full_name, phone FROM patients WHERE id=:id');
        $patientStmt->execute([':id' => $patientId]);
        $patient = $patientStmt->fetch();
        $appointmentInsert->execute([
            ':patient_id' => $patientId,
            ':patient_name' => $patient ? (string) $patient['full_name'] : null,
            ':patient_phone' => $patient ? (string) $patient['phone'] : null,
            ':doctor_id' => $doctorId,
            ':appointment_date' => $appointmentDate,
            ':appointment_time' => $appointmentTime ?: null,
            ':serial_number' => $serialNumber,
            ':request_number' => $requestNumber,
            ':chief_complaint' => trim((string) $referral['referral_reason']) ?: null,
            ':notes' => 'Central referral ID ' . $referralId,
            ':created_by' => (int) $user['id'],
        ]);
        $appointmentId = (int) $db->lastInsertId();
        $db->prepare("
            INSERT INTO patient_referral_appointments
                (referral_id, appointment_id, created_by)
            VALUES (:referral_id, :appointment_id, :created_by)
        ")->execute([
            ':referral_id' => $referralId,
            ':appointment_id' => $appointmentId,
            ':created_by' => (int) $user['id'],
        ]);
        $db->prepare("
            INSERT INTO patient_referral_events
                (referral_id, actor_user_id, action, previous_status, new_status, reason)
            VALUES (:referral_id, :actor, 'appointment_created', :status, :status, :reason)
        ")->execute([
            ':referral_id' => $referralId,
            ':actor' => (int) $user['id'],
            ':status' => (string) $referral['status'],
            ':reason' => 'Appointment ' . $requestNumber,
        ]);
        logAudit((int) $user['id'], $patientId, 'referral_appointment_created', 'referral', $referralId, null, [
            'appointment_id' => $appointmentId,
            'request_number' => $requestNumber,
        ]);
        $db->commit();
        successResponse([
            'appointment_id' => $appointmentId,
            'request_number' => $requestNumber,
        ], 'Referral appointment created');
    }

    $statusActions = [
        'submit' => 'submitted',
        'accept' => 'accepted',
        'reject' => 'rejected',
        'request_information' => 'returned_for_information',
        'cancel' => 'cancelled',
        'complete' => 'completed',
        'expire' => 'expired',
        'external_sent' => null,
        'external_response' => null,
    ];
    if (!isset($statusActions[$action])) errorResponse('Unsupported referral action.', 422);

    requirePermission('create_referral');
    $previous = strtolower((string) $referral['status']);
    if (in_array($action, ['accept','reject','request_information','response','create_appointment'], true)
        && !empty($referral['receiving_user_id'])
        && (int) $referral['receiving_user_id'] !== (int) $user['id']
        && !hasPermission($user, 'view_all_patients')) {
        errorResponse('Access denied. This referral is assigned to another clinician.', 403);
    }
    $newStatus = $statusActions[$action];
    $reason = trim((string) ($input['reason'] ?? $input['note'] ?? ''));
    $allowed = [
        'draft' => ['submitted','cancelled'],
        'submitted' => ['accepted','rejected','returned_for_information','cancelled','pending_response'],
        'pending_response' => ['submitted','accepted','rejected','returned_for_information','cancelled','expired'],
        'returned_for_information' => ['submitted','accepted','rejected','cancelled','expired'],
        'accepted' => ['in_progress','completed','cancelled','returned_for_information','expired'],
        'in_progress' => ['completed','cancelled','returned_for_information','expired'],
        'rejected' => [],
        'cancelled' => [],
        'completed' => [],
        'expired' => [],
    ];

    if ($action === 'external_sent' || $action === 'external_response') {
        if ((string) $referral['referral_type'] !== 'external') {
            errorResponse('This action is only valid for external referrals.', 422);
        }
        $deliveryStatus = $action === 'external_sent' ? 'sent' : 'response_received';
        $db->beginTransaction();
        $db->prepare("
            UPDATE patient_referrals
            SET external_delivery_status=:delivery_status,
                external_response=:external_response,
                updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':delivery_status' => $deliveryStatus,
            ':external_response' => $action === 'external_response'
                ? ($reason ?: (string) $referral['external_response'])
                : (string) $referral['external_response'],
            ':id' => $referralId,
        ]);
        $db->prepare("
            INSERT INTO patient_referral_events
                (referral_id, actor_user_id, action, previous_status, new_status, reason)
            VALUES (:referral_id, :actor, :action, :status, :status, :reason)
        ")->execute([
            ':referral_id' => $referralId,
            ':actor' => (int) $user['id'],
            ':action' => $action,
            ':status' => $previous,
            ':reason' => $reason ?: null,
        ]);
        logAudit((int) $user['id'], (int) $referral['patient_id'], 'patient_referral_'.$action, 'referral', $referralId, null, ['reason' => $reason]);
        $db->commit();
        successResponse(['id' => $referralId, 'external_delivery_status' => $deliveryStatus], 'External referral updated');
    }

    if ($action === 'submit') $newStatus = 'submitted';
    elseif ($action === 'accept') $newStatus = 'accepted';
    elseif ($action === 'reject') $newStatus = 'rejected';
    elseif ($action === 'request_information') $newStatus = 'returned_for_information';
    elseif ($action === 'cancel') $newStatus = 'cancelled';
    elseif ($action === 'complete') $newStatus = 'completed';
    elseif ($action === 'expire') $newStatus = 'expired';
    if (!in_array($newStatus, $allowed[$previous] ?? [], true)) {
        errorResponse("Invalid referral status transition from {$previous} to {$newStatus}.", 422);
    }
    if (in_array($action, ['reject','cancel','expire','request_information'], true) && $reason === '') {
        errorResponse('A reason is required for this referral action.', 422);
    }

    $db->beginTransaction();
    $db->prepare("
        UPDATE patient_referrals
        SET status=:status,
            status_reason=:reason,
            acknowledged_by=:actor,
            acknowledged_at=CASE WHEN :status2 IN ('accepted','rejected','returned_for_information') THEN NOW() ELSE acknowledged_at END,
            updated_at=NOW()
        WHERE id=:id
    ")->execute([
        ':status' => $newStatus,
        ':reason' => $reason ?: null,
        ':actor' => (int) $user['id'],
        ':status2' => $newStatus,
        ':id' => $referralId,
    ]);
    $db->prepare("
        INSERT INTO patient_referral_events
            (referral_id, actor_user_id, action, previous_status, new_status, reason)
        VALUES (:referral_id, :actor, :action, :previous, :new_status, :reason)
    ")->execute([
        ':referral_id' => $referralId,
        ':actor' => (int) $user['id'],
        ':action' => $action,
        ':previous' => $previous,
        ':new_status' => $newStatus,
        ':reason' => $reason ?: null,
    ]);
    logAudit((int) $user['id'], (int) $referral['patient_id'], 'patient_referral_'.$action, 'referral', $referralId, null, ['reason' => $reason]);
    $db->commit();
    successResponse(['id' => $referralId, 'status' => $newStatus], 'Referral status updated');
} catch (InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Patient referral error: ' . $e->getMessage());
    errorResponse('Unable to process referral.', 500);
}
