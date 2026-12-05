<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
requirePermission('manage_financial_configuration');

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    $db->exec("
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
            KEY idx_payment_alloc_invoice (invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $db->exec("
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $db->exec("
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
            KEY idx_financial_refunds_patient (patient_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $paymentColumns = [
        'transaction_reference' => 'VARCHAR(64) NULL',
        'external_reference' => 'VARCHAR(128) NULL',
        'source' => "VARCHAR(64) NOT NULL DEFAULT 'manual'",
        'currency' => "VARCHAR(8) NOT NULL DEFAULT 'BDT'",
        'unallocated_amount' => 'DECIMAL(12,2) NULL',
        'idempotency_key' => 'VARCHAR(128) NULL',
    ];
    $existingPayments = $db->query("SHOW COLUMNS FROM payments")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($paymentColumns as $column => $definition) {
        if (!in_array($column, $existingPayments, true)) {
            $db->exec("ALTER TABLE payments ADD COLUMN {$column} {$definition}");
        }
    }

    $invoiceColumns = [
        'due_date' => 'DATE NULL',
        'currency' => "VARCHAR(8) NOT NULL DEFAULT 'BDT'",
        'paid_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
        'due_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
        'source_module' => 'VARCHAR(64) NULL',
        'source_record_id' => 'INT UNSIGNED NULL',
    ];
    $existingInvoices = $db->query("SHOW COLUMNS FROM invoices")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($invoiceColumns as $column => $definition) {
        if (!in_array($column, $existingInvoices, true)) {
            $db->exec("ALTER TABLE invoices ADD COLUMN {$column} {$definition}");
        }
    }

    $existingItems = $db->query("SHOW COLUMNS FROM invoice_items")->fetchAll(PDO::FETCH_COLUMN);
    foreach ([
        'item_total' => 'DECIMAL(12,2) NULL',
        'discount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
        'source_module' => 'VARCHAR(64) NULL',
        'source_record_id' => 'INT UNSIGNED NULL',
        'service_date' => 'DATE NULL',
    ] as $column => $definition) {
        if (!in_array($column, $existingItems, true)) {
            $db->exec("ALTER TABLE invoice_items ADD COLUMN {$column} {$definition}");
        }
    }

    $paymentIndexes = $db->query("SHOW INDEX FROM payments")->fetchAll(PDO::FETCH_ASSOC);
    $paymentIndexNames = array_map(fn($row) => (string) $row['Key_name'], $paymentIndexes);
    if (!in_array('uq_payments_idempotency', $paymentIndexNames, true)) {
        $db->exec("CREATE UNIQUE INDEX uq_payments_idempotency ON payments(idempotency_key)");
    }
    if (!in_array('uq_payments_transaction_reference', $paymentIndexNames, true)) {
        $db->exec("CREATE UNIQUE INDEX uq_payments_transaction_reference ON payments(transaction_reference)");
    }

    $invoiceIndexes = $db->query("SHOW INDEX FROM invoices")->fetchAll(PDO::FETCH_ASSOC);
    $invoiceIndexNames = array_map(fn($row) => (string) $row['Key_name'], $invoiceIndexes);
    if (!in_array('uq_invoices_number', $invoiceIndexNames, true)) {
        $db->exec("CREATE UNIQUE INDEX uq_invoices_number ON invoices(invoice_number)");
    }

    $legacyTable = $db->query("
        SELECT COUNT(*)
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_invoices'
    ")->fetchColumn();
    if ((int) $legacyTable > 0) {
        $db->exec("
            INSERT IGNORE INTO payment_allocations
                (payment_id, invoice_id, allocated_amount, allocation_date, allocated_by)
            SELECT pi.payment_id, pi.invoice_id, pi.amount,
                   COALESCE(p.payment_date, p.created_at, NOW()), p.received_by
            FROM payment_invoices pi
            JOIN payments p ON p.id=pi.payment_id
            WHERE pi.amount IS NOT NULL
        ");
    }

    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'financial_system', null, null, ['migration' => 'central payments']);
    successResponse(['migrated' => true], 'Central financial migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Financial migration failed: ' . $e->getMessage());
    errorResponse('Financial migration failed.', 500);
}
