-- Central canonical doctor relationship for clinical modules
-- Additive only. Run manually after 003_central_doctor_identity.sql,
-- reconciliation review, backup, and staging validation.

ALTER TABLE appointments ADD COLUMN IF NOT EXISTS doctor_profile_id BIGINT UNSIGNED NULL;
-- Reuse canonical links only when exactly one doctor profile is linked to the legacy user ID.
UPDATE appointments a
JOIN doctor_profiles dp ON dp.user_id=a.doctor_id
SET a.doctor_profile_id=dp.id
WHERE a.doctor_profile_id IS NULL
  AND dp.deleted_at IS NULL
  AND dp.suspended_at IS NULL
  AND dp.status='published'
  AND (SELECT COUNT(*) FROM doctor_profiles p WHERE p.user_id=a.doctor_id AND p.deleted_at IS NULL)=1;

CREATE INDEX IF NOT EXISTS ix_appointments_doctor_profile ON appointments (doctor_profile_id);
CREATE INDEX IF NOT EXISTS ix_admissions_doctor_profile ON admissions (doctor_profile_id);
