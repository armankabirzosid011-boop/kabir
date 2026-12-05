-- Central Payments migration
-- Additive migration. Preserve existing financial history.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS payment_allocations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_id INT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NULL,
    invoice_item_id INT UNSIGNED NULL,
    allocated_amount DECIMAL(12,2) NOT NULL,
    allocation_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    allocated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payment_alloc_payment (payment_id),
    KEY idx_payment_alloc_invoice (invoice_id),
    KEY idx_payment_alloc_item (invoice_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS financial_receipts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    receipt_number VARCHAR(64) NOT NULL,
    payment_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NULL,
    receipt_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    amount_received DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(32) NOT NULL,
    received_by INT UNSIGNED NULL,
    invoice_id INT UNSIGNED NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'issued',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_financial_receipt_number (receipt_number),
    UNIQUE KEY uq_financial_receipt_payment (payment_id),
    KEY idx_financial_receipts_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS financial_refunds (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    original_payment_id INT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NULL,
    payment_allocation_id BIGINT UNSIGNED NULL,
    patient_id INT UNSIGNED NULL,
    refund_amount DECIMAL(12,2) NOT NULL,
    refund_date DATETIME NOT NULL,
    refund_method VARCHAR(32) NOT NULL DEFAULT 'cash',
    reason TEXT NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'requested',
    requested_by INT UNSIGNED NULL,
    approved_by INT UNSIGNED NULL,
    processed_by INT UNSIGNED NULL,
    approved_at DATETIME NULL,
    processed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_financial_refunds_payment (original_payment_id),
    KEY idx_financial_refunds_invoice (invoice_id),
    KEY idx_financial_refunds_patient (patient_id),
    KEY idx_financial_refunds_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP PROCEDURE IF EXISTS add_invoice_column_if_missing;
DELIMITER //
CREATE PROCEDURE add_invoice_column_if_missing(IN column_name VARCHAR(64), IN column_definition VARCHAR(500))
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='invoices' AND COLUMN_NAME=column_name),
            'SELECT 1',
            CONCAT('ALTER TABLE invoices ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_invoice_column_if_missing('due_date', 'DATE NULL');
CALL add_invoice_column_if_missing('currency', "VARCHAR(8) NOT NULL DEFAULT 'BDT'");
CALL add_invoice_column_if_missing('paid_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00');
CALL add_invoice_column_if_missing('due_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00');
CALL add_invoice_column_if_missing('updated_at', 'DATETIME NULL');
CALL add_invoice_column_if_missing('source_module', 'VARCHAR(64) NULL');
CALL add_invoice_column_if_missing('source_record_id', 'INT UNSIGNED NULL');
DROP PROCEDURE IF EXISTS add_invoice_column_if_missing;

DROP PROCEDURE IF EXISTS add_invoice_item_column_if_missing;
DELIMITER //
CREATE PROCEDURE add_invoice_item_column_if_missing(IN column_name VARCHAR(64), IN column_definition VARCHAR(500))
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='invoice_items' AND COLUMN_NAME=column_name),
            'SELECT 1',
            CONCAT('ALTER TABLE invoice_items ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_invoice_item_column_if_missing('item_total', 'DECIMAL(12,2) NULL');
CALL add_invoice_item_column_if_missing('discount', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00');
CALL add_invoice_item_column_if_missing('source_module', 'VARCHAR(64) NULL');
CALL add_invoice_item_column_if_missing('source_record_id', 'INT UNSIGNED NULL');
CALL add_invoice_item_column_if_missing('service_date', 'DATE NULL');
DROP PROCEDURE IF EXISTS add_invoice_item_column_if_missing;

DROP PROCEDURE IF EXISTS add_payment_column_if_missing;
DELIMITER //
CREATE PROCEDURE add_payment_column_if_missing(IN column_name VARCHAR(64), IN column_definition VARCHAR(500))
BEGIN
    SET @sql = (
        SELECT IF(
            EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payments' AND COLUMN_NAME=column_name),
            'SELECT 1',
            CONCAT('ALTER TABLE payments ADD COLUMN ', column_name, ' ', column_definition)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_payment_column_if_missing('transaction_reference', 'VARCHAR(64) NULL');
CALL add_payment_column_if_missing('external_reference', 'VARCHAR(128) NULL');
CALL add_payment_column_if_missing('source', "VARCHAR(64) NOT NULL DEFAULT 'manual'");
CALL add_payment_column_if_missing('currency', "VARCHAR(8) NOT NULL DEFAULT 'BDT'");
CALL add_payment_column_if_missing('unallocated_amount', 'DECIMAL(12,2) NULL');
CALL add_payment_column_if_missing('idempotency_key', 'VARCHAR(128) NULL');
CALL add_payment_column_if_missing('updated_at', 'DATETIME NULL');
DROP PROCEDURE IF EXISTS add_payment_column_if_missing;

-- Backfill allocations only when the legacy bridge table exists.
DROP PROCEDURE IF EXISTS backfill_legacy_payment_allocations;
DELIMITER //
CREATE PROCEDURE backfill_legacy_payment_allocations()
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_invoices'
    ) THEN
        INSERT IGNORE INTO payment_allocations
            (payment_id, invoice_id, allocated_amount, allocation_date, allocated_by)
        SELECT pi.payment_id, pi.invoice_id, pi.amount, COALESCE(p.created_at, NOW()), p.received_by
        FROM payment_invoices pi
        JOIN payments p ON p.id=pi.payment_id
        WHERE pi.amount IS NOT NULL;
    END IF;
END//
DELIMITER ;
CALL backfill_legacy_payment_allocations();
DROP PROCEDURE IF EXISTS backfill_legacy_payment_allocations;

-- Unique references are enforced when the corresponding table is available.
DROP PROCEDURE IF EXISTS add_financial_unique_index_if_missing;
DELIMITER //
CREATE PROCEDURE add_financial_unique_index_if_missing(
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
            CONCAT('ALTER TABLE ', table_name, ' ADD UNIQUE INDEX ', index_name, ' ', index_columns)
        )
    );
    PREPARE statement FROM @sql;
    EXECUTE statement;
    DEALLOCATE PREPARE statement;
END//
DELIMITER ;

CALL add_financial_unique_index_if_missing('payments', 'uq_payments_idempotency', '(idempotency_key)');
CALL add_financial_unique_index_if_missing('payments', 'uq_payments_transaction_reference', '(transaction_reference)');
CALL add_financial_unique_index_if_missing('invoices', 'uq_invoices_number', '(invoice_number)');
DROP PROCEDURE IF EXISTS add_financial_unique_index_if_missing;
