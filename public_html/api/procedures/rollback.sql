-- Reversible Procedure Payment rollback
-- Historical procedure orders and central financial records are preserved.
DROP TABLE IF EXISTS procedure_financial_links;
DROP TABLE IF EXISTS procedure_orders;
DROP TABLE IF EXISTS procedure_catalogue;
