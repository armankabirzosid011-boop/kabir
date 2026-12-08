-- Explicit clinical attribution semantics
-- Additive only. Run only after 003 and 004 reconciliation.

ALTER TABLE prescriptions
  ADD COLUMN IF NOT EXISTS prescribing_doctor_profile_id BIGINT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS signing_doctor_profile_id BIGINT UNSIGNED NULL;

ALTER TABLE investigations
  ADD COLUMN IF NOT EXISTS ordering_doctor_profile_id BIGINT UNSIGNED NULL;

ALTER TABLE visits
  ADD COLUMN IF NOT EXISTS responsible_doctor_profile_id BIGINT UNSIGNED NULL;

ALTER TABLE ward_rounds
  ADD COLUMN IF NOT EXISTS responsible_doctor_profile_id BIGINT UNSIGNED NULL;

ALTER TABLE admissions
  ADD COLUMN IF NOT EXISTS responsible_doctor_profile_id BIGINT UNSIGNED NULL;

-- Backfill only where exactly one profile is unambiguously linked to the legacy user.
UPDATE prescriptions p
JOIN doctor_profiles dp ON dp.user_id=p.prescribed_by
SET p.prescribing_doctor_profile_id=dp.id
WHERE p.prescribing_doctor_profile_id IS NULL
  AND p.prescribed_by IS NOT NULL
  AND dp.deleted_at IS NULL
  AND (SELECT COUNT(*) FROM doctor_profiles x WHERE x.user_id=p.prescribed_by AND x.deleted_at IS NULL)=1;

UPDATE prescriptions p
JOIN doctor_profiles dp ON dp.user_id=p.signed_by
SET p.signing_doctor_profile_id=dp.id
WHERE p.signing_doctor_profile_id IS NULL
  AND p.signed_by IS NOT NULL
  AND dp.deleted_at IS NULL
  AND (SELECT COUNT(*) FROM doctor_profiles x WHERE x.user_id=p.signed_by AND x.deleted_at IS NULL)=1;

UPDATE investigations i
JOIN doctor_profiles dp ON dp.user_id=i.ordered_by
SET i.ordering_doctor_profile_id=dp.id
WHERE i.ordering_doctor_profile_id IS NULL
  AND i.ordered_by IS NOT NULL
  AND dp.deleted_at IS NULL
  AND (SELECT COUNT(*) FROM doctor_profiles x WHERE x.user_id=i.ordered_by AND x.deleted_at IS NULL)=1;

UPDATE ward_rounds w
JOIN doctor_profiles dp ON dp.user_id=w.doctor_id
SET w.responsible_doctor_profile_id=dp.id
WHERE w.responsible_doctor_profile_id IS NULL
  AND w.doctor_id IS NOT NULL
  AND dp.deleted_at IS NULL
  AND (SELECT COUNT(*) FROM doctor_profiles x WHERE x.user_id=w.doctor_id AND x.deleted_at IS NULL)=1;

UPDATE admissions a
JOIN doctor_profiles dp ON dp.user_id=a.admitting_doctor
SET a.responsible_doctor_profile_id=dp.id
WHERE a.responsible_doctor_profile_id IS NULL
  AND a.admitting_doctor IS NOT NULL
  AND dp.deleted_at IS NULL
  AND (SELECT COUNT(*) FROM doctor_profiles x WHERE x.user_id=a.admitting_doctor AND x.deleted_at IS NULL)=1;

CREATE INDEX IF NOT EXISTS ix_prescriptions_prescribing_doctor ON prescriptions (prescribing_doctor_profile_id);
CREATE INDEX IF NOT EXISTS ix_prescriptions_signing_doctor ON prescriptions (signing_doctor_profile_id);
CREATE INDEX IF NOT EXISTS ix_investigations_ordering_doctor ON investigations (ordering_doctor_profile_id);
CREATE INDEX IF NOT EXISTS ix_visits_responsible_doctor ON visits (responsible_doctor_profile_id);
CREATE INDEX IF NOT EXISTS ix_ward_rounds_responsible_doctor ON ward_rounds (responsible_doctor_profile_id);
CREATE INDEX IF NOT EXISTS ix_admissions_responsible_doctor ON admissions (responsible_doctor_profile_id);
