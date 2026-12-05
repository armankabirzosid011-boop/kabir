<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requirePermission('staff.manage_profiles');
try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $sql = file_get_contents(__DIR__ . '/staff-migration.sql');
    if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('Staff migration unavailable.');
    foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [])) as $statement) {
        if ($statement !== '') $db->exec($statement);
    }
    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'staff_management', null, null, ['migration' => 'dedicated staff operations']);
    successResponse(['migrated' => true], 'Staff management migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Staff migration failed: ' . $e->getMessage());
    errorResponse('Staff migration failed.', 500);
}
