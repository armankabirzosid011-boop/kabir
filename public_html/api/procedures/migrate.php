<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
requirePermission('manage_procedure_catalogue');
try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $sql = file_get_contents(__DIR__ . '/migration.sql');
    if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('Procedure migration unavailable.');
    foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [])) as $statement) {
        if ($statement !== '') $db->exec($statement);
    }
    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'procedure_system', null, null, ['migration' => 'procedure centralization']);
    successResponse(['migrated' => true], 'Procedure migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Procedure migration failed: ' . $e->getMessage());
    errorResponse('Procedure migration failed.', 500);
}
