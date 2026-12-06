-- Procedure Payment centralization migration
-- Additive. Preserve existing historical records.

CREATE TABLE IF NOT EXISTS procedure_catalogue (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    procedure_code VARCHAR(64) NULL,
    procedure_name VARCHAR(255) NOT NULL,
    category VARCHAR(100) NULL,
    description TEXT NULL,
    default_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
    currency VARCHAR(8) NOT NULL DEFAULT 'BDT',
    department VARCHAR(100) NULL,
    provider_id INT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_procedure_code (procedure_code),
    UNIQUE KEY uq_procedure_name (procedure_name),
    KEY idx_procedure_category (category),
    KEY idx_procedure_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS procedure_orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id INT UNSIGNED NOT NULL,
    procedure_id INT UNSIGNED NULL,
    procedure_name_snapshot VARCHAR(255) NOT NULL,
    procedure_code_snapshot VARCHAR(64) NULL,
    ordering_provider_id INT UNSIGNED NULL,
    performing_provider_id INT UNSIGNED NULL,
    appointment_id INT UNSIGNED NULL,
    admission_id INT UNSIGNED NULL,
    encounter_id INT UNSIGNED NULL,
    clinical_indication TEXT NULL,
    planned_at DATETIME NULL,
    performed_at DATETIME NULL,
    clinical_status VARCHAR(32) NOT NULL DEFAULT 'ordered',
    fee_snapshot DECIMAL(12,2) NOT NULL DEFAULT 0,
    fee_config_id INT UNSIGNED NULL,
    currency VARCHAR(8) NOT NULL DEFAULT 'BDT',
    cancellation_reason TEXT NULL,
    cancellation_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
    cancelled_by INT UNSIGNED NULL,
    cancelled_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_procedure_orders_patient (patient_id),
    KEY idx_procedure_orders_procedure (procedure_id),
    KEY idx_procedure_orders_provider (performing_provider_id),
    KEY idx_procedure_orders_status (clinical_status),
    KEY idx_procedure_orders_planned (planned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS procedure_financial_links (
    procedure_order_id INT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NOT NULL,
    invoice_item_id INT UNSIGNED NULL,
    fee_snapshot DECIMAL(12,2) NOT NULL,
    currency VARCHAR(8) NOT NULL DEFAULT 'BDT',
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (procedure_order_id),
    UNIQUE KEY uq_procedure_financial_invoice (invoice_id),
    KEY idx_procedure_financial_item (invoice_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS procedure_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    procedure_order_id INT UNSIGNED NOT NULL,
    actor_user_id INT UNSIGNED NULL,
    action VARCHAR(64) NOT NULL,
    previous_status VARCHAR(32) NULL,
    new_status VARCHAR(32) NULL,
    reason TEXT NULL,
    metadata TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_procedure_events_order (procedure_order_id),
    KEY idx_procedure_events_actor (actor_user_id),
    KEY idx_procedure_events_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS procedure_documentation (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    procedure_order_id INT UNSIGNED NOT NULL,
    clinical_note_id INT UNSIGNED NULL,
    performed_at DATETIME NULL,
    performing_clinician_id INT UNSIGNED NULL,
    supporting_staff TEXT NULL,
    pre_procedure_assessment_ref VARCHAR(255) NULL,
    consent_status VARCHAR(32) NULL,
    consent_document_ref VARCHAR(500) NULL,
    findings TEXT NULL,
    technique TEXT NULL,
    outcome TEXT NULL,
    complications TEXT NULL,
    post_procedure_condition TEXT NULL,
    follow_up_instructions TEXT NULL,
    documentation_state VARCHAR(32) NOT NULL DEFAULT 'draft',
    patient_visible TINYINT(1) NOT NULL DEFAULT 0,
    original_documentation_id INT UNSIGNED NULL,
    amendment_reason TEXT NULL,
    created_by INT UNSIGNED NULL,
    finalized_by INT UNSIGNED NULL,
    finalized_at DATETIME NULL,
    amended_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_procedure_documentation_order (procedure_order_id),
    KEY idx_procedure_documentation_note (clinical_note_id),
    KEY idx_procedure_documentation_state (documentation_state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

