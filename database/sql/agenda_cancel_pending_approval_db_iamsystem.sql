-- Agenda (AGD) no longer uses approval: cancel the approval lines still pending.
-- Database: db_iamsystem (pgsql2). Run on live after deploying the code.

-- 1. Check first (511 rows on live on 2026-12-17)
SELECT count(*) FROM tr_approval WHERE aprv_doctype = 'AGD' AND status = 'P';

-- 2. Cancel them
UPDATE tr_approval
   SET status = 'X', updated_by = 'system', updated_at = now()
 WHERE aprv_doctype = 'AGD' AND status = 'P';
