<?php

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAdmin();

try {
    $db = Database::getInstance();
    $sqlFile = __DIR__ . '/001_ward_round.sql';
    $sql = file_get_contents($sqlFile);
    if (!is_string($sql) || trim($sql) === '') {
        errorResponse('Ward Round migration file is unavailable.', 500);
    }
    $db->beginTransaction();
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        if ($statement !== '') {
            $db->exec($statement);
        }
    }
    $db->commit();
    logAudit((int) ($user['id'] ?? 0), null, 'migrate', 'ward_round', null, null, [
        'migration' => '001_ward_round.sql',
    ]);
    successResponse(['migrated' => true], 'Ward Round schema migration completed');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('ward-round/migrate.php: ' . $e->getMessage());
    errorResponse('Unable to migrate the Ward Round schema.', 500);
}
