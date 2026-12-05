<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();
$missing = validateRequired($input, ['ward_round_id', 'reason']);
if ($missing) {
    errorResponse('Missing required fields.', 422, ['missing_fields' => $missing]);
}
$roundId = (int) $input['ward_round_id'];
$reason = trim((string) $input['reason']);
if ($reason === '' || strlen($reason) > 10000) {
    errorResponse('Provide a valid amendment reason.', 422);
}
wardRoundRequireFinalize($user);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $stmt = $db->prepare('SELECT * FROM ward_rounds WHERE id=:id FOR UPDATE');
    $stmt->execute([':id' => $roundId]);
    $round = $stmt->fetch();
    if (!$round) {
        errorResponse('Ward Round record not found.', 404);
    }
    requirePatientScope($user, (int) $round['patient_id']);
    $amendedContent = json_encode($round, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $insert = $db->prepare(
        'INSERT INTO ward_round_amendments
         (ward_round_id, amendment, amended_content, amended_by)
         VALUES (:ward_round_id, :amendment, :amended_content, :amended_by)'
    );
    $insert->execute([
        ':ward_round_id' => $roundId,
        ':amendment' => $reason,
        ':amended_content' => $amendedContent,
        ':amended_by' => (int) $user['id'],
    ]);
    $amendmentId = (int) $db->lastInsertId();

    $fields = [
        'general_condition', 'subjective', 'examination', 'progress',
        'assessment', 'treatment_plan', 'investigation_recommendations',
        'follow_up_plan', 'additional_instructions',
    ];
    $updates = [];
    $params = [':id' => $roundId, ':updated_by' => (int) $user['id']];
    foreach ($fields as $field) {
        if (array_key_exists($field, $input)) {
            $value = trim((string) $input[$field]);
            $updates[] = $field . '=:' . $field;
            $params[':' . $field] = $value === '' ? null : $value;
        }
    }
    if ($updates) {
        $update = $db->prepare(
            'UPDATE ward_rounds SET ' . implode(', ', $updates)
            . ', updated_by=:updated_by, updated_at=CURRENT_TIMESTAMP WHERE id=:id'
        );
        $update->execute($params);
    }
    logAudit((int) $user['id'], (int) $round['patient_id'], 'amend', 'ward_round', $roundId, null, [
        'amendment_id' => $amendmentId,
        'reason' => $reason,
    ]);
    $db->commit();
    successResponse(['id' => $amendmentId], 'Ward Round amendment recorded');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('ward-round/amend.php: ' . $e->getMessage());
    errorResponse('Unable to record Ward Round amendment.', 500);
}
