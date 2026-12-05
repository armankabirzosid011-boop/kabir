<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$id = (int)($input['id'] ?? null);
if (!$id) errorResponse('Prescription ID is required', 400);
try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM prescriptions WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) errorResponse('Prescription not found', 404);
    requirePatientScope($user, (int) $existing['patient_id']);
    if (!hasPermission($user, 'cancel_prescription') && (int) ($existing['created_by'] ?? 0) !== (int) $user['id']) {
        errorResponse('You do not have permission to cancel this prescription.', 403);
    }
    $reason = trim((string) ($input['reason'] ?? ''));
    if ($reason === '') errorResponse('A cancellation reason is required.', 400);
    if (($existing['status'] ?? '') === 'cancelled') errorResponse('Prescription is already cancelled.', 409);

    $db = Database::getInstance();
    $db->beginTransaction();
    $stmt = $db->prepare('
        UPDATE prescriptions
        SET status = :status,
            cancelled_by = :cancelled_by,
            cancelled_at = NOW(),
            cancellation_reason = :reason,
            updated_at = NOW()
        WHERE id = :id
    ');
    $stmt->execute([
        ':status' => 'cancelled',
        ':cancelled_by' => $user['id'],
        ':reason' => $reason,
        ':id' => $id,
    ]);
    $event = $db->prepare('INSERT INTO prescription_events (prescription_id, actor_user_id, action, reason, metadata) VALUES (:pid, :actor, :action, :reason, :metadata)');
    $event->execute([
        ':pid' => $id,
        ':actor' => $user['id'],
        ':action' => 'cancelled',
        ':reason' => $reason,
        ':metadata' => json_encode(['previous_status' => $existing['status'] ?? null]),
    ]);
    $db->commit();
    logAudit($user['id'], $existing['patient_id'], 'cancelled', 'prescription', $id, $existing, ['reason' => $reason]);
    successResponse(null, 'Prescription cancelled successfully');
} catch (\Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Delete prescription error: ' . $e->getMessage());
    errorResponse('Failed to delete prescription', 500);
}
