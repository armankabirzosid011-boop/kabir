<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');
$user = requireAuth();
$patientId = (int) getParam('patient_id', 0);
$prescriptionId = (int) getParam('prescription_id', 0);
if (!$patientId) errorResponse('Patient ID is required', 400);
requirePatientReadScope($user, $patientId, 'view_prescriptions');

try {
    $db = Database::getInstance();
    $where = 'ma.patient_id=:patient_id';
    $params = [':patient_id' => $patientId];
    if ($prescriptionId) {
        $where .= ' AND ma.prescription_id=:prescription_id';
        $params[':prescription_id'] = $prescriptionId;
    }
    $stmt = $db->prepare("
        SELECT ma.*, u.full_name AS administered_by_name
        FROM medication_administrations ma
        LEFT JOIN users u ON ma.administered_by=u.id
        WHERE $where
        ORDER BY COALESCE(ma.administered_at, ma.created_at) DESC, ma.id DESC
    ");
    $stmt->execute($params);
    successResponse($stmt->fetchAll());
} catch (\Throwable $e) {
    error_log('Medication administration list error: ' . $e->getMessage());
    errorResponse('Failed to fetch medication administration history', 500);
}
