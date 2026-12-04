<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$admin = doctorProfileAdmin();
doctorProfileRequire($admin, 'delete_doctor_profiles');
requireCsrfToken();
$input = getJsonInput();
$id = (int) ($input['id'] ?? 0);
if ($id < 1 || ($input['confirm'] ?? false) !== true) {
    errorResponse('Permanent deletion requires explicit confirmation.', 422);
}
try {
    $db = Database::getInstance();
    $find = $db->prepare('SELECT * FROM doctor_profiles WHERE id=:id');
    $find->execute([':id' => $id]);
    $profile = $find->fetch(PDO::FETCH_ASSOC);
    if (!$profile) errorResponse('Doctor profile not found.', 404);

    $relationships = [];
    $checks = [
        'appointments' => 'SELECT COUNT(*) FROM appointments WHERE doctor_id=:id',
    ];
    foreach ($checks as $label => $sql) {
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $count = (int) $stmt->fetchColumn();
        if ($count > 0) $relationships[$label] = $count;
    }
    if ($relationships !== []) {
        errorResponse('Permanent deletion is blocked by historical relationships.', 409, ['relationships' => $relationships]);
    }

    $db->beginTransaction();
    $delete = $db->prepare('DELETE FROM doctor_profiles WHERE id=:id');
    $delete->execute([':id' => $id]);
    logAudit((int) $admin['id'], null, 'permanent_delete', 'doctor_profile', $id, $profile, null);
    $db->commit();
    successResponse(['id' => $id], 'Doctor profile permanently deleted');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Doctor profile permanent delete failed: ' . $e->getMessage());
    errorResponse('Could not permanently delete the doctor profile.', 500);
}
