CREATE TABLE IF NOT EXISTS doctor_cvs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doctor_key VARCHAR(50) NOT NULL,
  doctor_name_en VARCHAR(255) NOT NULL,
  doctor_name_bn VARCHAR(255) NULL,
  pdf_path VARCHAR(500) NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  display_order INT NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_doctor_cv_key (doctor_key),
  KEY idx_doctor_cv_public (is_published, is_visible, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctor_cv_qualifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doctor_cv_id BIGINT UNSIGNED NOT NULL,
  degree VARCHAR(255) NOT NULL,
  institution VARCHAR(255) NULL,
  year VARCHAR(30) NULL,
  display_order INT NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_cv_qualification_order (doctor_cv_id, display_order),
  CONSTRAINT fk_cv_qualification_cv FOREIGN KEY (doctor_cv_id) REFERENCES doctor_cvs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctor_cv_experience (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doctor_cv_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  institution VARCHAR(255) NULL,
  period VARCHAR(255) NULL,
  display_order INT NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_cv_experience_order (doctor_cv_id, display_order),
  CONSTRAINT fk_cv_experience_cv FOREIGN KEY (doctor_cv_id) REFERENCES doctor_cvs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctor_cv_publications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doctor_cv_id BIGINT UNSIGNED NOT NULL,
  text VARCHAR(1000) NOT NULL,
  display_order INT NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_cv_publication_order (doctor_cv_id, display_order),
  CONSTRAINT fk_cv_publication_cv FOREIGN KEY (doctor_cv_id) REFERENCES doctor_cvs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctor_cv_awards (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doctor_cv_id BIGINT UNSIGNED NOT NULL,
  text VARCHAR(1000) NOT NULL,
  display_order INT NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_cv_award_order (doctor_cv_id, display_order),
  CONSTRAINT fk_cv_award_cv FOREIGN KEY (doctor_cv_id) REFERENCES doctor_cvs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctor_cv_memberships (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doctor_cv_id BIGINT UNSIGNED NOT NULL,
  text VARCHAR(1000) NOT NULL,
  display_order INT NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_cv_membership_order (doctor_cv_id, display_order),
  CONSTRAINT fk_cv_membership_cv FOREIGN KEY (doctor_cv_id) REFERENCES doctor_cvs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
