<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requirePermission('manage_patient_records');
try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $sql = file_get_contents(__DIR__ . '/overview-migration.sql');
    if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('Overview migration unavailable.');
    foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [])) as $statement) {
        if ($statement !== '') $db->exec($statement);
    }
    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'patient_overview', null, null, ['migration' => 'patient overview clinical records']);
    successResponse(['migrated' => true], 'Patient Overview migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Patient Overview migration failed: ' . $e->getMessage());
    errorResponse('Patient Overview migration failed.', 500);
}
