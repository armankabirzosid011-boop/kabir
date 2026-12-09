-- Command 06 additive appointment scheduling and duplicate-submission support.
-- Safe forward migration only. Do not execute this file automatically.

ALTER TABLE appointments
  ADD COLUMN IF NOT EXISTS idempotency_key VARCHAR(128) NULL,
  ADD COLUMN IF NOT EXISTS chamber_id BIGINT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS chamber_name VARCHAR(255) NULL;

CREATE UNIQUE INDEX IF NOT EXISTS ux_appointments_idempotency
  ON appointments (idempotency_key);

CREATE TABLE IF NOT EXISTS doctor_schedules (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doctor_profile_id BIGINT UNSIGNED NOT NULL,
  chamber_id BIGINT UNSIGNED NULL,
  weekday TINYINT UNSIGNED NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  appointment_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  session_capacity INT UNSIGNED NOT NULL DEFAULT 1,
  effective_start_date DATE NULL,
  effective_end_date DATE NULL,
  availability_status VARCHAR(32) NOT NULL DEFAULT 'available',
  booking_limit INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_doctor_schedules_profile_day (doctor_profile_id, weekday, is_active),
  KEY ix_doctor_schedules_chamber (chamber_id),
  CONSTRAINT fk_doctor_schedules_profile
    FOREIGN KEY (doctor_profile_id) REFERENCES doctor_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_doctor_schedules_chamber
    FOREIGN KEY (chamber_id) REFERENCES doctor_chambers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctor_schedule_exceptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doctor_profile_id BIGINT UNSIGNED NOT NULL,
  chamber_id BIGINT UNSIGNED NULL,
  exception_date DATE NOT NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  exception_type VARCHAR(32) NOT NULL,
  reason VARCHAR(500) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_doctor_schedule_exception (doctor_profile_id, exception_date),
  CONSTRAINT fk_doctor_schedule_exception_profile
    FOREIGN KEY (doctor_profile_id) REFERENCES doctor_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_doctor_schedule_exception_chamber
    FOREIGN KEY (chamber_id) REFERENCES doctor_chambers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
