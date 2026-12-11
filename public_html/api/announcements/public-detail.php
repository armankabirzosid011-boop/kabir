<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) errorResponse('Invalid announcement ID.', 422);

try {
    $stmt = Database::getInstance()->prepare(
        'SELECT id, title_en, title_bn, message_en, message_bn, image_path, announcement_type, '
        . 'display_style, button_text_en, button_text_bn, button_url, priority, display_order, '
        . 'dismissal_mode, dismissal_duration, expires_at, status, published_at '
        . 'FROM homepage_announcements '
        . 'WHERE id = :id AND is_enabled = 1 AND is_published = 1 AND status = \'published\' '
        . 'AND (start_at IS NULL OR start_at <= NOW()) '
        . 'AND (expires_at IS NULL OR expires_at > NOW())'
    );
    $stmt->execute([':id' => $id]);
    $announcement = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$announcement) errorResponse('Announcement not found.', 404);
    successResponse(['announcement' => $announcement], 'Announcement retrieved');
} catch (Throwable $e) {
    error_log('Public announcement detail error: ' . $e->getMessage());
    errorResponse('Could not load announcement.', 500);
}
