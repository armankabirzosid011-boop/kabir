<?php
/**
 * Idempotent central appointment schema migration.
 * Run once by an authenticated administrator.
 */
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
requireAdmin();
requireCsrfToken();

$db = Database::getInstance();
$columns = [
    'patient_id' => 'BIGINT UNSIGNED NULL',
    'request_number' => 'VARCHAR(32) NULL',
    'booking_source' => "VARCHAR(32) NOT NULL DEFAULT 'staff'",
    'chamber_id' => 'BIGINT UNSIGNED NULL',
    'chamber_name' => 'VARCHAR(255) NULL',
    'cancellation_reason' => 'VARCHAR(500) NULL',
    'confirmed_at' => 'DATETIME NULL',
    'cancelled_at' => 'DATETIME NULL',
];
$added = [];
foreach ($columns as $column => $definition) {
    $check = $db->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS '
        . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'appointments\' AND COLUMN_NAME = :column'
    );
    $check->execute([':column' => $column]);
    if ((int) $check->fetchColumn() === 0) {
        $db->exec("ALTER TABLE appointments ADD COLUMN `{$column}` {$definition}");
        $added[] = $column;
    }
}

$ddl = [
    "CREATE TABLE IF NOT EXISTS appointment_status_history (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        appointment_id BIGINT UNSIGNED NOT NULL,
        old_status VARCHAR(32) NULL,
        new_status VARCHAR(32) NOT NULL,
        changed_by BIGINT UNSIGNED NULL,
        change_reason VARCHAR(500) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY ix_appointment_status_history_appointment (appointment_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS appointment_number_sequences (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        sequence_month CHAR(6) NOT NULL,
        last_number INT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY ux_appointment_sequence_month (sequence_month)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS appointment_notifications (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        appointment_id BIGINT UNSIGNED NOT NULL,
        patient_id BIGINT UNSIGNED NULL,
        channel VARCHAR(32) NOT NULL,
        event_type VARCHAR(32) NOT NULL,
        recipient VARCHAR(100) NOT NULL,
        template_name VARCHAR(100) NULL,
        message_text TEXT NULL,
        delivery_status VARCHAR(32) NOT NULL DEFAULT 'pending',
        provider VARCHAR(100) NULL,
        provider_message_id VARCHAR(255) NULL,
        error_message TEXT NULL,
        sent_at DATETIME NULL,
        retry_count INT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY ix_appointment_notifications_status (delivery_status, created_at),
        KEY ix_appointment_notifications_appointment (appointment_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];
foreach ($ddl as $statement) {
    $db->exec($statement);
}

$requestIndex = $db->query(
    'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS '
    . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'appointments\' AND INDEX_NAME = \'ux_appointments_request_number\''
)->fetchColumn();
if ((int) $requestIndex === 0) {
    $db->exec('CREATE UNIQUE INDEX ux_appointments_request_number ON appointments (request_number)');
}

$serialIndex = $db->query(
    'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS '
    . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'appointments\' AND INDEX_NAME = \'ix_appointments_doctor_date_serial\''
)->fetchColumn();
if ((int) $serialIndex === 0) {
    $db->exec(
        'CREATE INDEX ix_appointments_doctor_date_serial '
        . 'ON appointments (doctor_id, appointment_date, serial_number)'
    );
}

successResponse(['added_columns' => $added], 'Central appointment migration completed');
