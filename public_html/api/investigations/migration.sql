-- Investigation centralization migration
-- Additive only. Back up MySQL before running.

SET NAMES utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Additive investigation billing link. The invoice and payment remain in the
-- central financial tables; this table only connects an investigation order
-- to the central invoice and preserves the billed rate snapshot.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP PROCEDURE IF EXISTS add_investigation_column_if_missing;
DELIMITER //
CREATE PROCEDURE add_investigation_column_if_missing(
    IN column_name VARCHAR(64),
    IN column_definition VARCHAR(500)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1 FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'investigations'
                  AND COLUMN_NAME = column_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE investigations ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_investigation_column_if_missing('test_id', 'INT UNSIGNED NULL');
CALL add_investigation_column_if_missing('appointment_id', 'INT UNSIGNED NULL');
CALL add_investigation_column_if_missing('admission_id', 'INT UNSIGNED NULL');
CALL add_investigation_column_if_missing('encounter_id', 'INT UNSIGNED NULL');
CALL add_investigation_column_if_missing('source_type', "VARCHAR(32) NOT NULL DEFAULT 'opd'");
CALL add_investigation_column_if_missing('priority', "VARCHAR(32) NOT NULL DEFAULT 'routine'");
CALL add_investigation_column_if_missing('cancelled_at', 'DATETIME NULL');
CALL add_investigation_column_if_missing('cancelled_by', 'INT UNSIGNED NULL');
CALL add_investigation_column_if_missing('cancellation_reason', 'TEXT NULL');
CALL add_investigation_column_if_missing('price_snapshot', 'DECIMAL(12,2) NULL');
CALL add_investigation_column_if_missing('payment_status', "VARCHAR(32) NOT NULL DEFAULT 'unpaid'");
CALL add_investigation_column_if_missing('invoice_id', 'INT UNSIGNED NULL');
CALL add_investigation_column_if_missing('result_entered_by', 'INT UNSIGNED NULL');
CALL add_investigation_column_if_missing('result_entered_at', 'DATETIME NULL');
CALL add_investigation_column_if_missing('verified_by', 'INT UNSIGNED NULL');
CALL add_investigation_column_if_missing('verified_at', 'DATETIME NULL');
CALL add_investigation_column_if_missing('released_at', 'DATETIME NULL');
CALL add_investigation_column_if_missing('released_by', 'INT UNSIGNED NULL');
DROP PROCEDURE IF EXISTS add_investigation_column_if_missing;

DROP PROCEDURE IF EXISTS add_investigation_result_column_if_missing;
DELIMITER //
CREATE PROCEDURE add_investigation_result_column_if_missing(
    IN column_name VARCHAR(64),
    IN column_definition VARCHAR(500)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1 FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'investigation_results'
                  AND COLUMN_NAME = column_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE investigation_results ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_investigation_result_column_if_missing('narrative', 'TEXT NULL');
CALL add_investigation_result_column_if_missing('entered_by', 'INT UNSIGNED NULL');
CALL add_investigation_result_column_if_missing('entered_at', 'DATETIME NULL');
CALL add_investigation_result_column_if_missing('verification_status', "VARCHAR(32) NOT NULL DEFAULT 'unverified'");
CALL add_investigation_result_column_if_missing('verified_by', 'INT UNSIGNED NULL');
CALL add_investigation_result_column_if_missing('verified_at', 'DATETIME NULL');
CALL add_investigation_result_column_if_missing('released_at', 'DATETIME NULL');
CALL add_investigation_result_column_if_missing('released_by', 'INT UNSIGNED NULL');
CALL add_investigation_result_column_if_missing('attachment_url', 'VARCHAR(500) NULL');
CALL add_investigation_result_column_if_missing('attachment_name', 'VARCHAR(255) NULL');
DROP PROCEDURE IF EXISTS add_investigation_result_column_if_missing;

-- Reconcile existing invoice IDs only where an investigation was already linked.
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
WHERE i.invoice_id IS NOT NULL;
