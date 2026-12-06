<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
requirePermission('manage_patient_records');

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    $columns = [
        'referring_department' => 'VARCHAR(128) NULL',
        'referral_type' => "VARCHAR(32) NOT NULL DEFAULT 'external'",
        'clinical_summary' => 'TEXT NULL',
        'diagnosis_context' => 'TEXT NULL',
        'referral_destination_department' => 'VARCHAR(128) NULL',
        'receiving_clinician_name' => 'VARCHAR(255) NULL',
        'facility_contact' => 'VARCHAR(255) NULL',
        'admission_id' => 'INT UNSIGNED NULL',
        'priority' => "VARCHAR(32) NOT NULL DEFAULT 'routine'",
        'requested_appointment_date' => 'DATETIME NULL',
        'patient_visible' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'internal_note' => 'TEXT NULL',
        'status_reason' => 'TEXT NULL',
        'acknowledged_by' => 'INT UNSIGNED NULL',
        'acknowledged_at' => 'DATETIME NULL',
        'response_summary' => 'TEXT NULL',
        'responded_by' => 'INT UNSIGNED NULL',
        'responded_at' => 'DATETIME NULL',
        'external_delivery_status' => "VARCHAR(32) NOT NULL DEFAULT 'prepared'",
        'external_response' => 'TEXT NULL',
        'follow_up_instructions' => 'TEXT NULL',
        'amendment_reason' => 'TEXT NULL',
        'amended_by' => 'INT UNSIGNED NULL',
        'amended_at' => 'DATETIME NULL',
        'idempotency_key' => 'VARCHAR(128) NULL',
    ];
    $existing = $db->query('SHOW COLUMNS FROM patient_referrals')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($columns as $column => $definition) {
        if (!in_array($column, $existing, true)) {
            $db->exec("ALTER TABLE patient_referrals ADD COLUMN {$column} {$definition}");
        }
    }

    $db->exec("
        CREATE TABLE IF NOT EXISTS patient_referral_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            referral_id BIGINT UNSIGNED NOT NULL,
            actor_user_id INT UNSIGNED NULL,
            action VARCHAR(64) NOT NULL,
            previous_status VARCHAR(32) NULL,
            new_status VARCHAR(32) NULL,
            reason TEXT NULL,
            metadata TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_referral_events_referral (referral_id),
            KEY idx_referral_events_actor (actor_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $db->exec("
        CREATE TABLE IF NOT EXISTS patient_referral_documents (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            referral_id BIGINT UNSIGNED NOT NULL,
            patient_id INT UNSIGNED NOT NULL,
            document_type VARCHAR(64) NOT NULL DEFAULT 'supporting_document',
            original_filename VARCHAR(255) NOT NULL,
            stored_filename VARCHAR(255) NOT NULL,
            stored_path VARCHAR(500) NOT NULL,
            mime_type VARCHAR(100) NOT NULL,
            file_size INT UNSIGNED NOT NULL,
            sha256 CHAR(64) NOT NULL,
            visibility VARCHAR(32) NOT NULL DEFAULT 'staff',
            uploaded_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_referral_document_hash (referral_id, sha256),
            KEY idx_referral_documents_referral (referral_id),
            KEY idx_referral_documents_patient (patient_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $db->exec("
        CREATE TABLE IF NOT EXISTS patient_referral_appointments (
            referral_id BIGINT UNSIGNED NOT NULL,
            appointment_id BIGINT UNSIGNED NOT NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (referral_id, appointment_id),
            UNIQUE KEY uq_referral_appointment (appointment_id),
            KEY idx_referral_appointment_referral (referral_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $db->exec("UPDATE patient_referrals SET status='draft' WHERE status='pending' AND idempotency_key IS NULL");
    $db->exec("UPDATE patient_referrals SET status='submitted' WHERE status='pending'");

    $indexes = $db->query('SHOW INDEX FROM patient_referrals')->fetchAll(PDO::FETCH_ASSOC);
    $names = array_map(fn($row) => (string) $row['Key_name'], $indexes);
    if (!in_array('uq_patient_referral_idempotency', $names, true)) {
        $db->exec('CREATE UNIQUE INDEX uq_patient_referral_idempotency ON patient_referrals(idempotency_key)');
    }

    $legacyCount = 0;
    $preferences = $db->query("
        SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='user_preferences'
    ")->fetchColumn();
    if ((int) $preferences > 0) {
        $legacyCount = (int) $db->query("
            SELECT COUNT(*) FROM user_preferences
            WHERE pref_key LIKE '%referral%'
        ")->fetchColumn();
    }

    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'referrals', null, null, [
        'migration' => 'central referrals',
        'legacy_preference_records_reviewed' => $legacyCount,
    ]);
    successResponse([
        'migrated' => true,
        'legacy_preference_records_reviewed' => $legacyCount,
    ], 'Central referral migration completed');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Referral migration failed: ' . $e->getMessage());
    errorResponse('Referral migration failed.', 500);
}
