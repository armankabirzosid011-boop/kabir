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
        $patientId = (int) getParam('patient_id', 0);
        if (!$patientId) errorResponse('Patient ID is required.', 422);
        requirePatientReadScope($user, $patientId, 'view_patients');
        $stmt = $db->prepare("SELECT * FROM family_history_risk WHERE patient_id=:id ORDER BY updated_at DESC");
        $stmt->execute([':id' => $patientId]);
        successResponse(['items' => $stmt->fetchAll()], 'Family history loaded');
    }
    requireMethod('POST');
    requirePermission('manage_patient_records');
    $input = getJsonInput();
    $patientId = (int) ($input['patient_id'] ?? 0);
    if (($input['action'] ?? '') === 'replace') {
        if (!$patientId) errorResponse('Patient is required.', 422);
        requirePatientScope($user, $patientId);
        $conditions = $input['conditions'];
        if (!is_array($conditions)) errorResponse('Conditions must be a list.', 422);
        $db->beginTransaction();
        $db->prepare("DELETE FROM family_history_risk WHERE patient_id=:patient_id")->execute([':patient_id' => $patientId]);
        $insert = $db->prepare("
            INSERT INTO family_history_risk
                (patient_id, relationship, condition_name, source_of_information, review_status, recorded_by_user_id)
            VALUES (:patient_id, :relationship, :condition_name, 'patient overview', 'verified', :recorded_by)
        ");
        foreach ($conditions as $condition) {
            $name = trim((string) ($condition['condition_name'] ?? $condition['conditionName'] ?? ''));
            $relationship = trim((string) ($condition['relationship'] ?? 'family'));
            if ($name === '') continue;
            $insert->execute([
                ':patient_id' => $patientId,
                ':relationship' => $relationship,
                ':condition_name' => $name,
                ':recorded_by' => (int) $user['id'],
            ]);
        }
        logAudit((int) $user['id'], $patientId, 'family_history_updated', 'family_history', $patientId);
        $db->commit();
        successResponse(['replaced' => true], 'Family history saved');
    }
    $relationship = trim((string) ($input['relationship'] ?? ''));
    $condition = trim((string) ($input['condition_name'] ?? ''));
    if (!$patientId || $relationship === '' || $condition === '') errorResponse('Patient, relationship and condition are required.', 422);
    requirePatientScope($user, $patientId);
    $age = isset($input['age_of_onset']) && $input['age_of_onset'] !== '' ? (int) $input['age_of_onset'] : null;
    $db->beginTransaction();
    $stmt = $db->prepare("
        INSERT INTO family_history_risk
            (patient_id, relationship, condition_name, age_of_onset, source_of_information,
             review_status, recorded_by_user_id)
        VALUES
            (:patient_id, :relationship, :condition_name, :age_of_onset, :source,
             :review_status, :recorded_by)
    ");
    $stmt->execute([
        ':patient_id' => $patientId,
        ':relationship' => $relationship,
        ':condition_name' => $condition,
        ':age_of_onset' => $age,
        ':source' => trim((string) ($input['source_of_information'] ?? '')) ?: null,
        ':review_status' => trim((string) ($input['review_status'] ?? 'pending')),
        ':recorded_by' => (int) $user['id'],
    ]);
    $id = (int) $db->lastInsertId();
    logAudit((int) $user['id'], $patientId, 'family_history_updated', 'family_history', $id);
    $db->commit();
    successResponse(['id' => $id], 'Family history saved');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Family history error: ' . $e->getMessage());
    errorResponse('Unable to process family history.', 500);
}
