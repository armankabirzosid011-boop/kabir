CREATE TABLE IF NOT EXISTS hero_section_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  version_number INT UNSIGNED NOT NULL,
  hero_data JSON NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  published_by BIGINT UNSIGNED NULL,
  published_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hero_version_number (version_number),
  KEY idx_hero_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
