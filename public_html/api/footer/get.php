<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');

$admin = getParam('admin', '0') === '1';
if ($admin) {
    footerAdmin();
}

try {
    $db = Database::getInstance();
    $config = $db->query('SELECT * FROM footer_config ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    if (!$config) {
        $db->exec('INSERT INTO footer_config () VALUES ()');
        $config = $db->query('SELECT * FROM footer_config ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    }
    if (!$admin) {
        if ((int) ($config['is_published'] ?? 0) !== 1) $config = [];
        if ($config) {
            $published = $config['published_json'] ? json_decode($config['published_json'], true) : null;
            if (is_array($published)) $config = array_merge($config, $published);
        }
    }
    $social = $db->query(
        'SELECT stable_id AS id, platform, label, url, display_order, is_enabled '
        . 'FROM footer_social_links '
        . ($admin ? '' : 'WHERE is_enabled = 1 ')
        . 'ORDER BY display_order ASC, id ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
    $quick = $db->query(
        'SELECT stable_id AS id, label_en, label_bn, url, target, display_order, is_enabled '
        . 'FROM footer_quick_links '
        . ($admin ? '' : 'WHERE is_enabled = 1 ')
        . 'ORDER BY display_order ASC, id ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
    $hours = $db->query(
        'SELECT day_name, opens_at, closes_at, is_closed, display_order '
        . 'FROM footer_opening_hours ORDER BY display_order ASC, id ASC'
    )->fetchAll(PDO::FETCH_ASSOC);

    if (!$admin && !$config) successResponse(['config' => null, 'social_links' => [], 'quick_links' => [], 'opening_hours' => []], 'Footer not published');
    successResponse([
        'config' => $config,
        'social_links' => $social,
        'quick_links' => $quick,
        'opening_hours' => $hours,
    ], 'Footer retrieved');
} catch (Throwable $e) {
    error_log('Footer get error: ' . $e->getMessage());
    errorResponse('Could not load footer configuration.', 500);
}
