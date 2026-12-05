<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
if (!hasPermission($user, 'correct_vitals') && !hasPermission($user, 'verify_vitals')) {
    errorResponse('Access denied. You cannot correct patient vitals.', 403);
}
$input = getJsonInput();
$id = (int) ($input['id'] ?? 0);
$action = strtolower(trim((string) ($input['action'] ?? '')));
if (!$id || !in_array($action, ['correct', 'invalidate'], true)) errorResponse('Valid vital ID and action are required.', 422);
$reason = trim((string) ($input['reason'] ?? ''));
if ($reason === '') errorResponse('A correction or invalidation reason is required.', 422);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $stmt = $db->prepare('SELECT * FROM vital_signs WHERE id=:id');
    $stmt->execute([':id' => $id]);
    $vital = $stmt->fetch();
    if (!$vital) throw new InvalidArgumentException('Vital record not found.');
    requirePatientScope($user, (int) $vital['patient_id']);

    $original = json_encode($vital, JSON_UNESCAPED_UNICODE);
    if ($action === 'invalidate') {
        $db->prepare("
            UPDATE vital_signs
            SET status='invalidated', corrected_by=:actor, corrected_at=NOW(),
                correction_reason=:reason, original_values=:original,
                updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':actor' => (int) $user['id'],
            ':reason' => $reason,
            ':original' => $original,
            ':id' => $id,
        ]);
    } else {
        $allowed = [
            'blood_pressure_systolic', 'blood_pressure_diastolic', 'pulse',
            'temperature', 'oxygen_saturation', 'respiratory_rate', 'weight', 'height',
            'recorded_at',
        ];
        $updates = [];
        $params = [':id' => $id, ':actor' => (int) $user['id'], ':reason' => $reason, ':original' => $original];
        foreach ($allowed as $column) {
            if (array_key_exists($column, $input)) {
                $value = $input[$column];
                if ($value === null || $value === '') $value = null;
                if ($column !== 'recorded_at' && $value !== null && !is_numeric($value)) {
                    throw new InvalidArgumentException("$column must be numeric.");
                }
                $updates[] = "$column = :$column";
                $params[":$column"] = $column === 'recorded_at' && $value !== null
                    ? date('Y-m-d H:i:s', strtotime((string) $value) ?: time())
                    : $value;
            }
        }
        if (!$updates) throw new InvalidArgumentException('No correction values supplied.');
        $updates[] = "status='valid'";
        $updates[] = 'corrected_by=:actor';
        $updates[] = 'corrected_at=NOW()';
        $updates[] = 'correction_reason=:reason';
        $updates[] = 'original_values=:original';
        $updates[] = 'updated_at=NOW()';
        $db->prepare("UPDATE vital_signs SET " . implode(', ', $updates) . ' WHERE id=:id')
            ->execute($params);
    }
    logAudit((int) $user['id'], (int) $vital['patient_id'], 'vital_' . $action, 'vital_sign', $id, null, ['reason' => $reason]);
    $db->commit();
    successResponse(['id' => $id, 'status' => $action === 'invalidate' ? 'invalidated' : 'valid'], 'Vital record updated');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Vital action error: ' . $e->getMessage());
    errorResponse('Unable to update vital record.', 500);
}
