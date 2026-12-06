CREATE TABLE IF NOT EXISTS patient_handovers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id INT UNSIGNED NOT NULL,
    admission_id INT UNSIGNED NULL,
    handover_type VARCHAR(32) NOT NULL,
    shift_type VARCHAR(32) NOT NULL,
    shift_start DATETIME NULL,
    shift_end DATETIME NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'draft',
    given_by_user_id INT UNSIGNED NULL,
    taken_by_user_id INT UNSIGNED NULL,
    acknowledged_at DATETIME NULL,
    acknowledged_by INT UNSIGNED NULL,
    content_json JSON NULL,
    submitted_at DATETIME NULL,
    finalized_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_handover_patient_status (patient_id,status),
    KEY idx_handover_admission (admission_id),
    KEY idx_handover_given (given_by_user_id),
    KEY idx_handover_taken (taken_by_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patient_handover_tasks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    handover_id BIGINT UNSIGNED NOT NULL,
    source_type VARCHAR(32) NOT NULL DEFAULT 'handover',
    source_id BIGINT UNSIGNED NULL,
    task_name VARCHAR(255) NOT NULL,
    task_type VARCHAR(32) NOT NULL DEFAULT 'task',
    assigned_role VARCHAR(32) NULL,
    due_at DATETIME NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'pending',
    carried_over_from_id BIGINT UNSIGNED NULL,
    completed_at DATETIME NULL,
    completed_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_handover_task_handover_status (handover_id,status),
    KEY idx_handover_task_source (source_type,source_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patient_handover_acknowledgments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    handover_id BIGINT UNSIGNED NOT NULL,
    acknowledged_by INT UNSIGNED NOT NULL,
    acknowledgment_role VARCHAR(32) NULL,
    acknowledged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY ux_handover_acknowledgment (handover_id,acknowledged_by),
    KEY idx_handover_acknowledgment_handover (handover_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
