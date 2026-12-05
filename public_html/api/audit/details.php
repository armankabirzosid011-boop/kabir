<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('GET');
$user = requireAuth();
requireAnyPermission(['view_audit_logs', 'view_clinical_audit', 'view_financial_audit', 'view_staff_security_audit', 'view_authentication_audit']);
$id = (int) getParam('id', 0);
if (!$id) errorResponse('Audit event ID is required.', 422);
try {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT al.*, u.full_name AS user_name, u.email AS user_email, pt.full_name AS patient_name
        FROM audit_logs al
        LEFT JOIN users u ON u.id=al.user_id
        LEFT JOIN patients pt ON pt.id=al.patient_id
        WHERE al.id=:id
    ");
    $stmt->execute([':id' => $id]);
    $event = $stmt->fetch();
    if (!$event) errorResponse('Audit event not found.', 404);
    if (!empty($event['patient_id'])) requirePermission('view_clinical_audit');
    unset($event['metadata'], $event['ip_address'], $event['user_agent']);
    successResponse($event, 'Audit event loaded');
} catch (Throwable $e) {
    error_log('Audit detail error: ' . $e->getMessage());
    errorResponse('Unable to load audit event.', 500);
}
