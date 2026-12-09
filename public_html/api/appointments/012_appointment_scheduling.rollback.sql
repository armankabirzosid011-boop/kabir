-- Rollback for 012. Run only after confirming no application dependency remains.

DROP TABLE IF EXISTS doctor_schedule_exceptions;
DROP TABLE IF EXISTS doctor_schedules;
DROP INDEX ux_appointments_idempotency ON appointments;
ALTER TABLE appointments DROP COLUMN IF EXISTS idempotency_key;
