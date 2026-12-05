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
$result = $input['result'] ?? $input['result_value'] ?? null;
if (!$result) errorResponse('Result is required', 400);
try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM investigations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) errorResponse('Investigation not found', 404);
    requirePatientScope($user, (int) $existing['patient_id']);
    requirePermission('enter_investigation_results');
    if ((string) ($existing['status'] ?? '') === 'released') {
        errorResponse('Released results cannot be silently overwritten. Submit a correction through the audit workflow.', 409);
    }
    $db->beginTransaction();
    $actorId = (int) $user['id'];
    $versionStmt = $db->prepare("
        INSERT INTO investigation_result_versions
            (investigation_id, parameter_name, result_value, unit, reference_range, narrative,
             entered_by, entered_at, verification_status, attachment_url, attachment_name, version_number)
        VALUES
            (:investigation_id, :parameter_name, :result_value, :unit, :reference_range, :narrative,
             :entered_by, NOW(), 'unverified', :attachment_url, :attachment_name,
             COALESCE((SELECT next_version FROM (
                 SELECT COALESCE(MAX(version_number), 0) + 1 AS next_version
                 FROM investigation_result_versions WHERE investigation_id=:investigation_id_version
             ) AS version_lookup), 1))
    ");
    $versionStmt->execute([
        ':investigation_id' => $id,
        ':investigation_id_version' => $id,
        ':parameter_name' => $input['parameter_name'] ?? null,
        ':result_value' => (string) $result,
        ':unit' => $input['unit'] ?? null,
        ':reference_range' => $input['reference_range'] ?? null,
        ':narrative' => $input['narrative'] ?? null,
        ':entered_by' => $actorId,
        ':attachment_url' => $input['attachment_url'] ?? null,
        ':attachment_name' => $input['attachment_name'] ?? null,
    ]);

    $stmt = $db->prepare("
        UPDATE investigations
        SET result=:result, result_date=:result_date, status='result_entered',
            result_entered_by=:entered_by, result_entered_at=NOW(), updated_at=NOW()
        WHERE id=:id
    ");
    $stmt->execute([
        ':result' => (string) $result,
        ':result_date' => $input['result_date'] ?? date('Y-m-d H:i:s'),
        ':entered_by' => $actorId,
        ':id' => $id,
    ]);

    $resultCheck = $db->prepare('SELECT id FROM investigation_results WHERE investigation_id=:id');
    $resultCheck->execute([':id' => $id]);
    if ($resultCheck->fetch()) {
        $db->prepare("
            UPDATE investigation_results
            SET result_value=:result_value, unit=:unit, reference_range=:reference_range,
                narrative=:narrative, entered_by=:entered_by, entered_at=NOW(),
                verification_status='unverified', verified_by=NULL, verified_at=NULL,
                released_at=NULL, released_by=NULL, attachment_url=:attachment_url,
                attachment_name=:attachment_name, recorded_at=NOW()
            WHERE investigation_id=:id
        ")->execute([
            ':result_value' => (string) $result,
            ':unit' => $input['unit'] ?? null,
            ':reference_range' => $input['reference_range'] ?? null,
            ':narrative' => $input['narrative'] ?? null,
            ':entered_by' => $actorId,
            ':attachment_url' => $input['attachment_url'] ?? null,
            ':attachment_name' => $input['attachment_name'] ?? null,
            ':id' => $id,
        ]);
    } else {
        $db->prepare("
            INSERT INTO investigation_results
                (investigation_id, parameter_name, result_value, unit, reference_range,
                 narrative, entered_by, entered_at, verification_status,
                 attachment_url, attachment_name, recorded_at)
            VALUES
                (:investigation_id, :parameter_name, :result_value, :unit, :reference_range,
                 :narrative, :entered_by, NOW(), 'unverified',
                 :attachment_url, :attachment_name, NOW())
        ")->execute([
            ':investigation_id' => $id,
            ':parameter_name' => $input['parameter_name'] ?? null,
            ':result_value' => (string) $result,
            ':unit' => $input['unit'] ?? null,
            ':reference_range' => $input['reference_range'] ?? null,
            ':narrative' => $input['narrative'] ?? null,
            ':entered_by' => $actorId,
            ':attachment_url' => $input['attachment_url'] ?? null,
            ':attachment_name' => $input['attachment_name'] ?? null,
        ]);
    }
    $db->prepare("
        INSERT INTO investigation_events
            (investigation_id, actor_user_id, action, previous_status, new_status, metadata)
        VALUES (:investigation_id, :actor, 'result_entered',
                :previous_status, 'result_entered', :metadata)
    ")->execute([
        ':investigation_id' => $id,
        ':actor' => $actorId,
        ':previous_status' => (string) ($existing['status'] ?? 'ordered'),
        ':metadata' => json_encode(['contains_attachment' => isset($input['attachment_url'])]),
    ]);
    $fetchStmt = $db->prepare('SELECT * FROM investigations WHERE id = :id');
    $fetchStmt->execute([':id' => $id]);
    $updated = $fetchStmt->fetch();
    logAudit($user['id'], $existing['patient_id'], 'update', 'investigation', $id, $existing, $updated);
    $db->commit();
    successResponse($updated, 'Investigation result updated successfully');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Update investigation result error: ' . $e->getMessage());
    errorResponse('Failed to update investigation result', 500);
}
