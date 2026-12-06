<?php
/**
 * Assign Patient to Bed API
 * POST /api/beds/assign.php
 */
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$missing = validateRequired($input, ['bedId', 'patientId']);
if ($missing) errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
try {
    $db = Database::getInstance();
    requirePermission('manage_beds');
    $patientId = (int)$input['patientId'];
    requirePatientScope($user, $patientId);
    $db->beginTransaction();
    $bedStmt = $db->prepare('SELECT * FROM beds WHERE id = :id FOR UPDATE');
    $bedStmt->execute([':id' => (int)$input['bedId']]);
    $bed = $bedStmt->fetch();
    if (!$bed) errorResponse('Bed not found', 404);
    if ($bed['status'] !== 'available') errorResponse('Bed is not available', 409);
    $patientStmt = $db->prepare('SELECT id FROM patients WHERE id=:id');
    $patientStmt->execute([':id' => $patientId]);
    if (!$patientStmt->fetch()) throw new InvalidArgumentException('Patient not found.');
    $admissionId = (int)($input['admissionId'] ?? $input['admission_id'] ?? 0);
    if ($admissionId > 0) {
        $admissionStmt = $db->prepare('SELECT * FROM admissions WHERE id=:id FOR UPDATE');
        $admissionStmt->execute([':id' => $admissionId]);
        $admission = $admissionStmt->fetch();
        if (!$admission) throw new InvalidArgumentException('Admission not found.');
        requirePatientScope($user, (int)$admission['patient_id']);
        if ((int)$admission['patient_id'] !== $patientId) throw new InvalidArgumentException('Admission and patient do not match.');
        if (($admission['status'] ?? '') === 'discharged') throw new InvalidArgumentException('A discharged admission cannot receive a bed.');
    }
    $stmt = $db->prepare('UPDATE beds SET current_patient_id = :patient_id, status = :status, updated_at = NOW() WHERE id = :id');
    $stmt->execute([':patient_id' => $patientId, ':status' => 'occupied', ':id' => (int)$input['bedId']]);
    if ($admissionId > 0) {
        $db->prepare("UPDATE admissions SET bed_number=:bed_number, ward=:ward, updated_at=NOW() WHERE id=:id")
            ->execute([':bed_number' => (string)$bed['bed_number'], ':ward' => $bed['ward'] ?? null, ':id' => $admissionId]);
    }
    $db->commit();
    $fetchStmt = $db->prepare('SELECT b.*, p.full_name as patient_name FROM beds b LEFT JOIN patients p ON b.current_patient_id = p.id WHERE b.id = :id');
    $fetchStmt->execute([':id' => (int)$input['bedId']]);
    $updated = $fetchStmt->fetch();
    logAudit($user['id'], (int)$input['patientId'], 'update', 'bed', (int)$input['bedId'], $bed, $updated);
    successResponse($updated, 'Patient assigned to bed successfully');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 409);
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Assign bed error: ' . $e->getMessage());
    errorResponse('Failed to assign bed', 500);
}
