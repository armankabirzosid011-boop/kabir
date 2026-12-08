-- Rollback for 003_central_doctor_identity.sql
-- Review and backup first. This only removes newly added identity linkage columns.

ALTER TABLE doctor_cvs DROP COLUMN IF EXISTS doctor_profile_id;

ALTER TABLE doctor_profiles DROP FOREIGN KEY IF EXISTS fk_doctor_profile_user;
ALTER TABLE doctor_profiles DROP INDEX IF EXISTS uq_doctor_profile_user;
ALTER TABLE doctor_profiles
  DROP COLUMN IF EXISTS user_id,
  DROP COLUMN IF EXISTS suspended_at,
  DROP COLUMN IF EXISTS suspended_by;
