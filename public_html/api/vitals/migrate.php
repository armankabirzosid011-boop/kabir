<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requirePermission('manage_vitals');
try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $sql = file_get_contents(__DIR__ . '/migration.sql');
    if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('Vitals migration unavailable.');
    foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [])) as $statement) {
        if ($statement !== '' && stripos($statement, 'DELIMITER') === false) $db->exec($statement);
    }
    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'vitals', null, null, ['migration' => 'central vitals correction fields']);
    successResponse(['migrated' => true], 'Vitals migration completed');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Vitals migration failed: ' . $e->getMessage());
    errorResponse('Vitals migration failed.', 500);
}
