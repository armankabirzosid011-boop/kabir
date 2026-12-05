CREATE TABLE IF NOT EXISTS ward_rounds (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id BIGINT UNSIGNED NOT NULL,
  admission_id BIGINT UNSIGNED NULL,
  doctor_id BIGINT UNSIGNED NOT NULL,
  round_at DATETIME NOT NULL,
  general_condition VARCHAR(255) NULL,
  subjective TEXT NULL,
  examination TEXT NULL,
  progress TEXT NULL,
  assessment TEXT NULL,
  treatment_plan TEXT NULL,
  investigation_recommendations TEXT NULL,
  follow_up_plan TEXT NULL,
  additional_instructions TEXT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'draft',
  finalized_at DATETIME NULL,
  finalized_by BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_ward_round_admission_status (admission_id, status),
  KEY ix_ward_round_patient_round_at (patient_id, round_at),
  KEY ix_ward_round_doctor_round_at (doctor_id, round_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ward_round_amendments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ward_round_id BIGINT UNSIGNED NOT NULL,
  amendment TEXT NOT NULL,
  amended_content LONGTEXT NULL,
  amended_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_ward_round_amendments_round (ward_round_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
