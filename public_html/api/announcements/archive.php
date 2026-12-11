<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$user = announcementAdmin();
requireCsrfToken();
$input = getJsonInput();
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id < 1) errorResponse('Invalid announcement ID.', 422);

try {
    $db = Database::getInstance();
    $exists = $db->prepare('SELECT id FROM homepage_announcements WHERE id = :id');
    $exists->execute([':id' => $id]);
    if (!$exists->fetchColumn()) errorResponse('Announcement not found.', 404);
    $stmt = $db->prepare(
        "UPDATE homepage_announcements
         SET status = 'archived', is_enabled = 0, is_published = 0,
             published_at = NULL, updated_by = :user_id
         WHERE id = :id"
    );
    $stmt->execute([':user_id' => announcementUserId($user), ':id' => $id]);
    logAudit(announcementUserId($user), null, 'archive', 'homepage_announcement', $id, null, ['status' => 'archived']);
    successResponse(['id' => $id, 'status' => 'archived'], 'Announcement archived');
} catch (Throwable $e) {
    error_log('Announcement archive error: ' . $e->getMessage());
    errorResponse('Could not archive announcement.', 500);
}
