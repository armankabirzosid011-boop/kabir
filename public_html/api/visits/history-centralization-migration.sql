-- Add structured History Taking Sheet persistence to the central visit record.
-- Additive migration: existing visits and clinical data are preserved.

DROP PROCEDURE IF EXISTS add_visit_column_if_missing;
DELIMITER //
CREATE PROCEDURE add_visit_column_if_missing(
    IN column_name VARCHAR(64),
    IN column_definition VARCHAR(500)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1 FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'visits'
                  AND COLUMN_NAME = column_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE visits ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_visit_column_if_missing('clinical_context', 'LONGTEXT NULL');
DROP PROCEDURE IF EXISTS add_visit_column_if_missing;
