DROP PROCEDURE IF EXISTS add_vital_sign_column_if_missing;
DELIMITER //
CREATE PROCEDURE add_vital_sign_column_if_missing(
    IN column_name VARCHAR(64),
    IN column_definition VARCHAR(500)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1 FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE()
                  AND TABLE_NAME='vital_signs'
                  AND COLUMN_NAME=column_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE vital_signs ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_vital_sign_column_if_missing('status', "VARCHAR(32) NOT NULL DEFAULT 'valid'");
CALL add_vital_sign_column_if_missing('recorded_at', 'DATETIME NULL');
CALL add_vital_sign_column_if_missing('corrected_by', 'INT UNSIGNED NULL');
CALL add_vital_sign_column_if_missing('corrected_at', 'DATETIME NULL');
CALL add_vital_sign_column_if_missing('correction_reason', 'TEXT NULL');
CALL add_vital_sign_column_if_missing('original_values', 'TEXT NULL');
CALL add_vital_sign_column_if_missing('idempotency_key', 'VARCHAR(128) NULL');
CALL add_vital_sign_column_if_missing('admission_id', 'INT UNSIGNED NULL');
DROP PROCEDURE IF EXISTS add_vital_sign_column_if_missing;

DROP PROCEDURE IF EXISTS add_vital_sign_index_if_missing;
DELIMITER //
CREATE PROCEDURE add_vital_sign_index_if_missing(
    IN index_name VARCHAR(64),
    IN index_columns VARCHAR(128)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1 FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA=DATABASE()
                  AND TABLE_NAME='vital_signs'
                  AND INDEX_NAME=index_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE vital_signs ADD INDEX ', index_name, ' ', index_columns)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_vital_sign_index_if_missing('idx_vitals_patient_recorded', '(patient_id,recorded_at)');
CALL add_vital_sign_index_if_missing('idx_vitals_status_recorded', '(status,recorded_at)');
DROP PROCEDURE IF EXISTS add_vital_sign_index_if_missing;
