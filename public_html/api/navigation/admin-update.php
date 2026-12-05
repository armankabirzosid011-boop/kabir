<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('POST');

$user = navigationRequireAdmin();
$input = getJsonInput();
$missing = validateRequired($input, ['id']);
if ($missing) {
    errorResponse('Missing required fields', 422, ['missing_fields' => $missing]);
}
$menuId = (int) $input['id'];
if ($menuId <= 0) {
    errorResponse('Invalid menu item.', 422);
}

try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM app_navigation_items WHERE id=:id');
    $stmt->execute([':id' => $menuId]);
    $old = $stmt->fetch();
    if (!$old) {
        errorResponse('Navigation item not found.', 404);
    }

    $label = array_key_exists('label', $input) ? trim((string) $input['label']) : (string) $old['label'];
    $icon = array_key_exists('icon_key', $input) ? trim((string) $input['icon_key']) : (string) $old['icon_key'];
    $sectionId = array_key_exists('section_id', $input) ? (int) $input['section_id'] : (int) $old['section_id'];
    $sortOrder = array_key_exists('sort_order', $input) ? max(0, (int) $input['sort_order']) : (int) $old['sort_order'];
    $requiredPermission = array_key_exists('required_permission', $input)
        ? trim((string) $input['required_permission'])
        : (string) ($old['required_permission'] ?? '');
    $isActive = array_key_exists('is_active', $input) ? (!empty($input['is_active']) ? 1 : 0) : (int) $old['is_active'];

    if ($label === '' || strlen($label) > 100) {
        errorResponse('Invalid menu label.', 422);
    }
    if (!in_array($icon, NAVIGATION_ICON_WHITELIST, true)) {
        errorResponse('Icon is not in the approved icon whitelist.', 422);
    }
    $section = $db->prepare('SELECT id FROM app_navigation_sections WHERE id=:id');
    $section->execute([':id' => $sectionId]);
    if (!$section->fetchColumn()) {
        errorResponse('Invalid navigation section.', 422);
    }

    if ((int) $old['is_system'] === 1) {
        if (array_key_exists('route_path', $input) && (string) $input['route_path'] !== (string) $old['route_path']) {
            errorResponse('System navigation routes cannot be changed.', 403);
        }
        if (array_key_exists('menu_key', $input) && (string) $input['menu_key'] !== (string) $old['menu_key']) {
            errorResponse('System navigation identifiers cannot be changed.', 403);
        }
    }

    $db->beginTransaction();
    $update = $db->prepare(
        'UPDATE app_navigation_items
         SET label=:label, icon_key=:icon_key, section_id=:section_id, sort_order=:sort_order,
             required_permission=:required_permission, is_active=:is_active, updated_at=CURRENT_TIMESTAMP
         WHERE id=:id'
    );
    $update->execute([
        ':label' => $label,
        ':icon_key' => $icon,
        ':section_id' => $sectionId,
        ':sort_order' => $sortOrder,
        ':required_permission' => $requiredPermission === '' ? null : $requiredPermission,
        ':is_active' => $isActive,
        ':id' => $menuId,
    ]);
    navigationAudit($db, $user, 'update', $menuId, $old, [
        'label' => $label, 'icon_key' => $icon, 'section_id' => $sectionId,
        'sort_order' => $sortOrder, 'required_permission' => $requiredPermission,
        'is_active' => $isActive,
    ]);
    $db->commit();

    successResponse(['id' => $menuId], 'Navigation item updated');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('navigation/admin-update.php: ' . $e->getMessage());
    errorResponse('Unable to update navigation item.', 500);
}
