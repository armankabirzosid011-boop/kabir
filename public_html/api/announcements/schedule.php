<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$user = announcementAdmin();
requireCsrfToken();
$input = getJsonInput();
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
$startAt = normalizeAnnouncementDate($input['start_at'] ?? null);
if ($id === false || $id < 1 || $startAt === null) errorResponse('A valid announcement and start time are required.', 422);
if (strtotime($startAt) <= time()) errorResponse('The scheduled start time must be in the future.', 422);

try {
    $db = Database::getInstance();
    $query = $db->prepare('SELECT status, expires_at FROM homepage_announcements WHERE id = :id');
    $query->execute([':id' => $id]);
    $record = $query->fetch(PDO::FETCH_ASSOC);
    if (!$record) errorResponse('Announcement not found.', 404);
    if ($record['status'] === 'archived') errorResponse('Archived announcements cannot be scheduled.', 409);
    if (!empty($record['expires_at']) && strtotime((string) $record['expires_at']) <= strtotime($startAt)) {
        errorResponse('Expiry must be after the scheduled start time.', 422);
    }

    $stmt = $db->prepare(
        "UPDATE homepage_announcements
         SET status = 'published', is_enabled = 1, is_published = 1,
             start_at = :start_at, published_at = :published_at, updated_by = :user_id
         WHERE id = :id"
    );
    $stmt->execute([
        ':start_at' => $startAt,
        ':published_at' => $startAt,
        ':user_id' => announcementUserId($user),
        ':id' => $id,
    ]);
    logAudit(announcementUserId($user), null, 'schedule', 'homepage_announcement', $id, null, ['start_at' => $startAt]);
    successResponse(['id' => $id, 'status' => 'scheduled', 'start_at' => $startAt], 'Announcement scheduled');
} catch (Throwable $e) {
    error_log('Announcement schedule error: ' . $e->getMessage());
    errorResponse('Could not schedule announcement.', 500);
}
