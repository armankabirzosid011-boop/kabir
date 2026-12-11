<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');

try {
    $stmt = Database::getInstance()->prepare(
        'SELECT id, title_en, title_bn, message_en, message_bn, image_path, announcement_type, '
        . 'display_style, button_text_en, button_text_bn, button_url, priority, display_order, '
        . 'dismissal_mode, dismissal_duration, expires_at, status, published_at '
        . 'FROM homepage_announcements '
        . 'WHERE is_enabled = 1 AND is_published = 1 AND status = \'published\' '
        . 'AND (start_at IS NULL OR start_at <= NOW()) '
        . 'AND (expires_at IS NULL OR expires_at > NOW()) '
        . 'ORDER BY priority DESC, display_order ASC, id ASC'
    );
    $stmt->execute();
    successResponse(['announcements' => $stmt->fetchAll(PDO::FETCH_ASSOC)], 'Announcements retrieved');
} catch (Throwable $e) {
    error_log('Public announcements error: ' . $e->getMessage());
    errorResponse('Could not load announcements.', 500);
}
