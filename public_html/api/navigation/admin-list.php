<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('GET');

$user = navigationRequireAdmin();

try {
    $db = Database::getInstance();
    $sections = $db->query(
        'SELECT id, section_key, section_label, section_order, is_active, is_system
         FROM app_navigation_sections
         ORDER BY section_order ASC, id ASC'
    )->fetchAll();
    $items = $db->query(
        'SELECT id, menu_key, label, route_path, icon_key, section_id, sort_order,
                required_permission, is_active, is_system
         FROM app_navigation_items
         ORDER BY section_id ASC, sort_order ASC, id ASC'
    )->fetchAll();
    $permissions = $db->query(
        'SELECT key_name, module_name, description
         FROM admin_permissions
         WHERE is_active=1
         ORDER BY module_name ASC, key_name ASC'
    )->fetchAll();
    $audit = $db->query(
        'SELECT id, actor_user_id, action, menu_id, old_values, new_values, created_at
         FROM app_navigation_audit
         ORDER BY created_at DESC, id DESC
         LIMIT 200'
    )->fetchAll();

    successResponse([
        'sections' => $sections,
        'items' => $items,
        'approved_routes' => NAVIGATION_APPROVED_ROUTES,
        'approved_icons' => NAVIGATION_ICON_WHITELIST,
        'permissions' => $permissions,
        'audit' => $audit,
    ], 'Navigation configuration loaded');
} catch (Throwable $e) {
    error_log('navigation/admin-list.php: ' . $e->getMessage());
    errorResponse('Unable to load navigation configuration.', 500);
}
