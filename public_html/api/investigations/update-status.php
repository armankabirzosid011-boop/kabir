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
$status = $input['status'] ?? null;
if (!$status) errorResponse('Status is required', 400);
$validStatuses = [
    'ordered', 'awaiting_payment', 'payment_confirmed', 'sample_pending',
    'sample_collected', 'sample_rejected', 'processing', 'result_entered',
    'awaiting_verification', 'verified', 'released', 'completed', 'pending',
    'in_progress', 'cancelled',
];
if (!in_array($status, $validStatuses)) errorResponse('Invalid status', 400);
try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM investigations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) errorResponse('Investigation not found', 404);
    requirePatientScope($user, (int) $existing['patient_id']);
    $allowedTransitions = [
        'ordered' => ['awaiting_payment', 'payment_confirmed', 'sample_pending', 'cancelled'],
        'awaiting_payment' => ['payment_confirmed', 'cancelled'],
        'payment_confirmed' => ['sample_pending', 'cancelled'],
        'sample_pending' => ['sample_collected', 'sample_rejected', 'cancelled'],
        'sample_collected' => ['processing', 'sample_rejected', 'cancelled'],
        'sample_rejected' => ['sample_pending', 'cancelled'],
        'processing' => ['result_entered', 'cancelled'],
        'result_entered' => ['awaiting_verification', 'cancelled'],
        'awaiting_verification' => ['verified', 'cancelled'],
        'verified' => ['released', 'cancelled'],
        'released' => ['cancelled'],
        'pending' => ['in_progress', 'cancelled'],
        'in_progress' => ['completed', 'cancelled'],
        'completed' => ['cancelled'],
        'cancelled' => [],
    ];
    $oldStatus = (string) ($existing['status'] ?? 'ordered');
    if ($oldStatus === $status) throw new InvalidArgumentException('Investigation status is unchanged.');
    if (!in_array($status, $allowedTransitions[$oldStatus] ?? [], true)) {
        throw new InvalidArgumentException('Invalid investigation status transition.');
    }
    $db->beginTransaction();
    $stmt = $db->prepare('UPDATE investigations SET status = :status, updated_at = NOW() WHERE id = :id');
    $stmt->execute([':status' => $status, ':id' => $id]);
    $db->prepare("
        INSERT INTO investigation_events
            (investigation_id, actor_user_id, action, previous_status, new_status, reason, metadata)
        VALUES (:investigation_id, :actor, 'status_changed', :previous_status, :new_status, :reason, :metadata)
    ")->execute([
        ':investigation_id' => $id,
        ':actor' => (int) $user['id'],
        ':previous_status' => $oldStatus,
        ':new_status' => $status,
        ':reason' => trim((string) ($input['reason'] ?? '')) ?: null,
        ':metadata' => json_encode([]),
    ]);
    $fetchStmt = $db->prepare('SELECT * FROM investigations WHERE id = :id');
    $fetchStmt->execute([':id' => $id]);
    $updated = $fetchStmt->fetch();
    logAudit($user['id'], $existing['patient_id'], 'update', 'investigation', $id, $existing, $updated);
    $db->commit();
    successResponse($updated, 'Status updated successfully');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Update investigation status error: ' . $e->getMessage());
    errorResponse('Failed to update investigation status', 500);
}
