<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$id = (int)($input['id'] ?? null);
if (!$id) errorResponse('Investigation ID is required', 400);
try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM investigations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) errorResponse('Investigation not found', 404);
    requirePatientScope($user, (int) $existing['patient_id']);
    requirePermission('cancel_investigation_orders');
    $reason = trim((string) ($input['reason'] ?? ''));
    if ($reason === '') errorResponse('Cancellation reason is required', 422);
    $db->beginTransaction();
    $stmt = $db->prepare("
        UPDATE investigations
        SET status='cancelled', cancelled_at=NOW(), cancelled_by=:actor,
            cancellation_reason=:reason, updated_at=NOW()
        WHERE id=:id
    ");
    $stmt->execute([':actor' => (int) $user['id'], ':reason' => $reason, ':id' => $id]);
    $db->prepare("
        INSERT INTO investigation_events
            (investigation_id, actor_user_id, action, previous_status, new_status, reason)
        VALUES (:investigation_id, :actor, 'cancelled', :previous_status, 'cancelled', :reason)
    ")->execute([
        ':investigation_id' => $id,
        ':actor' => (int) $user['id'],
        ':previous_status' => (string) ($existing['status'] ?? 'ordered'),
        ':reason' => $reason,
    ]);
    logAudit($user['id'], $existing['patient_id'], 'cancel', 'investigation', $id, $existing, ['reason' => $reason]);
    $db->commit();
    successResponse(null, 'Investigation cancelled successfully');
} catch (\Exception $e) {
    error_log('Delete investigation error: ' . $e->getMessage());
    errorResponse('Failed to cancel investigation', 500);
}
