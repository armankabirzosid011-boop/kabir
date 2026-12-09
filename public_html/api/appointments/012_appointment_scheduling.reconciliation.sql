-- Read-only reconciliation checks for 012.

SELECT 'appointments_missing_idempotency' AS check_name,
       COUNT(*) AS issue_count
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA=DATABASE()
  AND TABLE_NAME='appointments'
  AND COLUMN_NAME='idempotency_key'
HAVING COUNT(*)=0;

SELECT 'schedules_missing' AS check_name,
       COUNT(*) AS issue_count
FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE()
  AND TABLE_NAME='doctor_schedules'
HAVING COUNT(*)=0;

SELECT 'schedule_exceptions_missing' AS check_name,
       COUNT(*) AS issue_count
FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE()
  AND TABLE_NAME='doctor_schedule_exceptions'
HAVING COUNT(*)=0;
