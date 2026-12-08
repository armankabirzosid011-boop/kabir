-- Central doctor identity migration
-- Additive only. Run manually after backup and reconciliation review.

ALTER TABLE doctor_profiles
  ADD COLUMN IF NOT EXISTS user_id BIGINT UNSIGNED NULL AFTER doctor_key,
  ADD COLUMN IF NOT EXISTS suspended_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS suspended_by BIGINT UNSIGNED NULL;

SET @doctor_profile_user_index_exists := (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'doctor_profiles'
    AND INDEX_NAME = 'uq_doctor_profile_user'
);
SET @doctor_profile_user_index_sql := IF(
  @doctor_profile_user_index_exists = 0,
  'ALTER TABLE doctor_profiles ADD UNIQUE INDEX uq_doctor_profile_user (user_id)',
  'SELECT 1'
);
PREPARE doctor_profile_user_index_stmt FROM @doctor_profile_user_index_sql;
EXECUTE doctor_profile_user_index_stmt;
DEALLOCATE PREPARE doctor_profile_user_index_stmt;

SET @doctor_profile_user_fk_exists := (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'doctor_profiles'
    AND CONSTRAINT_NAME = 'fk_doctor_profile_user'
);
SET @doctor_profile_user_fk_sql := IF(
  @doctor_profile_user_fk_exists = 0,
  'ALTER TABLE doctor_profiles ADD CONSTRAINT fk_doctor_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE doctor_profile_user_fk_stmt FROM @doctor_profile_user_fk_sql;
EXECUTE doctor_profile_user_fk_stmt;
DEALLOCATE PREPARE doctor_profile_user_fk_stmt;

ALTER TABLE doctor_cvs
  ADD COLUMN IF NOT EXISTS doctor_profile_id BIGINT UNSIGNED NULL AFTER doctor_key;

-- Conservative exact-key backfill only. Duplicate or ambiguous matches remain NULL.
UPDATE doctor_cvs cv
JOIN doctor_profiles dp
  ON dp.doctor_key = cv.doctor_key
 AND dp.deleted_at IS NULL
SET cv.doctor_profile_id = dp.id
WHERE cv.doctor_profile_id IS NULL
  AND (
    SELECT COUNT(*)
    FROM doctor_profiles exact
    WHERE exact.doctor_key = cv.doctor_key
      AND exact.deleted_at IS NULL
  ) = 1;

SET @doctor_cv_profile_index_exists := (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'doctor_cvs'
    AND INDEX_NAME = 'ix_doctor_cv_profile'
);
SET @doctor_cv_profile_index_sql := IF(
  @doctor_cv_profile_index_exists = 0,
  'ALTER TABLE doctor_cvs ADD INDEX ix_doctor_cv_profile (doctor_profile_id)',
  'SELECT 1'
);
PREPARE doctor_cv_profile_index_stmt FROM @doctor_cv_profile_index_sql;
EXECUTE doctor_cv_profile_index_stmt;
DEALLOCATE PREPARE doctor_cv_profile_index_stmt;
