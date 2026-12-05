-- Reversible dedicated staff operations rollback.
-- Existing users and user_sessions are preserved.
DROP TABLE IF EXISTS staff_leave_requests;
DROP TABLE IF EXISTS staff_attendance;
DROP TABLE IF EXISTS staff_shifts;
DROP TABLE IF EXISTS staff_profiles;
