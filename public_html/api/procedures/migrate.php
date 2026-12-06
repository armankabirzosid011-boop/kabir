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

    $columns = [
        'priority' => "VARCHAR(32) NOT NULL DEFAULT 'routine'",
        'department' => 'VARCHAR(100) NULL',
        'location' => 'VARCHAR(255) NULL',
        'consent_required' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'consent_status' => "VARCHAR(32) NOT NULL DEFAULT 'not_recorded'",
        'consent_document_ref' => 'VARCHAR(500) NULL',
        'consent_recorded_by' => 'INT UNSIGNED NULL',
        'consent_recorded_at' => 'DATETIME NULL',
        'pre_procedure_assessment_ref' => 'VARCHAR(255) NULL',
        'supporting_staff' => 'TEXT NULL',
        'reviewed_by' => 'INT UNSIGNED NULL',
        'reviewed_at' => 'DATETIME NULL',
        'scheduled_by' => 'INT UNSIGNED NULL',
        'scheduled_at' => 'DATETIME NULL',
        'reschedule_reason' => 'TEXT NULL',
        'postponed_at' => 'DATETIME NULL',
        'not_performed_reason' => 'TEXT NULL',
        'entered_in_error_reason' => 'TEXT NULL',
        'performed_clinician_id' => 'INT UNSIGNED NULL',
        'clinical_note_id' => 'INT UNSIGNED NULL',
        'follow_up_instructions' => 'TEXT NULL',
        'patient_visible' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'finalized_by' => 'INT UNSIGNED NULL',
        'finalized_at' => 'DATETIME NULL',
        'idempotency_key' => 'VARCHAR(128) NULL',
        'updated_by' => 'INT UNSIGNED NULL',
    ];
    $existing = $db->query('SHOW COLUMNS FROM procedure_orders')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($columns as $column => $definition) {
        if (!in_array($column, $existing, true)) {
            $db->exec("ALTER TABLE procedure_orders ADD COLUMN {$column} {$definition}");
        }
    }
    $db->exec("UPDATE procedure_orders SET clinical_status='requested' WHERE clinical_status='ordered'");
    $db->exec("UPDATE procedure_orders SET priority='routine' WHERE priority IS NULL");
    $orderIndexes = $db->query('SHOW INDEX FROM procedure_orders')->fetchAll(PDO::FETCH_ASSOC);
    $orderIndexNames = array_map(fn($row) => (string) $row['Key_name'], $orderIndexes);
    if (!in_array('uq_procedure_order_idempotency', $orderIndexNames, true)) {
        $db->exec('CREATE UNIQUE INDEX uq_procedure_order_idempotency ON procedure_orders(idempotency_key)');
    }

    $legacyPreferenceCount = 0;
    $preferencesTable = $db->query("
        SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='user_preferences'
    ")->fetchColumn();
    if ((int) $preferencesTable > 0) {
        $legacyPreferenceCount = (int) $db->query("
            SELECT COUNT(*) FROM user_preferences
            WHERE pref_key LIKE '%procedure%'
               OR pref_key LIKE '%procedure_log%'
               OR pref_key LIKE '%procedure_receipt%'
        ")->fetchColumn();
    }
    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'procedure_system', null, null, [
        'migration' => 'procedure centralization',
        'legacy_preference_records_reviewed' => $legacyPreferenceCount,
    ]);
    successResponse([
        'migrated' => true,
        'legacy_preference_records_reviewed' => $legacyPreferenceCount,
    ], 'Procedure migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Procedure migration failed: ' . $e->getMessage());
    errorResponse('Procedure migration failed.', 500);
}
