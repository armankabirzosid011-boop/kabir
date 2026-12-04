-- Central appointment system migration
-- Safe to run repeatedly with CREATE TABLE IF NOT EXISTS.

ALTER TABLE appointments ADD COLUMN IF NOT EXISTS patient_id BIGINT UNSIGNED NULL;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS request_number VARCHAR(32) NULL;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS booking_source VARCHAR(32) NOT NULL DEFAULT 'staff';
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS chamber_id BIGINT UNSIGNED NULL;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS chamber_name VARCHAR(255) NULL;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS cancellation_reason VARCHAR(500) NULL;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS confirmed_at DATETIME NULL;
ALTER TABLE appointments ADD COLUMN IF NOT EXISTS cancelled_at DATETIME NULL;

CREATE UNIQUE INDEX IF NOT EXISTS ux_appointments_request_number ON appointments (request_number);
CREATE INDEX IF NOT EXISTS ix_appointments_patient_doctor_date ON appointments (patient_id, doctor_id, appointment_date);

CREATE TABLE IF NOT EXISTS appointment_status_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  appointment_id BIGINT UNSIGNED NOT NULL,
  old_status VARCHAR(32) NULL,
  new_status VARCHAR(32) NOT NULL,
  changed_by BIGINT UNSIGNED NULL,
  change_reason VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_appointment_status_history_appointment (appointment_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointment_number_sequences (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sequence_month CHAR(6) NOT NULL,
  last_number INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY ux_appointment_sequence_month (sequence_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointment_notifications (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointment_settings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  setting_key VARCHAR(100) NOT NULL,
  setting_value JSON NULL,
  updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY ux_appointment_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
