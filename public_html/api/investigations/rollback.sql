-- Reversible investigation centralization rollback
-- Run only after reviewing deployment. Historical investigation rows and results are preserved.

DROP TABLE IF EXISTS investigation_result_versions;
DROP TABLE IF EXISTS investigation_samples;
DROP TABLE IF EXISTS investigation_events;
DROP TABLE IF EXISTS investigation_catalogue;

-- Workflow columns and historical values are intentionally retained.
