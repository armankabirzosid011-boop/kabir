-- Rollback for 004_central_clinical_doctor_identity.sql
-- Legacy doctor/account fields remain unchanged.

ALTER TABLE appointments DROP COLUMN IF EXISTS doctor_profile_id;
