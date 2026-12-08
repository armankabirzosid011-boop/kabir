<?php
/**
 * Create Prescription API
 * 
 * POST /api/prescriptions/create.php
 * Body: { patientId, visitId?, diagnosis, medications: [...], notes? }
 * Accepts camelCase field names from frontend.
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../doctor_identity.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();

$missing = validateRequired($input, ['patientId', 'medications']);
if ($missing) {
    errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
}
requirePatientScope($user, (int) $input['patientId']);

if (!is_array($input['medications']) || empty($input['medications'])) {
    errorResponse('At least one medication is required', 400);
}

try {
    $db = Database::getInstance();
    if (isset($input['visitId']) && (int) $input['visitId'] > 0) {
        $visitStmt = $db->prepare('SELECT patient_id FROM visits WHERE id = :visit_id');
        $visitStmt->execute([':visit_id' => (int) $input['visitId']]);
        $visitRow = $visitStmt->fetch();
        if (!$visitRow || (int) $visitRow['patient_id'] !== (int) $input['patientId']) {
            errorResponse('Visit does not belong to the selected patient.', 409);
        }
    }
    $db->beginTransaction();

    $role = (string) ($user['role'] ?? '');
    $isIntern = $role === 'intern_doctor';
    $isSigningRole = hasAnyPermission($user, ['finalize_diagnosis', 'create_prescription']);
    $requestedStatus = strtolower(trim((string) ($input['status'] ?? 'issued')));
    $status = $isIntern
        ? 'draft'
        : (in_array($requestedStatus, ['draft', 'pending_approval'], true) ? $requestedStatus : 'issued');

    if (in_array($status, ['draft', 'pending_approval'], true)
        && isset($input['visitId'])
        && (int) $input['visitId'] > 0) {
        $existingStmt = $db->prepare('
            SELECT id FROM prescriptions
            WHERE patient_id = :patient_id
              AND visit_id = :visit_id
              AND status = :status
              AND draft_owner_user_id = :owner_id
            ORDER BY id DESC LIMIT 1
        ');
        $existingStmt->execute([
            ':patient_id' => (int) $input['patientId'],
            ':visit_id' => (int) $input['visitId'],
            ':status' => $status,
            ':owner_id' => (int) $user['id'],
        ]);
        $existingDraft = $existingStmt->fetch();
        if ($existingDraft) {
            $db->rollBack();
            successResponse([
                'id' => (int) $existingDraft['id'],
                'message' => 'Existing draft prescription returned',
                'duplicate' => true,
            ]);
            exit;
        }
    }

    if (!$isIntern && !$isSigningRole) {
        errorResponse('You do not have permission to create a prescription.', 403);
    }
    if (!$isIntern && $status === 'draft' && !hasPermission($user, 'edit_prescription')) {
        errorResponse('You do not have permission to create a draft.', 403);
    }

    $sourceType = strtolower(trim((string) ($input['sourceType'] ?? $input['source_type'] ?? 'opd')));
    if (!in_array($sourceType, ['opd', 'emergency', 'ward', 'follow_up'], true)) {
        $sourceType = 'opd';
    }

    $prescribingProfile = null;
    $prescribingProfileId = (int) (
        $input['prescribing_doctor_profile_id']
        ?? $input['prescribingDoctorProfileId']
        ?? 0
    );
    if ($prescribingProfileId > 0) {
        $prescribingProfile = requireDoctorAction($db, $user, [
            'doctor_profile_id' => $prescribingProfileId,
        ]);
    } else {
        $prescribingProfile = resolveDoctorProfileForUser($db, (int) $user['id']);
    }
    
    // Create prescription
    $stmt = $db->prepare('
        INSERT INTO prescriptions (
            patient_id, visit_id, appointment_id, admission_id, prescription_date,
            diagnosis, notes, advice, follow_up_date, clinical_notes,
            source_type, status, created_by, prescribed_by, draft_owner_user_id,
            signed_by, signed_at, valid_until
        )
        VALUES (
            :patient_id, :visit_id, :appointment_id, :admission_id, :prescription_date,
            :diagnosis, :notes, :advice, :follow_up_date, :clinical_notes,
            :source_type, :status, :created_by, :prescribed_by, :draft_owner_user_id,
            :signed_by, :signed_at, :valid_until
        )
    ');
    $rawPrescriptionDate = $input['prescriptionDate'] ?? date('Y-m-d');
    if (is_numeric($rawPrescriptionDate)) {
        $timestamp = (float) $rawPrescriptionDate;
        if ($timestamp >= 100000000000000000) {
            $timestamp /= 1000000000;
        } elseif ($timestamp >= 100000000000) {
            $timestamp /= 1000;
        }
        $rawPrescriptionDate = date('Y-m-d', (int) round($timestamp));
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $rawPrescriptionDate)) {
        $rawPrescriptionDate = date('Y-m-d');
    }

    $signedBy = $status === 'issued' ? (int) $user['id'] : null;
    $signedAt = $status === 'issued' ? date('Y-m-d H:i:s') : null;
    $stmt->execute([
        ':patient_id' => (int)$input['patientId'],
        ':visit_id' => isset($input['visitId']) ? (int)$input['visitId'] : null,
        ':appointment_id' => isset($input['appointmentId']) ? (int)$input['appointmentId'] : null,
        ':admission_id' => isset($input['admissionId']) ? (int)$input['admissionId'] : null,
        ':prescription_date' => $rawPrescriptionDate,
        ':diagnosis' => $input['diagnosis'] ?? null,
        ':notes' => $input['notes'] ?? null,
        ':advice' => $input['advice'] ?? null,
        ':follow_up_date' => $input['followUpDate'] ?? null,
        ':clinical_notes' => $input['clinicalNotes'] ?? null,
        ':source_type' => $sourceType,
        ':status' => $status,
        ':created_by' => $user['id'],
        ':prescribed_by' => $user['id'],
        ':draft_owner_user_id' => $isIntern ? (int) $user['id'] : null,
        ':signed_by' => $signedBy,
        ':signed_at' => $signedAt,
        ':valid_until' => $input['validUntil'] ?? null,
    ]);
    
    $prescriptionId = (int)$db->lastInsertId();
    if ($prescribingProfile
        && doctorIdentityTableColumnExists($db, 'prescriptions', 'prescribing_doctor_profile_id')) {
        $db->prepare(
            'UPDATE prescriptions SET prescribing_doctor_profile_id=:doctor_profile_id WHERE id=:id'
        )->execute([
            ':doctor_profile_id' => (int) $prescribingProfile['id'],
            ':id' => $prescriptionId,
        ]);
    }
    $referenceNumber = 'RX-' . str_pad((string) $prescriptionId, 8, '0', STR_PAD_LEFT);
    $db->prepare('UPDATE prescriptions SET reference_number=:reference_number WHERE id=:id')
        ->execute([':reference_number' => $referenceNumber, ':id' => $prescriptionId]);
    
    // Insert medications
    $medStmt = $db->prepare('
        INSERT INTO prescription_medications (
            prescription_id, name, dose, frequency, duration, instructions,
            drug_form, route, is_prn, prn_condition,
            iv_im_dose_format, loading_dose, maintenance_dose,
            infusion_rate, infusion_unit, sort_order,
            generic_name, strength, dose_unit, quantity, refill_count,
            timing_instructions, drug_name, is_controlled, dispensed_as,
            substituted_brand, titration_json, prescription_type
        ) VALUES (
            :prescription_id, :name, :dose, :frequency, :duration, :instructions,
            :drug_form, :route, :is_prn, :prn_condition,
            :iv_im_dose_format, :loading_dose, :maintenance_dose,
            :infusion_rate, :infusion_unit, :sort_order,
            :generic_name, :strength, :dose_unit, :quantity, :refill_count,
            :timing_instructions, :drug_name, :is_controlled, :dispensed_as,
            :substituted_brand, :titration_json, :prescription_type
        )
    ');
    
    foreach ($input['medications'] as $index => $med) {
        $name = trim((string) ($med['name'] ?? $med['drugName'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('Medication name is required');
        }
        $dose = trim((string) ($med['dose'] ?? ''));
        $frequency = trim((string) ($med['frequency'] ?? ''));
        if ($dose === '' || $frequency === '') {
            throw new InvalidArgumentException('Medication dose and frequency are required');
        }
        $medStmt->execute([
            ':prescription_id' => $prescriptionId,
            ':name' => $name,
            ':dose' => $dose,
            ':frequency' => $frequency,
            ':duration' => $med['duration'] ?? null,
            ':instructions' => $med['instructions'] ?? null,
            ':drug_form' => $med['drugForm'] ?? $med['drug_form'] ?? null,
            ':route' => $med['route'] ?? null,
            ':is_prn' => isset($med['isPrn']) ? (int)(filter_var($med['isPrn'], FILTER_VALIDATE_BOOLEAN)) : (isset($med['is_prn']) ? (int)$med['is_prn'] : 0),
            ':prn_condition' => $med['prnCondition'] ?? $med['prn_condition'] ?? null,
            ':iv_im_dose_format' => $med['ivImDoseFormat'] ?? $med['iv_im_dose_format'] ?? null,
            ':loading_dose' => $med['loadingDose'] ?? $med['loading_dose'] ?? null,
            ':maintenance_dose' => $med['maintenanceDose'] ?? $med['maintenance_dose'] ?? null,
            ':infusion_rate' => $med['infusionRate'] ?? $med['infusion_rate'] ?? null,
            ':infusion_unit' => $med['infusionUnit'] ?? $med['infusion_unit'] ?? null,
            ':sort_order' => $index,
            ':generic_name' => $med['genericName'] ?? $med['generic_name'] ?? null,
            ':strength' => $med['strength'] ?? null,
            ':dose_unit' => $med['doseUnit'] ?? $med['dose_unit'] ?? null,
            ':quantity' => $med['quantity'] ?? null,
            ':refill_count' => isset($med['refillCount']) ? (int) $med['refillCount'] : null,
            ':timing_instructions' => $med['timingInstructions'] ?? $med['timing_instructions'] ?? null,
            ':drug_name' => $med['drugName'] ?? null,
            ':is_controlled' => (int) filter_var($med['isControlled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ':dispensed_as' => $med['dispensedAs'] ?? null,
            ':substituted_brand' => $med['substitutedBrand'] ?? null,
            ':titration_json' => isset($med['titration']) ? json_encode($med['titration'], JSON_UNESCAPED_UNICODE) : null,
            ':prescription_type' => $med['prescriptionType'] ?? $sourceType,
        ]);
    }
    
    $db->commit();
    
    logAudit($user['id'], (int)$input['patientId'], $status === 'issued' ? 'issued' : 'created', 'prescription', $prescriptionId, null, ['status' => $status, 'source_type' => $sourceType]);
    
    successResponse([
        'id' => $prescriptionId,
        'message' => 'Prescription created successfully',
    ]);
    
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    errorResponse($e->getMessage(), 400);
} catch (\Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Create prescription error: ' . $e->getMessage());
    errorResponse('Failed to create prescription', 500);
}
