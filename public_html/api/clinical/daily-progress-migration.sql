ALTER TABLE clinical_notes
    ADD COLUMN IF NOT EXISTS admission_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS note_date DATE NULL,
    ADD COLUMN IF NOT EXISTS state VARCHAR(32) NOT NULL DEFAULT 'none',
    ADD COLUMN IF NOT EXISTS finalized_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS finalized_by INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS deleted_by INT UNSIGNED NULL;
ALTER TABLE clinical_notes
    ADD COLUMN IF NOT EXISTS author_role VARCHAR(32) NULL,
    ADD COLUMN IF NOT EXISTS original_note_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS amended_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS amendment_reason TEXT NULL,
    ADD COLUMN IF NOT EXISTS patient_visible TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS signed_by INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS signed_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS clinical_note_revisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clinical_note_id INT UNSIGNED NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    actor_user_id INT UNSIGNED NULL,
    author_role VARCHAR(32) NULL,
    note_type VARCHAR(64) NULL,
    state VARCHAR(32) NOT NULL,
    subjective TEXT NULL,
    objective TEXT NULL,
    assessment TEXT NULL,
    plan TEXT NULL,
    additional_notes TEXT NULL,
    change_reason TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY ux_clinical_note_revision (clinical_note_id, version),
    KEY idx_clinical_note_revision_note (clinical_note_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX IF NOT EXISTS idx_clinical_notes_patient_date
    ON clinical_notes (patient_id, note_date);
CREATE INDEX IF NOT EXISTS idx_clinical_notes_admission
    ON clinical_notes (admission_id);
