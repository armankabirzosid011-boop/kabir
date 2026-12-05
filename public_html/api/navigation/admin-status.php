<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('POST');

$user = navigationRequireAdmin();
$input = getJsonInput();
$missing = validateRequired($input, ['id', 'is_active']);
if ($missing) {
    errorResponse('Missing required fields', 422, ['missing_fields' => $missing]);
}

$menuId = (int) $input['id'];
$isActive = (int) ((bool) $input['is_active']);

try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT id, menu_key, is_active, is_system FROM app_navigation_items WHERE id=:id');
    $stmt->execute([':id' => $menuId]);
    $old = $stmt->fetch();
    if (!$old) {
        errorResponse('Navigation item not found.', 404);
    }

    if ($isActive === 0 && (int) $old['is_system'] === 1 && in_array((string) $old['menu_key'], ['dashboard', 'patients', 'appointments'], true)) {
        errorResponse('Essential system navigation cannot be disabled.', 403);
    }

    $db->beginTransaction();
    $update = $db->prepare('UPDATE app_navigation_items SET is_active=:is_active WHERE id=:id');
    $update->execute([':is_active' => $isActive, ':id' => $menuId]);
    navigationAudit($db, $user, 'status', $menuId, ['is_active' => (int) $old['is_active']], ['is_active' => $isActive]);
    $db->commit();
    successResponse(['id' => $menuId, 'is_active' => $isActive], 'Navigation status updated');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('navigation/admin-status.php: ' . $e->getMessage());
    errorResponse('Unable to update navigation status.', 500);
}
