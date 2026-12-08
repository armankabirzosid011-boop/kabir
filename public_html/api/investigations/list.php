<?php
/**
 * Investigations API - List
 * 
 * GET /api/investigations/list.php?patient_id=123
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../doctor_identity.php';

handleCors();
requireMethod('GET');

$user = requireAuth();
$patientId = (int)getParam('patient_id', 0);

if (!$patientId) {
    errorResponse('Patient ID is required', 400);
}
requirePatientReadScope($user, $patientId, 'view_results');

try {
    $db = Database::getInstance();
    
    $canViewClinicalResults = hasPermission($user, 'view_investigation_results')
        || hasPermission($user, 'view_results');
    $stmt = $db->prepare('
        SELECT i.*, u.full_name as ordered_by_name,
               (SELECT JSON_ARRAYAGG(JSON_OBJECT(
                   "id", ir.id,
                   "parameter_name", ir.parameter_name,
                   "result_value", ir.result_value,
                   "reference_range", ir.reference_range,
                   "unit", ir.unit,
                   "is_abnormal", ir.is_abnormal,
                   "recorded_at", ir.recorded_at,
                   "verification_status", ir.verification_status,
                   "verified_at", ir.verified_at,
                   "released_at", ir.released_at,
                   "attachment_name", ir.attachment_name
               ))
                FROM investigation_results ir
                WHERE ir.investigation_id = i.id
                  AND (:can_view = 1 OR ir.released_at IS NOT NULL)
               ) as results
        FROM investigations i
        LEFT JOIN users u ON i.ordered_by = u.id
        WHERE i.patient_id = :patient_id
        ORDER BY i.ordered_at DESC
    ');
    $stmt->execute([
        ':patient_id' => $patientId,
        ':can_view' => $canViewClinicalResults ? 1 : 0,
    ]);
    $investigations = $stmt->fetchAll();
    
    foreach ($investigations as &$inv) {
        $inv['results'] = json_decode($inv['results'] ?? '[]', true) ?: [];
        $ordering = canonicalDoctorFields(
            $db,
            $inv['ordered_by'] ?? null,
            $inv['ordering_doctor_profile_id'] ?? null
        );
        $inv['ordering_doctor_id'] = $ordering['doctor_id'];
        $inv['ordered_by_user_id'] = isset($inv['ordered_by']) ? (int) $inv['ordered_by'] : null;
        $inv['result_entered_by_user_id'] = isset($inv['result_entered_by']) ? (int) $inv['result_entered_by'] : null;
        $inv['verified_by_user_id'] = isset($inv['verified_by']) ? (int) $inv['verified_by'] : null;
        $inv['released_by_user_id'] = isset($inv['released_by']) ? (int) $inv['released_by'] : null;
    }
    
    successResponse($investigations);
} catch (\Exception $e) {
    error_log('List investigations error: ' . $e->getMessage());
    errorResponse('Failed to fetch investigations', 500);
}
