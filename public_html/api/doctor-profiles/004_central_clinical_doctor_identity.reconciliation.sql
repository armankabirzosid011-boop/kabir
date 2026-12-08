-- Read-only reconciliation for 004 central clinical doctor identity

SELECT 'unlinked_profile' AS finding, dp.id AS doctor_id, dp.name, dp.user_id
FROM doctor_profiles dp
WHERE dp.deleted_at IS NULL AND dp.user_id IS NULL;

SELECT 'doctor_account_without_profile' AS finding, u.id AS user_id, u.full_name, u.email
FROM users u
LEFT JOIN doctor_profiles dp ON dp.user_id=u.id AND dp.deleted_at IS NULL
WHERE u.role IN ('doctor','consultant_doctor','assistant_professor','associate_professor','professor',
                 'medical_officer','assistant_registrar','registrar','intern_doctor')
  AND dp.id IS NULL;

SELECT 'appointment_legacy_unmapped' AS finding, a.id AS record_id, a.doctor_id AS legacy_user_id
FROM appointments a
WHERE a.doctor_id IS NULL OR a.doctor_profile_id IS NULL;

