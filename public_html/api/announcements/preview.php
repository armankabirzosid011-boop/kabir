<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
announcementAdmin();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) errorResponse('Invalid announcement ID.', 422);

try {
    $stmt = Database::getInstance()->prepare('SELECT * FROM homepage_announcements WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $announcement = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$announcement) errorResponse('Announcement not found.', 404);
    successResponse(['announcement' => $announcement], 'Announcement preview retrieved');
} catch (Throwable $e) {
    error_log('Announcement preview error: ' . $e->getMessage());
    errorResponse('Could not load announcement preview.', 500);
}
