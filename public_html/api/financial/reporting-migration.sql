-- Reporting indexes for central financial tables.
-- These are additive and do not alter historical amounts.

DROP PROCEDURE IF EXISTS add_report_index_if_missing;
DELIMITER //
CREATE PROCEDURE add_report_index_if_missing(
    IN table_name VARCHAR(64),
    IN index_name VARCHAR(64),
    IN index_columns VARCHAR(128)
)
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (
                SELECT 1 FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA=DATABASE()
                  AND TABLE_NAME=table_name
                  AND INDEX_NAME=index_name
            ),
            'SELECT 1',
            CONCAT('ALTER TABLE ', table_name, ' ADD INDEX ', index_name, ' ', index_columns)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_report_index_if_missing('payments', 'idx_payments_status_date', '(status,payment_date)');
CALL add_report_index_if_missing('payments', 'idx_payments_method_date', '(payment_method,payment_date)');
CALL add_report_index_if_missing('payments', 'idx_payments_type_status', '(payment_type,status)');
CALL add_report_index_if_missing('financial_refunds', 'idx_refunds_status_processed', '(status,processed_at)');
CALL add_report_index_if_missing('invoices', 'idx_invoices_status_date', '(status,invoice_date)');
CALL add_report_index_if_missing('invoice_items', 'idx_invoice_items_source', '(source_module,invoice_id)');
CALL add_report_index_if_missing('payment_allocations', 'idx_allocations_invoice', '(invoice_id,allocated_amount)');
DROP PROCEDURE IF EXISTS add_report_index_if_missing;
