<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
requirePermission('manage_appointment_fee');

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    $db->exec("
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $db->exec("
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
            UNIQUE KEY uq_appointment_financial_invoice (invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $columns = [
        'fee_snapshot' => 'DECIMAL(12,2) NULL',
        'fee_category' => 'VARCHAR(32) NULL',
        'fee_config_id' => 'INT UNSIGNED NULL',
        'currency' => "VARCHAR(8) NOT NULL DEFAULT 'BDT'",
    ];
    $existing = $db->query("SHOW COLUMNS FROM appointments")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($columns as $column => $definition) {
        if (!in_array($column, $existing, true)) {
            $db->exec("ALTER TABLE appointments ADD COLUMN {$column} {$definition}");
        }
    }

    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'appointment_payments', null, null, ['migration' => 'appointment payment centralization']);
    successResponse(['migrated' => true], 'Appointment Payment migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Appointment payment migration failed: ' . $e->getMessage());
    errorResponse('Appointment payment migration failed.', 500);
}
