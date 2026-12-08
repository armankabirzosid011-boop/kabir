<?php

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../doctor_identity.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
wardRoundRequireCreate($user);
$input = getJsonInput();
$missing = validateRequired($input, ['patient_id', 'admission_id']);
if ($missing) {
    errorResponse('Missing required fields.', 422, ['missing_fields' => $missing]);
}
$patientId = (int) $input['patient_id'];
$admissionId = (int) $input['admission_id'];
$roundId = (int) ($input['id'] ?? 0);
$requestedStatus = trim((string) ($input['status'] ?? 'draft'));
if (!in_array($requestedStatus, ['draft', 'finalized'], true)) {
    errorResponse('Invalid Ward Round status.', 422);
}
requirePatientScope($user, $patientId);

$fields = [
    'general_condition', 'subjective', 'examination', 'progress',
    'assessment', 'treatment_plan', 'investigation_recommendations',
    'follow_up_plan', 'additional_instructions',
];
$values = [];
foreach ($fields as $field) {
    $value = trim((string) ($input[$field] ?? ''));
    if (strlen($value) > 10000) {
        errorResponse('Ward Round field exceeds the allowed length.', 422);
    }
    $values[$field] = $value === '' ? null : $value;
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    $responsibleProfile = null;
    $responsibleProfileId = (int) (
        $input['responsible_doctor_profile_id']
        ?? $input['responsibleDoctorProfileId']
        ?? 0
    );
    if ($responsibleProfileId > 0) {
        $responsibleProfile = requireDoctorAction($db, $user, [
            'doctor_profile_id' => $responsibleProfileId,
        ]);
    }

    $admission = $db->prepare('SELECT patient_id, status FROM admissions WHERE id=:id FOR UPDATE');
    $admission->execute([':id' => $admissionId]);
    $admissionRow = $admission->fetch();
    if (!$admissionRow || (int) $admissionRow['patient_id'] !== $patientId) {
        errorResponse('The active admission is invalid for this patient.', 422);
    }
    if ((string) $admissionRow['status'] !== 'admitted') {
        errorResponse('Ward rounds can only be saved for an active admission.', 409);
    }

    if ($requestedStatus === 'finalized') {
        wardRoundRequireFinalize($user);
    }

    if ($roundId > 0) {
        $existing = $db->prepare('SELECT * FROM ward_rounds WHERE id=:id FOR UPDATE');
        $existing->execute([':id' => $roundId]);
        $old = $existing->fetch();
        if (!$old) {
            errorResponse('Ward Round record not found.', 404);
        }
        if ((int) $old['patient_id'] !== $patientId || (int) $old['admission_id'] !== $admissionId) {
            errorResponse('Ward Round identity does not match the patient or admission.', 422);
        }
        if ((int) ($old['created_by'] ?? 0) !== (int) $user['id']
            && !hasPermission($user, 'finalize_clinical_notes')
            && !hasPermission($user, 'edit_visit')) {
            errorResponse('This Ward Round draft is owned by another authorized clinician.', 403);
        }
        if ((string) $old['status'] === 'finalized') {
            errorResponse('A finalized Ward Round cannot be silently overwritten. Submit an amendment.', 409);
        }

        $update = $db->prepare(
            'UPDATE ward_rounds SET general_condition=:general_condition,
             subjective=:subjective, examination=:examination, progress=:progress,
             assessment=:assessment, treatment_plan=:treatment_plan,
             investigation_recommendations=:investigation_recommendations,
             follow_up_plan=:follow_up_plan, additional_instructions=:additional_instructions,
             status=:status, finalized_at=:finalized_at, finalized_by=:finalized_by,
             updated_by=:updated_by, updated_at=CURRENT_TIMESTAMP
             WHERE id=:id'
        );
        $update->execute([
            ':general_condition' => $values['general_condition'],
            ':subjective' => $values['subjective'],
            ':examination' => $values['examination'],
            ':progress' => $values['progress'],
            ':assessment' => $values['assessment'],
            ':treatment_plan' => $values['treatment_plan'],
            ':investigation_recommendations' => $values['investigation_recommendations'],
            ':follow_up_plan' => $values['follow_up_plan'],
            ':additional_instructions' => $values['additional_instructions'],
            ':status' => $requestedStatus,
            ':finalized_at' => $requestedStatus === 'finalized' ? date('Y-m-d H:i:s') : null,
            ':finalized_by' => $requestedStatus === 'finalized' ? (int) $user['id'] : null,
            ':updated_by' => (int) $user['id'],
            ':id' => $roundId,
        ]);
        $action = $requestedStatus === 'finalized' ? 'finalize' : 'update';
        logAudit((int) $user['id'], $patientId, $action, 'ward_round', $roundId, $old, $values);
    } else {
        $roundAt = $input['round_at'] ?? date('Y-m-d H:i:s');
        $timestamp = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $roundAt);
        if (!$timestamp) {
            errorResponse('Invalid ward round timestamp.', 422);
        }

        $insert = $db->prepare(
            'INSERT INTO ward_rounds
             (patient_id, admission_id, doctor_id, round_at, general_condition,
              subjective, examination, progress, assessment, treatment_plan,
              investigation_recommendations, follow_up_plan, additional_instructions,
              status, finalized_at, finalized_by, created_by, updated_by)
             VALUES
             (:patient_id, :admission_id, :doctor_id, :round_at, :general_condition,
              :subjective, :examination, :progress, :assessment, :treatment_plan,
              :investigation_recommendations, :follow_up_plan, :additional_instructions,
              :status, :finalized_at, :finalized_by, :created_by, :updated_by)'
        );
        $insert->execute([
            ':patient_id' => $patientId,
            ':admission_id' => $admissionId,
            ':doctor_id' => (int) $user['id'],
            ':round_at' => $timestamp->format('Y-m-d H:i:s'),
            ':general_condition' => $values['general_condition'],
            ':subjective' => $values['subjective'],
            ':examination' => $values['examination'],
            ':progress' => $values['progress'],
            ':assessment' => $values['assessment'],
            ':treatment_plan' => $values['treatment_plan'],
            ':investigation_recommendations' => $values['investigation_recommendations'],
            ':follow_up_plan' => $values['follow_up_plan'],
            ':additional_instructions' => $values['additional_instructions'],
            ':status' => $requestedStatus,
            ':finalized_at' => $requestedStatus === 'finalized' ? date('Y-m-d H:i:s') : null,
            ':finalized_by' => $requestedStatus === 'finalized' ? (int) $user['id'] : null,
            ':created_by' => (int) $user['id'],
            ':updated_by' => (int) $user['id'],
        ]);
        $roundId = (int) $db->lastInsertId();
        if ($responsibleProfile
            && doctorIdentityTableColumnExists($db, 'ward_rounds', 'responsible_doctor_profile_id')) {
            $db->prepare(
                'UPDATE ward_rounds SET responsible_doctor_profile_id=:doctor_profile_id WHERE id=:id'
            )->execute([
                ':doctor_profile_id' => (int) $responsibleProfile['id'],
                ':id' => $roundId,
            ]);
        }
        $roundId = (int) $db->lastInsertId();
        logAudit((int) $user['id'], $patientId, $requestedStatus === 'finalized' ? 'finalize' : 'create', 'ward_round', $roundId, null, $values);
    }
    $db->commit();
    successResponse(['id' => $roundId, 'status' => $requestedStatus], 'Ward Round saved');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    if ($e instanceof InvalidArgumentException) {
        errorResponse($e->getMessage(), 422);
    }
    error_log('ward-round/save.php: ' . $e->getMessage());
    errorResponse('Unable to save Ward Round.', 500);
}
