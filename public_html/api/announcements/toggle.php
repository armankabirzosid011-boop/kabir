<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$user = announcementAdmin();
requireCsrfToken();
$input = getJsonInput();
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
$enabled = filter_var($input['is_enabled'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
if ($id === false || $id < 1 || $enabled === null) errorResponse('Invalid toggle request.', 422);

try {
    $db = Database::getInstance();
    if ($enabled) {
        $status = $db->prepare('SELECT status FROM homepage_announcements WHERE id = :id');
        $status->execute([':id' => $id]);
        $currentStatus = $status->fetchColumn();
        if ($currentStatus === false) errorResponse('Announcement not found.', 404);
        if ($currentStatus === 'archived') errorResponse('Archived announcements cannot be enabled.', 409);
    }
    $stmt = $db->prepare('UPDATE homepage_announcements SET is_enabled = :enabled, updated_by = :user_id WHERE id = :id');
    $stmt->execute([':enabled' => $enabled ? 1 : 0, ':user_id' => announcementUserId($user), ':id' => $id]);
    if ($stmt->rowCount() === 0) {
        $exists = $db->prepare('SELECT 1 FROM homepage_announcements WHERE id = :id');
        $exists->execute([':id' => $id]);
        if (!$exists->fetchColumn()) errorResponse('Announcement not found.', 404);
    }
    logAudit(announcementUserId($user), null, $enabled ? 'enable' : 'disable', 'homepage_announcement', $id, null, ['is_enabled' => $enabled ? 1 : 0]);
    successResponse(['id' => $id, 'is_enabled' => $enabled ? 1 : 0], $enabled ? 'Announcement enabled' : 'Announcement disabled');
} catch (Throwable $e) {
    error_log('Announcement toggle error: ' . $e->getMessage());
    errorResponse('Could not update announcement status.', 500);
}
