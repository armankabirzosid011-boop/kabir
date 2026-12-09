<?php
/**
 * Delete/Cancel Appointment API
 * 
 * POST /api/appointments/delete.php
 * Body: { id }
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../appointment_central_service.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
requirePermission('manage_appointments');
$input = getJsonInput();

$id = (int)($input['id'] ?? null);
if (!$id) {
    errorResponse('Appointment ID is required', 400);
}

try {
    $db = Database::getInstance();
    
    $stmt = $db->prepare('SELECT * FROM appointments WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    
    if (!$existing) {
        errorResponse('Appointment not found', 404);
    }
    if (!empty($existing['patient_id'])) {
        requirePatientScope($user, (int) $existing['patient_id']);
    }
    
    // Soft-delete: set status to cancelled
    $db->beginTransaction();
    $stmt = $db->prepare("UPDATE appointments SET status = 'cancelled', cancelled_at = NOW(), updated_at = NOW() WHERE id = :id");
    $stmt->execute([':id' => $id]);
    transitionCentralAppointmentStatus(
        $db,
        $user,
        $id,
        (string) ($existing['status'] ?? 'scheduled'),
        'cancelled',
        'Appointment cancelled'
    );
    $db->commit();
    
    logAudit($user['id'], null, 'delete', 'appointment', $id, $existing, null);
    
    successResponse(null, 'Appointment cancelled successfully');
    
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Delete appointment error: ' . $e->getMessage());
    errorResponse('Failed to cancel appointment', 500);
}
