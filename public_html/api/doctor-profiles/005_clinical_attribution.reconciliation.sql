-- Read-only reconciliation for explicit attribution.

SELECT 'prescription_prescribing_unmapped' AS finding, p.id AS record_id,
       p.prescribed_by AS legacy_user_id
FROM prescriptions p
WHERE p.prescribed_by IS NOT NULL AND p.prescribing_doctor_profile_id IS NULL;

SELECT 'prescription_signing_unmapped' AS finding, p.id AS record_id,
       p.signed_by AS legacy_user_id
FROM prescriptions p
WHERE p.signed_by IS NOT NULL AND p.signing_doctor_profile_id IS NULL;

SELECT 'investigation_ordering_unmapped' AS finding, i.id AS record_id,
       i.ordered_by AS legacy_user_id
FROM investigations i
WHERE i.ordered_by IS NOT NULL AND i.ordering_doctor_profile_id IS NULL;

SELECT 'visit_responsible_unknown' AS finding, v.id AS record_id, v.created_by AS author_user_id
FROM visits v
WHERE v.responsible_doctor_profile_id IS NULL;

SELECT 'ward_round_responsible_unmapped' AS finding, w.id AS record_id,
       w.doctor_id AS legacy_user_id
FROM ward_rounds w
WHERE w.doctor_id IS NOT NULL AND w.responsible_doctor_profile_id IS NULL;

SELECT 'admission_responsible_unmapped' AS finding, a.id AS record_id,
       a.admitting_doctor AS legacy_user_id
FROM admissions a
WHERE a.admitting_doctor IS NOT NULL AND a.responsible_doctor_profile_id IS NULL;
