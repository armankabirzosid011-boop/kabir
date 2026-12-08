<?php
/**
 * Server-authoritative prescription workflow transitions.
 *
 * POST /api/prescriptions/action.php
 * Body: { id, action: submit|approve|reject|issue|amend|cancel|request_changes, reason?, feedback?, medications?, ... }
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../doctor_identity.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$id = (int) ($input['id'] ?? 0);
$action = strtolower(trim((string) ($input['action'] ?? '')));
if (!$id) errorResponse('Prescription ID is required', 400);
if ($action === '') errorResponse('Workflow action is required', 400);

try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM prescriptions WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $rx = $stmt->fetch();
    if (!$rx) errorResponse('Prescription not found', 404);

    requirePatientScope($user, (int) $rx['patient_id']);
    $status = (string) ($rx['status'] ?? 'issued');
    $ownerId = (int) ($rx['draft_owner_user_id'] ?? $rx['created_by'] ?? 0);
    $actorId = (int) $user['id'];
    $role = (string) ($user['role'] ?? '');

    $recordEvent = function (string $eventAction, ?string $reason = null, array $metadata = []) use ($db, $id, $actorId): void {
        $stmt = $db->prepare('
            INSERT INTO prescription_events
                (prescription_id, actor_user_id, action, reason, metadata)
            VALUES (:prescription_id, :actor_user_id, :action, :reason, :metadata)
        ');
        $stmt->execute([
            ':prescription_id' => $id,
            ':actor_user_id' => $actorId,
            ':action' => $eventAction,
            ':reason' => $reason,
            ':metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    };

    $db->beginTransaction();

    if ($action === 'submit') {
        if (!in_array($status, ['draft', 'changes_requested'], true)) {
            throw new InvalidArgumentException('Only a draft or returned draft can be submitted.');
        }
        if ($role !== 'intern_doctor' && !hasPermission($user, 'edit_prescription')) {
            throw new InvalidArgumentException('You may not submit this prescription.');
        }
        if ($role === 'intern_doctor' && $ownerId !== $actorId) {
            throw new InvalidArgumentException('Interns may only submit their own drafts.');
        }
        $db->prepare('UPDATE prescriptions SET status=:status, submitted_at=NOW(), updated_at=NOW() WHERE id=:id')
            ->execute([':status' => 'pending_approval', ':id' => $id]);
        $recordEvent('submitted', null, ['from_status' => $status]);
        logAudit($actorId, (int) $rx['patient_id'], 'submitted', 'prescription', $id);
    } elseif ($action === 'approve') {
        if ($status !== 'pending_approval') throw new InvalidArgumentException('Prescription is not awaiting approval.');
        if (!hasPermission($user, 'approve_prescription')) {
            throw new InvalidArgumentException('You do not have permission to approve prescriptions.');
        }
        if ($ownerId === $actorId) {
            throw new InvalidArgumentException('The creator cannot self-approve this prescription.');
        }
        $db->prepare('
            UPDATE prescriptions
            SET status=:status, approved_by=:approved_by, approved_at=NOW(), updated_at=NOW()
            WHERE id=:id
        ')->execute([
            ':status' => 'approved',
            ':approved_by' => $actorId,
            ':id' => $id,
        ]);
        $recordEvent('approved');
        logAudit($actorId, (int) $rx['patient_id'], 'approved', 'prescription', $id);
    } elseif ($action === 'reject') {
        if (!in_array($status, ['pending_approval', 'approved'], true)) {
            throw new InvalidArgumentException('Prescription cannot be rejected in its current status.');
        }
        if (!hasPermission($user, 'approve_prescription')) {
            throw new InvalidArgumentException('You do not have permission to reject prescriptions.');
        }
        $feedback = trim((string) ($input['feedback'] ?? $input['reason'] ?? ''));
        if ($feedback === '') throw new InvalidArgumentException('Rejection feedback is required.');
        $db->prepare('
            UPDATE prescriptions
            SET status=:status, rejected_by=:rejected_by, rejected_at=NOW(),
                rejection_feedback=:feedback, updated_at=NOW()
            WHERE id=:id
        ')->execute([
            ':status' => 'changes_requested',
            ':rejected_by' => $actorId,
            ':feedback' => $feedback,
            ':id' => $id,
        ]);
        $recordEvent('rejected', $feedback);
        logAudit($actorId, (int) $rx['patient_id'], 'rejected', 'prescription', $id, null, ['feedback' => $feedback]);
    } elseif ($action === 'request_changes') {
        if ($status !== 'pending_approval') {
            throw new InvalidArgumentException('Prescription is not awaiting approval.');
        }
        if (!hasPermission($user, 'approve_prescription')) {
            throw new InvalidArgumentException('You do not have permission to request prescription changes.');
        }
        $feedback = trim((string) ($input['feedback'] ?? $input['reason'] ?? ''));
        if ($feedback === '') throw new InvalidArgumentException('Change request feedback is required.');
        $db->prepare('
            UPDATE prescriptions
            SET status=:status, rejected_by=:rejected_by, rejected_at=NOW(),
                rejection_feedback=:feedback, updated_at=NOW()
            WHERE id=:id
        ')->execute([
            ':status' => 'changes_requested',
            ':rejected_by' => $actorId,
            ':feedback' => $feedback,
            ':id' => $id,
        ]);
        $recordEvent('changes_requested', $feedback);
        logAudit($actorId, (int) $rx['patient_id'], 'changes_requested', 'prescription', $id, null, ['feedback' => $feedback]);
    } elseif ($action === 'issue') {
        if (!in_array($status, ['draft', 'approved'], true)) {
            throw new InvalidArgumentException('Prescription must be a draft or approved before issue.');
        }
        if (!hasPermission($user, 'issue_prescription')) {
            throw new InvalidArgumentException('You do not have permission to issue prescriptions.');
        }
        if ($role === 'intern_doctor') {
            throw new InvalidArgumentException('Interns cannot issue prescriptions.');
        }
        $db->prepare('
            UPDATE prescriptions
            SET status=:status, signed_by=:signed_by, signed_at=NOW(), issued_at=NOW(), updated_at=NOW()
            WHERE id=:id
        ')->execute([
            ':status' => 'issued',
            ':signed_by' => $actorId,
            ':id' => $id,
        ]);
        $signingProfile = resolveDoctorProfileForUser($db, $actorId);
        if ($signingProfile
            && doctorIdentityTableColumnExists($db, 'prescriptions', 'signing_doctor_profile_id')) {
            $db->prepare(
                'UPDATE prescriptions SET signing_doctor_profile_id=:doctor_profile_id WHERE id=:id'
            )->execute([
                ':doctor_profile_id' => (int) $signingProfile['id'],
                ':id' => $id,
            ]);
        }
        $recordEvent('issued');
        logAudit($actorId, (int) $rx['patient_id'], 'issued', 'prescription', $id);
    } elseif ($action === 'cancel') {
        if (!hasPermission($user, 'cancel_prescription') && (int) ($rx['created_by'] ?? 0) !== $actorId) {
            throw new InvalidArgumentException('You do not have permission to cancel this prescription.');
        }
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($reason === '') throw new InvalidArgumentException('Cancellation reason is required.');
        if ($status === 'cancelled') throw new InvalidArgumentException('Prescription is already cancelled.');
        $db->prepare('
            UPDATE prescriptions
            SET status=:status, cancelled_by=:cancelled_by, cancelled_at=NOW(),
                cancellation_reason=:reason, updated_at=NOW()
            WHERE id=:id
        ')->execute([
            ':status' => 'cancelled',
            ':cancelled_by' => $actorId,
            ':reason' => $reason,
            ':id' => $id,
        ]);
        $recordEvent('cancelled', $reason);
        logAudit($actorId, (int) $rx['patient_id'], 'cancelled', 'prescription', $id, null, ['reason' => $reason]);
    } elseif ($action === 'amend') {
        if (!in_array($status, ['issued', 'approved'], true)) {
            throw new InvalidArgumentException('Only an issued or approved prescription may be amended.');
        }
        if (!hasPermission($user, 'amend_prescription')) {
            throw new InvalidArgumentException('You do not have permission to amend prescriptions.');
        }
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($reason === '') throw new InvalidArgumentException('Amendment reason is required.');

        $db->prepare('
            INSERT INTO prescriptions (
                patient_id, visit_id, appointment_id, admission_id, prescription_date,
                diagnosis, notes, advice, follow_up_date, clinical_notes,
                source_type, status, created_by, prescribed_by, signed_by, signed_at,
                valid_until, amended_from_id
            )
            SELECT patient_id, visit_id, appointment_id, admission_id, prescription_date,
                   diagnosis, notes, advice, follow_up_date, clinical_notes,
                   source_type, \'issued\', :created_by, :prescribed_by, :signed_by, NOW(),
                   valid_until, :amended_from_id
            FROM prescriptions WHERE id=:old_id
        ')->execute([
            ':created_by' => $actorId,
            ':prescribed_by' => $actorId,
            ':signed_by' => $actorId,
            ':amended_from_id' => $id,
            ':old_id' => $id,
        ]);
        $newId = (int) $db->lastInsertId();
        $amendingProfile = resolveDoctorProfileForUser($db, $actorId);
        if ($amendingProfile) {
            if (doctorIdentityTableColumnExists($db, 'prescriptions', 'prescribing_doctor_profile_id')) {
                $db->prepare(
                    'UPDATE prescriptions SET prescribing_doctor_profile_id=:doctor_profile_id WHERE id=:id'
                )->execute([':doctor_profile_id'=>(int)$amendingProfile['id'], ':id'=>$newId]);
            }
            if (doctorIdentityTableColumnExists($db, 'prescriptions', 'signing_doctor_profile_id')) {
                $db->prepare(
                    'UPDATE prescriptions SET signing_doctor_profile_id=:doctor_profile_id WHERE id=:id'
                )->execute([':doctor_profile_id'=>(int)$amendingProfile['id'], ':id'=>$newId]);
            }
        }

        $db->prepare('UPDATE prescriptions SET status=:superseded, superseded_by_id=:new_id, updated_at=NOW() WHERE id=:old_id')
            ->execute([':superseded' => 'superseded', ':new_id' => $newId, ':old_id' => $id]);

        $medStmt = $db->prepare('
            INSERT INTO prescription_medications (
                prescription_id, name, dose, frequency, duration, instructions,
                drug_form, route, is_prn, prn_condition, iv_im_dose_format,
                loading_dose, maintenance_dose, infusion_rate, infusion_unit, sort_order,
                generic_name, strength, dose_unit, quantity, refill_count,
                timing_instructions, drug_name, is_controlled, dispensed_as,
                substituted_brand, titration_json, prescription_type
            )
            SELECT :new_id, name, dose, frequency, duration, instructions,
                   drug_form, route, is_prn, prn_condition, iv_im_dose_format,
                   loading_dose, maintenance_dose, infusion_rate, infusion_unit, sort_order,
                   generic_name, strength, dose_unit, quantity, refill_count,
                   timing_instructions, drug_name, is_controlled, dispensed_as,
                   substituted_brand, titration_json, prescription_type
            FROM prescription_medications WHERE prescription_id=:old_id
        ');
        $medStmt->execute([':new_id' => $newId, ':old_id' => $id]);

        if (isset($input['medications']) && is_array($input['medications'])) {
            if (empty($input['medications'])) {
                throw new InvalidArgumentException('An amended prescription must contain at least one medication.');
            }
            $db->prepare('DELETE FROM prescription_medications WHERE prescription_id=:new_id')
                ->execute([':new_id'=>$newId]);
            $replacementStmt = $db->prepare('
                INSERT INTO prescription_medications (
                    prescription_id, name, dose, frequency, duration, instructions,
                    drug_form, route, is_prn, prn_condition, sort_order,
                    generic_name, strength, dose_unit, quantity, refill_count,
                    timing_instructions, drug_name, is_controlled, dispensed_as,
                    substituted_brand, prescription_type
                ) VALUES (
                    :prescription_id, :name, :dose, :frequency, :duration, :instructions,
                    :drug_form, :route, :is_prn, :prn_condition, :sort_order,
                    :generic_name, :strength, :dose_unit, :quantity, :refill_count,
                    :timing_instructions, :drug_name, :is_controlled, :dispensed_as,
                    :substituted_brand, :prescription_type
                )
            ');
            foreach ($input['medications'] as $index=>$med) {
                $name = trim((string)($med['name'] ?? $med['drugName'] ?? ''));
                $dose = trim((string)($med['dose'] ?? ''));
                $frequency = trim((string)($med['frequency'] ?? ''));
                if ($name === '' || $dose === '' || $frequency === '') {
                    throw new InvalidArgumentException('Medication name, dose and frequency are required.');
                }
                $replacementStmt->execute([
                    ':prescription_id'=>$newId,
                    ':name'=>$name,
                    ':dose'=>$dose,
                    ':frequency'=>$frequency,
                    ':duration'=>$med['duration'] ?? null,
                    ':instructions'=>$med['instructions'] ?? null,
                    ':drug_form'=>$med['drugForm'] ?? $med['drug_form'] ?? null,
                    ':route'=>$med['route'] ?? null,
                    ':is_prn'=>isset($med['isPrn']) ? (int)filter_var($med['isPrn'],FILTER_VALIDATE_BOOLEAN) : (isset($med['is_prn']) ? (int)$med['is_prn'] : 0),
                    ':prn_condition'=>$med['prnCondition'] ?? $med['prn_condition'] ?? null,
                    ':sort_order'=>$index,
                    ':generic_name'=>$med['genericName'] ?? $med['generic_name'] ?? null,
                    ':strength'=>$med['strength'] ?? null,
                    ':dose_unit'=>$med['doseUnit'] ?? $med['dose_unit'] ?? null,
                    ':quantity'=>$med['quantity'] ?? null,
                    ':refill_count'=>isset($med['refillCount']) ? (int)$med['refillCount'] : null,
                    ':timing_instructions'=>$med['timingInstructions'] ?? $med['timing_instructions'] ?? null,
                    ':drug_name'=>$med['drugName'] ?? null,
                    ':is_controlled'=>(int)filter_var($med['isControlled'] ?? false,FILTER_VALIDATE_BOOLEAN),
                    ':dispensed_as'=>$med['dispensedAs'] ?? null,
                    ':substituted_brand'=>$med['substitutedBrand'] ?? null,
                    ':prescription_type'=>$med['prescriptionType'] ?? $rx['source_type'] ?? 'opd',
                ]);
            }
        }

        $db->prepare('
            INSERT INTO prescription_events (prescription_id, actor_user_id, action, reason, metadata)
            VALUES (:old_id, :actor, :action, :reason, :metadata),
                   (:new_id, :actor, :action_new, :reason, :metadata_new)
        ')->execute([
            ':old_id' => $id,
            ':new_id' => $newId,
            ':actor' => $actorId,
            ':action' => 'superseded',
            ':action_new' => 'amendment_created',
            ':reason' => $reason,
            ':metadata' => json_encode(['replacement_id' => $newId]),
            ':metadata_new' => json_encode(['amended_from_id' => $id]),
        ]);
        $recordEvent('amended', $reason, ['replacement_id' => $newId]);
        logAudit($actorId, (int) $rx['patient_id'], 'amended', 'prescription', $id, null, ['replacement_id' => $newId, 'reason' => $reason]);
        $db->commit();
        successResponse(['id' => $newId, 'supersedes_id' => $id], 'Amended prescription created');
    } else {
        throw new InvalidArgumentException('Unsupported prescription action.');
    }

    $db->commit();
    $newStatus = match ($action) {
        'submit' => 'pending_approval',
        'approve' => 'approved',
        'reject', 'request_changes' => 'changes_requested',
        'issue' => 'issued',
        'cancel' => 'cancelled',
        default => $status,
    };
    successResponse(['id' => $id, 'status' => $newStatus], 'Prescription action completed');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 400);
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Prescription action error: ' . $e->getMessage());
    errorResponse('Failed to process prescription action', 500);
}
