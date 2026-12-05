<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
requirePermission('manage_investigation_catalogue');

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    $db->exec("
        CREATE TABLE IF NOT EXISTS investigation_catalogue (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            test_name VARCHAR(255) NOT NULL,
            test_category VARCHAR(100) NULL,
            description TEXT NULL,
            preparation_instructions TEXT NULL,
            sample_type VARCHAR(100) NULL,
            turnaround_hours INT UNSIGNED NULL,
            price_snapshot DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_investigation_catalogue_name (test_name),
            KEY idx_investigation_catalogue_category (test_category),
            KEY idx_investigation_catalogue_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $db->exec("
        CREATE TABLE IF NOT EXISTS investigation_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            investigation_id INT UNSIGNED NOT NULL,
            actor_user_id INT UNSIGNED NULL,
            action VARCHAR(64) NOT NULL,
            previous_status VARCHAR(32) NULL,
            new_status VARCHAR(32) NULL,
            reason TEXT NULL,
            metadata TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_investigation_events_order (investigation_id),
            KEY idx_investigation_events_actor (actor_user_id),
            KEY idx_investigation_events_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $db->exec("
        CREATE TABLE IF NOT EXISTS investigation_samples (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            investigation_id INT UNSIGNED NOT NULL,
            sample_type VARCHAR(100) NULL,
            collection_status VARCHAR(32) NOT NULL DEFAULT 'pending',
            collected_at DATETIME NULL,
            collected_by INT UNSIGNED NULL,
            sample_reference VARCHAR(100) NULL,
            condition_note TEXT NULL,
            rejection_reason TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_investigation_samples_order (investigation_id),
            KEY idx_investigation_samples_status (collection_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $db->exec("
        CREATE TABLE IF NOT EXISTS investigation_result_versions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            investigation_id INT UNSIGNED NOT NULL,
            parameter_name VARCHAR(255) NULL,
            result_value TEXT NULL,
            unit VARCHAR(100) NULL,
            reference_range VARCHAR(255) NULL,
            narrative TEXT NULL,
            entered_by INT UNSIGNED NULL,
            entered_at DATETIME NULL,
            verification_status VARCHAR(32) NOT NULL DEFAULT 'unverified',
            verified_by INT UNSIGNED NULL,
            verified_at DATETIME NULL,
            released_at DATETIME NULL,
            attachment_url VARCHAR(500) NULL,
            attachment_name VARCHAR(255) NULL,
            version_number INT UNSIGNED NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_investigation_versions_order (investigation_id),
            KEY idx_investigation_versions_verification (verification_status),
            KEY idx_investigation_versions_release (released_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $columns = [
        'test_id' => 'INT UNSIGNED NULL',
        'appointment_id' => 'INT UNSIGNED NULL',
        'admission_id' => 'INT UNSIGNED NULL',
        'encounter_id' => 'INT UNSIGNED NULL',
        'source_type' => "VARCHAR(32) NOT NULL DEFAULT 'opd'",
        'priority' => "VARCHAR(32) NOT NULL DEFAULT 'routine'",
        'cancelled_at' => 'DATETIME NULL',
        'cancelled_by' => 'INT UNSIGNED NULL',
        'cancellation_reason' => 'TEXT NULL',
        'price_snapshot' => 'DECIMAL(12,2) NULL',
        'payment_status' => "VARCHAR(32) NOT NULL DEFAULT 'unpaid'",
        'invoice_id' => 'INT UNSIGNED NULL',
        'result_entered_by' => 'INT UNSIGNED NULL',
        'result_entered_at' => 'DATETIME NULL',
        'verified_by' => 'INT UNSIGNED NULL',
        'verified_at' => 'DATETIME NULL',
        'released_at' => 'DATETIME NULL',
        'released_by' => 'INT UNSIGNED NULL',
    ];
    $existing = $db->query("SHOW COLUMNS FROM investigations")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($columns as $column => $definition) {
        if (!in_array($column, $existing, true)) {
            $db->exec("ALTER TABLE investigations ADD COLUMN {$column} {$definition}");
        }
    }

    $resultColumns = [
        'narrative' => 'TEXT NULL',
        'entered_by' => 'INT UNSIGNED NULL',
        'entered_at' => 'DATETIME NULL',
        'verification_status' => "VARCHAR(32) NOT NULL DEFAULT 'unverified'",
        'verified_by' => 'INT UNSIGNED NULL',
        'verified_at' => 'DATETIME NULL',
        'released_at' => 'DATETIME NULL',
        'released_by' => 'INT UNSIGNED NULL',
        'attachment_url' => 'VARCHAR(500) NULL',
        'attachment_name' => 'VARCHAR(255) NULL',
    ];
    $existingResults = $db->query("SHOW COLUMNS FROM investigation_results")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($resultColumns as $column => $definition) {
        if (!in_array($column, $existingResults, true)) {
            $db->exec("ALTER TABLE investigation_results ADD COLUMN {$column} {$definition}");
        }
    }

    $db->exec("UPDATE investigations SET source_type='opd' WHERE source_type IS NULL");
    $db->exec("UPDATE investigations SET priority='routine' WHERE priority IS NULL");
    $db->exec("UPDATE investigations SET payment_status='unpaid' WHERE payment_status IS NULL");
    $db->exec("UPDATE investigations SET status='completed' WHERE status='complete'");

    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'investigations', null, null, ['migration' => 'investigation centralization']);
    successResponse(['migrated' => true], 'Investigation centralization migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Investigation migration failed: ' . $e->getMessage());
    errorResponse('Investigation migration failed.', 500);
}
