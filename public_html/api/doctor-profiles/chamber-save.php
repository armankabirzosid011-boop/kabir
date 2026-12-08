<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$admin = doctorProfileAdmin();
doctorProfileRequire($admin, 'edit_doctor_profiles');
requireCsrfToken();
$input = getJsonInput();
$doctorId = (int) ($input['doctor_profile_id'] ?? 0);
if ($doctorId < 1) errorResponse('Doctor profile is required.', 422);

try {
    $db = Database::getInstance();
    $profile = $db->prepare('SELECT id FROM doctor_profiles WHERE id=:id');
    $profile->execute([':id' => $doctorId]);
    if (!$profile->fetch()) errorResponse('Doctor profile not found.', 404);

    $id = (int) ($input['id'] ?? 0);
    $fields = [
        'name_en' => trim((string) ($input['name_en'] ?? '')),
        'name_bn' => trim((string) ($input['name_bn'] ?? '')),
        'address_en' => trim((string) ($input['address_en'] ?? '')),
        'address_bn' => trim((string) ($input['address_bn'] ?? '')),
        'phone' => trim((string) ($input['phone'] ?? '')),
        'emergency_phone' => trim((string) ($input['emergency_phone'] ?? '')),
        'visiting_days' => trim((string) ($input['visiting_days'] ?? '')),
        'opens_at' => trim((string) ($input['opens_at'] ?? '')) ?: null,
        'closes_at' => trim((string) ($input['closes_at'] ?? '')) ?: null,
        'latitude' => is_numeric($input['latitude'] ?? null) ? (float) $input['latitude'] : null,
        'longitude' => is_numeric($input['longitude'] ?? null) ? (float) $input['longitude'] : null,
        'google_maps_url' => trim((string) ($input['google_maps_url'] ?? '')),
        'appointment_instructions' => trim((string) ($input['appointment_instructions'] ?? '')),
        'appointment_instructions_bn' => trim((string) ($input['appointment_instructions_bn'] ?? '')),
        'is_active' => (int) filter_var($input['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
        'display_order' => (int) ($input['display_order'] ?? 0),
    ];

    $db->beginTransaction();
    if ($id > 0) {
        $oldStmt = $db->prepare('SELECT * FROM doctor_chambers WHERE id=:id AND doctor_profile_id=:doctor_id FOR UPDATE');
        $oldStmt->execute([':id' => $id, ':doctor_id' => $doctorId]);
        $old = $oldStmt->fetch(PDO::FETCH_ASSOC);
        if (!$old) errorResponse('Chamber not found.', 404);
        $set = [];
        $params = [':id' => $id, ':doctor_id' => $doctorId, ':user_id' => (int) $admin['id']];
        foreach ($fields as $key => $value) {
            $set[] = "$key=:$key";
            $params[":$key"] = $value ?: null;
        }
        $set[] = 'updated_by=:user_id';
        $db->prepare('UPDATE doctor_chambers SET ' . implode(',', $set) . ' WHERE id=:id AND doctor_profile_id=:doctor_id')
            ->execute($params);
        logAudit((int) $admin['id'], null, 'edit', 'doctor_chamber', $id, $old, $fields);
    } else {
        $columns = array_keys($fields);
        $placeholders = array_map(static fn(string $key): string => ':' . $key, $columns);
        $params = array_combine(
            array_map(static fn(string $key): string => ':' . $key, $columns),
            array_map(static fn(string $key): mixed => $fields[$key] ?: null, $columns)
        );
        $params[':doctor_profile_id'] = $doctorId;
        $params[':user_id'] = (int) $admin['id'];
        $db->prepare(
            'INSERT INTO doctor_chambers
                (doctor_profile_id,' . implode(',', $columns) . ',created_by,updated_by)
             VALUES
                (:doctor_profile_id,' . implode(',', $placeholders) . ',:user_id,:user_id)'
        )->execute($params);
        $id = (int) $db->lastInsertId();
        logAudit((int) $admin['id'], null, 'create', 'doctor_chamber', $id, null, $fields);
    }
    $db->commit();
    successResponse(['id' => $id], 'Doctor chamber saved');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Doctor chamber save failed: ' . $e->getMessage());
    errorResponse('Could not save doctor chamber.', 500);
}
