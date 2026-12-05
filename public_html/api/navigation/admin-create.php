<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('POST');

$user = navigationRequireAdmin();
$input = getJsonInput();
$required = ['menu_key', 'label', 'route_path', 'icon_key', 'section_id'];
$missing = validateRequired($input, $required);
if ($missing) {
    errorResponse('Missing required fields', 422, ['missing_fields' => $missing]);
}

$menuKey = trim((string) $input['menu_key']);
$label = trim((string) $input['label']);
$route = trim((string) $input['route_path']);
$icon = trim((string) $input['icon_key']);
$sectionId = (int) $input['section_id'];
$sortOrder = max(0, (int) ($input['sort_order'] ?? 0));
$requiredPermission = trim((string) ($input['required_permission'] ?? ''));
$isActive = !empty($input['is_active']) ? 1 : 0;

if (!preg_match('/^[a-z][a-z0-9_]*$/', $menuKey) || strlen($menuKey) > 64) {
    errorResponse('Invalid menu key.', 422);
}
if ($label === '' || strlen($label) > 100) {
    errorResponse('Invalid menu label.', 422);
}
if (!in_array($route, NAVIGATION_APPROVED_ROUTES, true)) {
    errorResponse('Route is not in the approved route registry.', 422);
}
if (!in_array($icon, NAVIGATION_ICON_WHITELIST, true)) {
    errorResponse('Icon is not in the approved icon whitelist.', 422);
}

try {
    $db = Database::getInstance();
    $section = $db->prepare('SELECT id FROM app_navigation_sections WHERE id=:id AND is_active=1');
    $section->execute([':id' => $sectionId]);
    if (!$section->fetchColumn()) {
        errorResponse('Invalid navigation section.', 422);
    }

    $db->beginTransaction();
    $stmt = $db->prepare(
        'INSERT INTO app_navigation_items
         (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
         VALUES (:menu_key, :label, :route_path, :icon_key, :section_id, :sort_order, :required_permission, :is_active, 0)'
    );
    $stmt->execute([
        ':menu_key' => $menuKey,
        ':label' => $label,
        ':route_path' => $route,
        ':icon_key' => $icon,
        ':section_id' => $sectionId,
        ':sort_order' => $sortOrder,
        ':required_permission' => $requiredPermission === '' ? null : $requiredPermission,
        ':is_active' => $isActive,
    ]);
    $menuId = (int) $db->lastInsertId();
    navigationAudit($db, $user, 'create', $menuId, [], [
        'menu_key' => $menuKey, 'label' => $label, 'route_path' => $route,
        'icon_key' => $icon, 'section_id' => $sectionId, 'sort_order' => $sortOrder,
        'required_permission' => $requiredPermission, 'is_active' => $isActive,
    ]);
    $db->commit();

    successResponse(['id' => $menuId], 'Navigation item created');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('navigation/admin-create.php: ' . $e->getMessage());
    errorResponse('Unable to create navigation item.', 500);
}
