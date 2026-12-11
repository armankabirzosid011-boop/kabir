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
    $current = $db->prepare('SELECT status FROM homepage_announcements WHERE id = :id');
    $current->execute([':id' => $id]);
    $currentStatus = $current->fetchColumn();
    if ($currentStatus === false) errorResponse('Announcement not found.', 404);
    if ($currentStatus === 'archived') errorResponse('Archived announcements must be edited before publication status can change.', 409);
    $stmt = $db->prepare(
        'UPDATE homepage_announcements SET is_enabled = :enabled, is_published = :published, '
        . 'status = :status, published_at = :published_at, updated_by = :user_id WHERE id = :id'
    );
    $stmt->execute([
        ':enabled' => $published ? 1 : 0,
        ':published' => $published ? 1 : 0,
        ':status' => $published ? 'published' : 'draft',
        ':published_at' => $published ? date('Y-m-d H:i:s') : null,
        ':user_id' => announcementUserId($user),
        ':id' => $id,
    ]);
    logAudit(announcementUserId($user), null, $published ? 'publish' : 'unpublish', 'homepage_announcement', $id, null, ['is_published' => $published ? 1 : 0]);
    successResponse(['id' => $id, 'is_published' => $published ? 1 : 0], $published ? 'Announcement published' : 'Announcement unpublished');
} catch (Throwable $e) {
    error_log('Announcement publish error: ' . $e->getMessage());
    errorResponse('Could not update publication status.', 500);
}
