<?php
/**
 * Vitals API - Create
 * 
 * POST /api/vitals/create.php
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();

$missing = validateRequired($input, ['patient_id']);
if ($missing) {
    errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
}
$patientId = (int) $input['patient_id'];
if (!hasPermission($user, 'record_vitals') && !hasPermission($user, 'verify_vitals')) {
    errorResponse('Access denied. You cannot record patient vitals.', 403);
}
requirePatientScope($user, $patientId);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $numericFields = [
        'blood_pressure_systolic' => [40, 300, 'Systolic blood pressure'],
        'blood_pressure_diastolic' => [20, 200, 'Diastolic blood pressure'],
        'pulse' => [20, 300, 'Pulse'],
        'temperature' => [25, 45, 'Temperature'],
        'oxygen_saturation' => [50, 100, 'Oxygen saturation'],
        'respiratory_rate' => [4, 80, 'Respiratory rate'],
        'weight' => [0.1, 500, 'Weight'],
        'height' => [20, 250, 'Height'],
    ];
    $values = [];
    foreach ($numericFields as $key => [$minimum, $maximum, $label]) {
        $snakeValue = $input[$key] ?? null;
        if ($snakeValue === null) continue;
        if (!is_numeric($snakeValue)) throw new InvalidArgumentException("$label must be numeric.");
        $number = (float) $snakeValue;
        if ($number < $minimum || $number > $maximum) {
            throw new InvalidArgumentException("$label must be between $minimum and $maximum.");
        }
        $values[$key] = $number;
    }
    if (($values['blood_pressure_systolic'] ?? 0) > 0
        && ($values['blood_pressure_diastolic'] ?? 0) > 0
        && $values['blood_pressure_systolic'] <= $values['blood_pressure_diastolic']) {
        throw new InvalidArgumentException('Systolic blood pressure must be greater than diastolic blood pressure.');
    }
    $bp = trim((string) ($input['blood_pressure'] ?? ''));
    if ($bp !== '' && preg_match('/^(\d+(?:\.\d+)?)\/(\d+(?:\.\d+)?)$/', $bp, $matches)) {
        $values['blood_pressure_systolic'] = (float) $matches[1];
        $values['blood_pressure_diastolic'] = (float) $matches[2];
    }
    if (isset($values['blood_pressure_systolic'], $values['blood_pressure_diastolic'])
        && $values['blood_pressure_systolic'] <= $values['blood_pressure_diastolic']) {
        throw new InvalidArgumentException('Systolic blood pressure must be greater than diastolic blood pressure.');
    }
    $recordedAt = trim((string) ($input['recorded_at'] ?? $input['recordedAt'] ?? date('Y-m-d H:i:s')));
    $timestamp = strtotime($recordedAt);
    if ($timestamp === false) throw new InvalidArgumentException('Invalid measurement date and time.');
    $recordedAt = date('Y-m-d H:i:s', $timestamp);
    $visitId = isset($input['visit_id']) ? (int) $input['visit_id'] : (isset($input['visitId']) ? (int) $input['visitId'] : null);
    $admissionId = isset($input['admission_id']) ? (int) $input['admission_id'] : (isset($input['admissionId']) ? (int) $input['admissionId'] : null);
    $idempotencyKey = trim((string) ($input['idempotency_key'] ?? ''));
    if ($idempotencyKey !== '') {
        $duplicate = $db->prepare('SELECT id FROM vital_signs WHERE idempotency_key=:key LIMIT 1');
        $duplicate->execute([':key' => $idempotencyKey]);
        if ($existing = $duplicate->fetch()) {
            $db->commit();
            successResponse(['id' => (int) $existing['id'], 'duplicate_reused' => true], 'Existing measurement reused');
        }
    }
    $stmt = $db->prepare('
        INSERT INTO vital_signs (
            patient_id, visit_id, blood_pressure_systolic, blood_pressure_diastolic,
            pulse, temperature, oxygen_saturation, respiratory_rate, weight, height,
            recorded_by, recorded_at, admission_id, status, idempotency_key
        )
        VALUES (
            :patient_id, :visit_id, :bp_sys, :bp_dia,
            :pulse, :temp, :spo2, :rr, :weight, :height,
            :recorded_by, :recorded_at, :admission_id, :status, :idempotency_key
        )
    ');
    $stmt->execute([
        ':patient_id' => $patientId,
        ':visit_id' => $visitId,
        ':bp_sys' => $values['blood_pressure_systolic'] ?? null,
        ':bp_dia' => $values['blood_pressure_diastolic'] ?? null,
        ':pulse' => $values['pulse'] ?? null,
        ':temp' => $values['temperature'] ?? null,
        ':spo2' => $values['oxygen_saturation'] ?? null,
        ':rr' => $values['respiratory_rate'] ?? null,
        ':weight' => $values['weight'] ?? null,
        ':height' => $values['height'] ?? null,
        ':recorded_by' => $user['id'],
        ':recorded_at' => $recordedAt,
        ':admission_id' => $admissionId,
        ':status' => 'valid',
        ':idempotency_key' => $idempotencyKey ?: null,
    ]);
    
    $vitalId = (int)$db->lastInsertId();
    $db->commit();
    logAudit($user['id'], $patientId, 'create', 'vital_sign', $vitalId);
    
    successResponse(['id' => $vitalId], 'Vitals recorded successfully');
    
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (\Throwable $e) {
    error_log('Create vitals error: ' . $e->getMessage());
    errorResponse('Failed to record vitals', 500);
}
