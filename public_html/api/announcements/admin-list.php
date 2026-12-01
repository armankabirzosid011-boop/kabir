<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
announcementAdmin();

try {
    $stmt = Database::getInstance()->query(
        'SELECT * FROM homepage_announcements '
        . 'ORDER BY display_order ASC, priority DESC, id DESC'
    );
    successResponse(['announcements' => $stmt->fetchAll(PDO::FETCH_ASSOC)], 'Announcements retrieved');
} catch (Throwable $e) {
    error_log('Announcement admin list error: ' . $e->getMessage());
    errorResponse('Could not load announcements.', 500);
}
