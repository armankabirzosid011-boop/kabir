-- Additive migration for the existing patient_health_submissions table.
-- Backup the database before applying it.

ALTER TABLE patient_health_submissions
    ADD COLUMN IF NOT EXISTS title VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS submitted_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS submitted_by_user_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS linked_record_type VARCHAR(32) NULL,
    ADD COLUMN IF NOT EXISTS linked_record_id BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS correction_of_id BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS withdrawn_at DATETIME NULL;

UPDATE patient_health_submissions
SET submitted_at = COALESCE(submitted_at, created_at)
WHERE submitted_at IS NULL;

