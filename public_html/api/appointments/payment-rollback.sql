-- Reversible Appointment Payment rollback
-- Historical appointment records and central financial records are preserved.
DROP TABLE IF EXISTS appointment_financial_links;
DROP TABLE IF EXISTS appointment_fee_config;
