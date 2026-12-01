<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$user = requirePermission('manage_announcements');
requireCsrfToken();

$sql = file_get_contents(__DIR__ . '/schema.sql');
if (!is_string($sql) || trim($sql) === '') errorResponse('Migration SQL could not be loaded.', 500);
try {
    Database::getInstance()->exec($sql);
    logAudit(announcementUserId($user), null, 'migrate', 'homepage_announcements', null, null, ['migration' => 'homepage_announcements']);
    successResponse(['table' => 'homepage_announcements'], 'Announcement table migration completed');
} catch (Throwable $e) {
    error_log('Announcement migration error: ' . $e->getMessage());
    errorResponse('Could not run the announcement migration.', 500);
}
