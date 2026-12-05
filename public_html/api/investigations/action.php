<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$id = (int) ($input['id'] ?? 0);
$action = strtolower(trim((string) ($input['action'] ?? '')));
if (!$id) errorResponse('Investigation ID is required', 400);
if ($action === '') errorResponse('Workflow action is required', 400);

try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM investigations WHERE id=:id');
    $stmt->execute([':id' => $id]);
    $inv = $stmt->fetch();
    if (!$inv) errorResponse('Investigation not found', 404);
    requirePatientScope($user, (int) $inv['patient_id']);

    $db->beginTransaction();
    $actorId = (int) $user['id'];
    $oldStatus = (string) ($inv['status'] ?? 'ordered');

    if ($action === 'collect_sample' || $action === 'reject_sample') {
        requirePermission('collect_investigation_samples');
        $reject = $action === 'reject_sample';
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($reject && $reason === '') throw new InvalidArgumentException('Rejection reason is required.');
        $sampleType = trim((string) ($input['sample_type'] ?? $inv['instructions'] ?? ''));
        $status = $reject ? 'rejected' : 'collected';
        $db->prepare("
            INSERT INTO investigation_samples
                (investigation_id, sample_type, collection_status, collected_at, collected_by,
                 sample_reference, condition_note, rejection_reason)
            VALUES
                (:investigation_id, :sample_type, :status, :collected_at, :collected_by,
                 :sample_reference, :condition_note, :rejection_reason)
        ")->execute([
            ':investigation_id' => $id,
            ':sample_type' => $sampleType ?: null,
            ':status' => $status,
            ':collected_at' => $reject ? null : ($input['collected_at'] ?? date('Y-m-d H:i:s')),
            ':collected_by' => $reject ? null : $actorId,
            ':sample_reference' => trim((string) ($input['sample_reference'] ?? '')) ?: null,
            ':condition_note' => trim((string) ($input['condition_note'] ?? '')) ?: null,
            ':rejection_reason' => $reject ? $reason : null,
        ]);
        $newStatus = $reject ? 'sample_rejected' : 'sample_collected';
        $db->prepare('UPDATE investigations SET status=:status, updated_at=NOW() WHERE id=:id')
            ->execute([':status' => $newStatus, ':id' => $id]);
    } elseif ($action === 'verify') {
        requirePermission('verify_investigation_results');
        $enteredBy = (int) ($inv['result_entered_by'] ?? 0);
        if ($enteredBy === $actorId) {
            throw new InvalidArgumentException('The person who entered the result cannot verify it.');
        }
        $db->prepare("
            UPDATE investigation_results
            SET verification_status='verified', verified_by=:actor, verified_at=NOW()
            WHERE investigation_id=:id
        ")->execute([':actor' => $actorId, ':id' => $id]);
        $db->prepare("
            UPDATE investigation_result_versions
            SET verification_status='verified', verified_by=:actor, verified_at=NOW()
            WHERE investigation_id=:id
        ")->execute([':actor' => $actorId, ':id' => $id]);
        $db->prepare("
            UPDATE investigations
            SET status='verified', verified_by=:actor, verified_at=NOW(), updated_at=NOW()
            WHERE id=:id
        ")->execute([':actor' => $actorId, ':id' => $id]);
        $newStatus = 'verified';
    } elseif ($action === 'release') {
        requirePermission('release_investigation_results');
        $check = $db->prepare("
            SELECT COUNT(*) FROM investigation_results
            WHERE investigation_id=:id
              AND verification_status='verified'
        ");
        $check->execute([':id' => $id]);
        $verifiedCount = (int) $check->fetchColumn();
        if ($verifiedCount < 1) throw new InvalidArgumentException('Only verified results may be released.');
        $db->prepare("
            UPDATE investigation_results
            SET released_at=NOW(), released_by=:actor
            WHERE investigation_id=:id
        ")->execute([':actor' => $actorId, ':id' => $id]);
        $db->prepare("
            UPDATE investigation_result_versions
            SET released_at=NOW()
            WHERE investigation_id=:id
        ")->execute([':id' => $id]);
        $db->prepare("
            UPDATE investigations
            SET status='released', released_at=NOW(), released_by=:actor, updated_at=NOW()
            WHERE id=:id
        ")->execute([':actor' => $actorId, ':id' => $id]);
        $newStatus = 'released';
    } elseif ($action === 'cancel') {
        requirePermission('cancel_investigation_orders');
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($reason === '') throw new InvalidArgumentException('Cancellation reason is required.');
        if ($oldStatus === 'cancelled') throw new InvalidArgumentException('Investigation is already cancelled.');
        $db->prepare("
            UPDATE investigations
            SET status='cancelled', cancelled_at=NOW(), cancelled_by=:actor,
                cancellation_reason=:reason, updated_at=NOW()
            WHERE id=:id
        ")->execute([':actor' => $actorId, ':reason' => $reason, ':id' => $id]);
        $newStatus = 'cancelled';
    } else {
        throw new InvalidArgumentException('Unsupported investigation action.');
    }

    $db->prepare("
        INSERT INTO investigation_events
            (investigation_id, actor_user_id, action, previous_status, new_status, reason, metadata)
        VALUES (:investigation_id, :actor, :action, :previous_status, :new_status, :reason, :metadata)
    ")->execute([
        ':investigation_id' => $id,
        ':actor' => $actorId,
        ':action' => $action,
        ':previous_status' => $oldStatus,
        ':new_status' => $newStatus,
        ':reason' => isset($reason) ? $reason : null,
        ':metadata' => json_encode(array_intersect_key($input, array_flip(['sample_reference', 'condition_note'])), JSON_UNESCAPED_UNICODE),
    ]);
    logAudit($actorId, (int) $inv['patient_id'], $action, 'investigation', $id, null, ['previous_status' => $oldStatus, 'new_status' => $newStatus]);
    $db->commit();
    successResponse(['id' => $id, 'status' => $newStatus], 'Investigation action completed');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 400);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('investigation action: ' . $e->getMessage());
    errorResponse('Unable to process investigation action.', 500);
}
