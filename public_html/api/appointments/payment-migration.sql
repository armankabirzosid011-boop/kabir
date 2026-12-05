-- Appointment Payment centralization migration
-- Additive only. Back up database before running.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS appointment_fee_config (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    doctor_id INT UNSIGNED NULL,
    department VARCHAR(100) NULL,
    appointment_type VARCHAR(32) NOT NULL DEFAULT 'regular',
    fee DECIMAL(12,2) NOT NULL,
    currency VARCHAR(8) NOT NULL DEFAULT 'BDT',
    effective_start DATE NOT NULL,
    effective_end DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_appointment_fee_doctor_type (doctor_id, appointment_type),
    KEY idx_appointment_fee_dates (effective_start, effective_end),
    KEY idx_appointment_fee_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointment_financial_links (
    appointment_id INT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NOT NULL,
    invoice_item_id INT UNSIGNED NULL,
    fee_snapshot DECIMAL(12,2) NOT NULL,
    fee_category VARCHAR(32) NOT NULL,
    currency VARCHAR(8) NOT NULL DEFAULT 'BDT',
    fee_config_id INT UNSIGNED NULL,
    doctor_id INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (appointment_id),
    UNIQUE KEY uq_appointment_financial_invoice (invoice_id),
    KEY idx_appointment_financial_item (invoice_item_id),
    KEY idx_appointment_financial_fee_config (fee_config_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP PROCEDURE IF EXISTS add_appointment_financial_column;
DELIMITER //
CREATE PROCEDURE add_appointment_financial_column(IN column_name VARCHAR(64), IN column_definition VARCHAR(500))
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1 FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE()
                  AND TABLE_NAME='appointments'
                  AND COLUMN_NAME=column_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE appointments ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_appointment_financial_column('fee_snapshot', 'DECIMAL(12,2) NULL');
CALL add_appointment_financial_column('fee_category', 'VARCHAR(32) NULL');
CALL add_appointment_financial_column('fee_config_id', 'INT UNSIGNED NULL');
CALL add_appointment_financial_column('currency', "VARCHAR(8) NOT NULL DEFAULT 'BDT'");
DROP PROCEDURE IF EXISTS add_appointment_financial_column;
