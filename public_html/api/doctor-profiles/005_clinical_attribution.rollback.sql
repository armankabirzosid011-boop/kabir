-- Rollback explicit attribution columns only.

ALTER TABLE prescriptions
  DROP COLUMN IF EXISTS prescribing_doctor_profile_id,
  DROP COLUMN IF EXISTS signing_doctor_profile_id;
ALTER TABLE investigations DROP COLUMN IF EXISTS ordering_doctor_profile_id;
ALTER TABLE visits DROP COLUMN IF EXISTS responsible_doctor_profile_id;
ALTER TABLE ward_rounds DROP COLUMN IF EXISTS responsible_doctor_profile_id;
ALTER TABLE admissions DROP COLUMN IF EXISTS responsible_doctor_profile_id;
