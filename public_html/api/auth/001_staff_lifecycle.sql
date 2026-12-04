-- Staff authentication lifecycle migration. Safe to run repeatedly only via a MySQL client.
-- Existing password hashes and IDs are preserved.

ALTER TABLE users MODIFY registration_status
  ENUM('approved','pending','rejected','suspended','deactivated')
  NOT NULL DEFAULT 'approved';

ALTER TABLE users ADD COLUMN IF NOT EXISTS rejection_reason VARCHAR(1000) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS suspended_by BIGINT UNSIGNED NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS suspended_at DATETIME NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS deactivated_by BIGINT UNSIGNED NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS deactivated_at DATETIME NULL;

ALTER TABLE user_sessions ADD COLUMN IF NOT EXISTS token_hash CHAR(64) NULL;
ALTER TABLE admin_sessions ADD COLUMN IF NOT EXISTS token_hash CHAR(64) NULL;
ALTER TABLE patient_sessions ADD COLUMN IF NOT EXISTS token_hash CHAR(64) NULL;

CREATE INDEX IF NOT EXISTS ix_users_registration_status ON users(registration_status, is_active);
