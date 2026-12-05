<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('GET');

$user = requireAuth();

try {
    $db = Database::getInstance();
    $stmt = $db->query(
        'SELECT s.id AS section_id, s.section_key AS `key`, s.section_label AS label,
                s.section_order,
                i.id AS item_id, i.menu_key AS item_key, i.label AS item_label,
                i.route_path, i.icon_key, i.sort_order, i.required_permission
         FROM app_navigation_sections s
         JOIN app_navigation_items i ON i.section_id = s.id
         WHERE s.is_active = 1 AND i.is_active = 1
         ORDER BY s.section_order ASC, s.id ASC, i.sort_order ASC, i.id ASC'
    );

    $sections = [];
    foreach ($stmt->fetchAll() as $row) {
        if (!navigationPermissionMatches($user, $row['required_permission'])) {
            continue;
        }
        $sectionKey = (string) $row['key'];
        if (!isset($sections[$sectionKey])) {
            $sections[$sectionKey] = [
                'key' => $sectionKey,
                'label' => (string) $row['label'],
                'items' => [],
            ];
        }
        $sections[$sectionKey]['items'][] = [
            'key' => (string) $row['item_key'],
            'label' => (string) $row['item_label'],
            'route' => (string) $row['route_path'],
            'icon' => in_array((string) $row['icon_key'], NAVIGATION_ICON_WHITELIST, true)
                ? (string) $row['icon_key']
                : 'layout-dashboard',
        ];
    }

    successResponse([
        'sections' => array_values(array_filter($sections, static fn(array $section): bool => !empty($section['items']))),
    ], 'Navigation loaded');
} catch (Throwable $e) {
    error_log('navigation/my-menu.php: ' . $e->getMessage());
    errorResponse('Navigation configuration is unavailable.', 500);
}
