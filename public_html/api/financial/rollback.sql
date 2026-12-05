-- Reversible central Payments rollback
-- Historical payments, invoices and legacy allocations are preserved.
DROP TABLE IF EXISTS financial_refunds;
DROP TABLE IF EXISTS financial_receipts;
DROP TABLE IF EXISTS payment_allocations;
