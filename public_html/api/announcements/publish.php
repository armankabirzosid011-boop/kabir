<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$user = announcementAdmin();
requireCsrfToken();
$input = getJsonInput();
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
$published = filter_var($input['is_published'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
if ($id === false || $id < 1 || $published === null) errorResponse('Invalid publish request.', 422);

try {
    $db = Database::getInstance();
    $stmt = $db->prepare('UPDATE homepage_announcements SET is_published = :published, updated_by = :user_id WHERE id = :id');
    $stmt->execute([':published' => $published ? 1 : 0, ':user_id' => announcementUserId($user), ':id' => $id]);
    if ($stmt->rowCount() === 0) {
        $exists = $db->prepare('SELECT 1 FROM homepage_announcements WHERE id = :id');
        $exists->execute([':id' => $id]);
        if (!$exists->fetchColumn()) errorResponse('Announcement not found.', 404);
    }
    logAudit(announcementUserId($user), null, $published ? 'publish' : 'unpublish', 'homepage_announcement', $id, null, ['is_published' => $published ? 1 : 0]);
    successResponse(['id' => $id, 'is_published' => $published ? 1 : 0], $published ? 'Announcement published' : 'Announcement unpublished');
} catch (Throwable $e) {
    error_log('Announcement publish error: ' . $e->getMessage());
    errorResponse('Could not update publication status.', 500);
}
