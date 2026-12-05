<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requirePermission('manage_audit');
$db = Database::getInstance();
try {
    $db->beginTransaction();
    $sql = file_get_contents(__DIR__ . '/migration.sql');
    if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('Audit migration unavailable.');
    foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [])) as $statement) {
        if ($statement !== '' && stripos($statement, 'DELIMITER') === false) $db->exec($statement);
    }
    $db->commit();
    logAudit((int) $user['id'], null, 'audit_schema_migrated', 'audit');
    successResponse(['migrated' => true], 'Audit migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Audit migration failed: ' . $e->getMessage());
    errorResponse('Audit migration failed.', 500);
}
