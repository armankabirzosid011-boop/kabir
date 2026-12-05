-- Prescription centralization migration
-- Run only after a database backup and after reviewing the diff.
-- This migration is additive and preserves existing prescription and medication rows.

SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS add_prescription_column_if_missing;
DELIMITER //
CREATE PROCEDURE add_prescription_column_if_missing(
    IN column_name VARCHAR(64),
    IN column_definition VARCHAR(500)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'prescriptions'
                  AND COLUMN_NAME = column_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE prescriptions ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_prescription_column_if_missing('status', "VARCHAR(32) NOT NULL DEFAULT 'issued'");
CALL add_prescription_column_if_missing('source_type', "VARCHAR(32) NOT NULL DEFAULT 'opd'");
CALL add_prescription_column_if_missing('appointment_id', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('admission_id', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('draft_owner_user_id', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('prescribed_by', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('created_by', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('approved_by', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('approved_at', 'DATETIME NULL');
CALL add_prescription_column_if_missing('rejected_by', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('rejected_at', 'DATETIME NULL');
CALL add_prescription_column_if_missing('rejection_feedback', 'TEXT NULL');
CALL add_prescription_column_if_missing('signed_by', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('signed_at', 'DATETIME NULL');
CALL add_prescription_column_if_missing('cancelled_by', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('cancelled_at', 'DATETIME NULL');
CALL add_prescription_column_if_missing('cancellation_reason', 'TEXT NULL');
CALL add_prescription_column_if_missing('amended_from_id', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('superseded_by_id', 'INT UNSIGNED NULL');
CALL add_prescription_column_if_missing('submitted_at', 'DATETIME NULL');
CALL add_prescription_column_if_missing('valid_until', 'DATE NULL');
CALL add_prescription_column_if_missing('advice', 'TEXT NULL');
CALL add_prescription_column_if_missing('follow_up_date', 'DATE NULL');
CALL add_prescription_column_if_missing('clinical_notes', 'TEXT NULL');
CALL add_prescription_column_if_missing('reference_number', 'VARCHAR(64) NULL');
CALL add_prescription_column_if_missing('issued_at', 'DATETIME NULL');
DROP PROCEDURE IF EXISTS add_prescription_column_if_missing;

-- Normalize creator fields without overwriting existing values.
UPDATE prescriptions
SET prescribed_by = created_by
WHERE prescribed_by IS NULL AND created_by IS NOT NULL;

UPDATE prescriptions
SET created_by = prescribed_by
WHERE created_by IS NULL AND prescribed_by IS NOT NULL;

UPDATE prescriptions
SET draft_owner_user_id = COALESCE(draft_owner_user_id, created_by, prescribed_by)
WHERE status = 'draft';

UPDATE prescriptions
SET signed_by = COALESCE(signed_by, prescribed_by, created_by),
    signed_at = COALESCE(signed_at, created_at)
WHERE status = 'issued';

UPDATE prescriptions
SET reference_number = CONCAT('RX-', LPAD(id, 8, '0'))
WHERE reference_number IS NULL OR reference_number = '';

DROP PROCEDURE IF EXISTS add_medication_column_if_missing;
DELIMITER //
CREATE PROCEDURE add_medication_column_if_missing(
    IN column_name VARCHAR(64),
    IN column_definition VARCHAR(500)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'prescription_medications'
                  AND COLUMN_NAME = column_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE prescription_medications ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_medication_column_if_missing('generic_name', 'VARCHAR(255) NULL');
CALL add_medication_column_if_missing('strength', 'VARCHAR(100) NULL');
CALL add_medication_column_if_missing('dose_unit', 'VARCHAR(50) NULL');
CALL add_medication_column_if_missing('quantity', 'VARCHAR(100) NULL');
CALL add_medication_column_if_missing('refill_count', 'INT UNSIGNED NULL');
CALL add_medication_column_if_missing('timing_instructions', 'TEXT NULL');
CALL add_medication_column_if_missing('drug_name', 'VARCHAR(255) NULL');
CALL add_medication_column_if_missing('is_controlled', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL add_medication_column_if_missing('dispensed_as', 'VARCHAR(32) NULL');
CALL add_medication_column_if_missing('substituted_brand', 'VARCHAR(255) NULL');
CALL add_medication_column_if_missing('titration_json', 'TEXT NULL');
CALL add_medication_column_if_missing('prescription_type', 'VARCHAR(32) NULL');
DROP PROCEDURE IF EXISTS add_medication_column_if_missing;

CREATE TABLE IF NOT EXISTS prescription_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    prescription_id INT UNSIGNED NOT NULL,
    actor_user_id INT UNSIGNED NOT NULL,
    action VARCHAR(32) NOT NULL,
    reason TEXT NULL,
    metadata TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_prescription_events_prescription (prescription_id),
    KEY idx_prescription_events_actor (actor_user_id),
    KEY idx_prescription_events_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS medication_administrations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id INT UNSIGNED NOT NULL,
    prescription_id INT UNSIGNED NULL,
    prescription_medication_id INT UNSIGNED NULL,
    admission_id INT UNSIGNED NULL,
    visit_id INT UNSIGNED NULL,
    administered_by INT UNSIGNED NULL,
    administered_at DATETIME NULL,
    scheduled_at DATETIME NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'given',
    dose_given VARCHAR(255) NULL,
    route VARCHAR(50) NULL,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_mar_patient (patient_id),
    KEY idx_mar_prescription (prescription_id),
    KEY idx_mar_medication (prescription_medication_id),
    KEY idx_mar_admission (admission_id),
    KEY idx_mar_status_time (status, administered_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP PROCEDURE IF EXISTS add_prescription_index_if_missing;
DELIMITER //
CREATE PROCEDURE add_prescription_index_if_missing(
    IN index_name VARCHAR(64),
    IN index_definition VARCHAR(500)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'prescriptions'
                  AND INDEX_NAME = index_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE prescriptions ADD INDEX ', index_name, ' ', index_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_prescription_index_if_missing('idx_prescriptions_status', '(status)');
CALL add_prescription_index_if_missing('idx_prescriptions_patient_status', '(patient_id, status)');
CALL add_prescription_index_if_missing('idx_prescriptions_draft_owner', '(draft_owner_user_id)');
CALL add_prescription_index_if_missing('idx_prescriptions_visit', '(visit_id)');
DROP PROCEDURE IF EXISTS add_prescription_index_if_missing;
