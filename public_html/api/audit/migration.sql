-- Audit centralization migration. Additive and append-oriented.

DROP PROCEDURE IF EXISTS add_audit_column_if_missing;
DELIMITER //
CREATE PROCEDURE add_audit_column_if_missing(
    IN column_name VARCHAR(64),
    IN column_definition VARCHAR(500)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1 FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE()
                  AND TABLE_NAME='audit_logs'
                  AND COLUMN_NAME=column_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE audit_logs ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_audit_column_if_missing('actor_role', 'VARCHAR(64) NULL');
CALL add_audit_column_if_missing('module', 'VARCHAR(64) NULL');
CALL add_audit_column_if_missing('result', "VARCHAR(32) NOT NULL DEFAULT 'success'");
CALL add_audit_column_if_missing('request_id', 'VARCHAR(128) NULL');
CALL add_audit_column_if_missing('appointment_id', 'INT UNSIGNED NULL');
CALL add_audit_column_if_missing('invoice_id', 'INT UNSIGNED NULL');
CALL add_audit_column_if_missing('payment_id', 'INT UNSIGNED NULL');
CALL add_audit_column_if_missing('metadata', 'TEXT NULL');
DROP PROCEDURE IF EXISTS add_audit_column_if_missing;

DROP PROCEDURE IF EXISTS add_audit_index_if_missing;
DELIMITER //
CREATE PROCEDURE add_audit_index_if_missing(
    IN index_name VARCHAR(64),
    IN index_columns VARCHAR(128)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1 FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA=DATABASE()
                  AND TABLE_NAME='audit_logs'
                  AND INDEX_NAME=index_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE audit_logs ADD INDEX ', index_name, ' ', index_columns)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_audit_index_if_missing('idx_audit_created', '(created_at)');
CALL add_audit_index_if_missing('idx_audit_user_created', '(user_id,created_at)');
CALL add_audit_index_if_missing('idx_audit_module_created', '(module,created_at)');
CALL add_audit_index_if_missing('idx_audit_action_created', '(action,created_at)');
CALL add_audit_index_if_missing('idx_audit_patient_created', '(patient_id,created_at)');
CALL add_audit_index_if_missing('idx_audit_entity', '(entity_type,entity_id)');
CALL add_audit_index_if_missing('idx_audit_result', '(result)');
DROP PROCEDURE IF EXISTS add_audit_index_if_missing;
