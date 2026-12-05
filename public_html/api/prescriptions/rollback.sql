-- Reversible rollback for the prescription centralization migration.
-- Review and back up before use. Historical prescription and medication rows
-- and medication administrations are not deleted.

DROP TABLE IF EXISTS medication_administrations;
DROP TABLE IF EXISTS prescription_events;

-- Added workflow columns are retained as NULL/empty rather than dropped so
-- historical data is not destroyed during initial rollback.
