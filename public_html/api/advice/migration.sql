CREATE TABLE IF NOT EXISTS patient_advice_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id INT UNSIGNED NOT NULL,
    template_id BIGINT UNSIGNED NULL,
    title VARCHAR(255) NOT NULL,
    content_snapshot LONGTEXT NOT NULL,
    category VARCHAR(64) NULL,
    created_by INT UNSIGNED NOT NULL,
    assigned_at DATETIME NULL,
    visible_from DATETIME NULL,
    expires_at DATETIME NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'draft',
    published_at DATETIME NULL,
    current_version INT UNSIGNED NOT NULL DEFAULT 1,
    withdrawn_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_advice_patient_status (patient_id, status),
    KEY idx_advice_published (published_at),
    KEY idx_advice_template (template_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patient_advice_revisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    advice_id BIGINT UNSIGNED NOT NULL,
    version INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content_snapshot LONGTEXT NOT NULL,
    category VARCHAR(64) NULL,
    changed_by INT UNSIGNED NOT NULL,
    change_note VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY ux_advice_revision (advice_id, version),
    KEY idx_advice_revision_advice (advice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patient_advice_templates (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(64) NULL,
    content LONGTEXT NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'draft',
    published_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_advice_template_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

