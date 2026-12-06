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
    $db->exec("
        CREATE TABLE IF NOT EXISTS investigation_financial_links (
            investigation_id INT UNSIGNED NOT NULL,
            invoice_id INT UNSIGNED NOT NULL,
            invoice_item_id INT UNSIGNED NULL,
            fee_snapshot DECIMAL(12,2) NOT NULL,
            currency VARCHAR(8) NOT NULL DEFAULT 'BDT',
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (investigation_id),
            KEY idx_investigation_financial_invoice (invoice_id),
            KEY idx_investigation_financial_item (invoice_item_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $db->exec("
        CREATE TABLE IF NOT EXISTS investigation_rate_versions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            catalogue_id INT UNSIGNED NOT NULL,
            test_name VARCHAR(255) NOT NULL,
            test_code VARCHAR(64) NULL,
            price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            currency VARCHAR(8) NOT NULL DEFAULT 'BDT',
            effective_start DATE NOT NULL,
            effective_end DATE NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            changed_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_investigation_rate_catalogue (catalogue_id),
            KEY idx_investigation_rate_effective (effective_start, effective_end),
            KEY idx_investigation_rate_active (is_active)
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

    // Reconcile only reliably linked legacy records. Unknown preference
    // transactions remain untouched and are reported for manual review.
    $linkedRows = $db->exec("
        INSERT IGNORE INTO investigation_financial_links
            (investigation_id, invoice_id, invoice_item_id, fee_snapshot, currency, created_by)
        SELECT i.id, i.invoice_id,
               (SELECT ii.id FROM invoice_items ii
                WHERE ii.invoice_id=i.invoice_id
                  AND ii.source_module='investigation'
                  AND ii.source_record_id=i.id
                ORDER BY ii.id LIMIT 1),
               COALESCE(i.price_snapshot,0), 'BDT', i.ordered_by
        FROM investigations i
        WHERE i.invoice_id IS NOT NULL
    ");

    $legacyPreferenceCount = 0;
    $preferencesTable = $db->query("
        SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='user_preferences'
    ")->fetchColumn();
    if ((int) $preferencesTable > 0) {
        $legacyPreferenceCount = (int) $db->query("
            SELECT COUNT(*) FROM user_preferences
            WHERE pref_key LIKE '%investigation%'
               OR pref_key LIKE '%lab%'
               OR pref_key LIKE '%investigation%receipt%'
        ")->fetchColumn();
    }

    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'investigations', null, null, [
        'migration' => 'investigation centralization',
        'legacy_preference_records_reviewed' => $legacyPreferenceCount,
    ]);
    successResponse([
        'migrated' => true,
        'legacy_preference_records_reviewed' => $legacyPreferenceCount,
    ], 'Investigation centralization migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Investigation migration failed: ' . $e->getMessage());
    errorResponse('Investigation migration failed.', 500);
}
