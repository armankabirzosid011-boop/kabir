-- Version 1: database-backed Clinic Gallery.
-- Apply before deploying the new gallery endpoints. Existing site_settings are
-- intentionally untouched so legacy Base64 photos remain recoverable.

CREATE TABLE IF NOT EXISTS clinic_gallery_categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(500) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY ux_clinic_gallery_category_name (name),
  KEY ix_clinic_gallery_category_order (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clinic_gallery_images (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  legacy_source_id VARCHAR(191) NULL,
  title VARCHAR(255) NOT NULL DEFAULT '',
  caption TEXT NULL,
  caption_bn TEXT NULL,
  alt_text VARCHAR(255) NULL,
  category_id BIGINT UNSIGNED NULL,
  image_path VARCHAR(500) NOT NULL,
  thumbnail_path VARCHAR(500) NULL,
  original_filename VARCHAR(255) NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
  image_width INT UNSIGNED NOT NULL DEFAULT 0,
  image_height INT UNSIGNED NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  uploaded_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY ux_clinic_gallery_legacy_source (legacy_source_id),
  KEY ix_clinic_gallery_public_order (is_published, sort_order, id),
  KEY ix_clinic_gallery_category (category_id),
  KEY ix_clinic_gallery_featured (is_published, is_featured),
  KEY ix_clinic_gallery_created (created_at),
  CONSTRAINT fk_clinic_gallery_category
    FOREIGN KEY (category_id) REFERENCES clinic_gallery_categories (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clinic_gallery_audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  image_id BIGINT UNSIGNED NULL,
  admin_user_id BIGINT UNSIGNED NULL,
  action VARCHAR(40) NOT NULL,
  old_values JSON NULL,
  new_values JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_clinic_gallery_audit_image (image_id, created_at),
  KEY ix_clinic_gallery_audit_admin (admin_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO clinic_gallery_categories (name, sort_order, is_active) VALUES
  ('Clinic Interior', 10, 1),
  ('Reception', 20, 1),
  ('Consultation Rooms', 30, 1),
  ('Medical Facilities', 40, 1),
  ('Diagnostic Facilities', 50, 1),
  ('Treatment Facilities', 60, 1),
  ('Patient Care', 70, 1),
  ('Clinic Activities', 80, 1),
  ('Events', 90, 1),
  ('Other', 100, 1);
