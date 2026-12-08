-- Read-only reconciliation report for central doctor identity
-- Run after backup and migration; do not execute UPDATE/DELETE statements.

SELECT dp.id AS doctor_id, dp.doctor_key, dp.name, dp.slug,
       dp.user_id,
       COUNT(u.id) AS matching_account_count
FROM doctor_profiles dp
LEFT JOIN users u ON u.id = dp.user_id
WHERE dp.deleted_at IS NULL
GROUP BY dp.id, dp.doctor_key, dp.name, dp.slug, dp.user_id
HAVING dp.user_id IS NULL
   AND COUNT(u.id) = 0;

SELECT dp.id AS doctor_id, dp.name, dp.slug, dp.user_id,
       u.email, u.full_name, u.role, u.registration_status
FROM doctor_profiles dp
LEFT JOIN users u ON u.id = dp.user_id
WHERE dp.deleted_at IS NULL
  AND dp.user_id IS NOT NULL
  AND u.id IS NULL;

SELECT LOWER(TRIM(name)) AS normalized_name,
       COUNT(*) AS profile_count,
       GROUP_CONCAT(id ORDER BY id) AS doctor_ids,
       GROUP_CONCAT(slug ORDER BY id) AS slugs
FROM doctor_profiles
WHERE deleted_at IS NULL
GROUP BY LOWER(TRIM(name))
HAVING COUNT(*) > 1;

SELECT dp.id AS doctor_id, dp.name, dp.slug, dp.doctor_key,
       u.id AS linked_user_id, u.email, u.full_name, u.role
FROM users u
JOIN doctor_profiles dp ON dp.user_id = u.id
WHERE dp.deleted_at IS NULL
ORDER BY u.id, dp.id;

SELECT dc.id AS chamber_id, dc.doctor_profile_id,
       dp.name AS profile_name
FROM doctor_chambers dc
LEFT JOIN doctor_profiles dp ON dp.id = dc.doctor_profile_id
WHERE dp.id IS NULL;

SELECT cv.id AS cv_id, cv.doctor_key, cv.doctor_profile_id,
       dp.name AS profile_name
FROM doctor_cvs cv
LEFT JOIN doctor_profiles dp ON dp.id = cv.doctor_profile_id
WHERE cv.doctor_profile_id IS NOT NULL
  AND dp.id IS NULL;
