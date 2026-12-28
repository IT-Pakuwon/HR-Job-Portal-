-- Daily Parking / Housekeeping / Security: Draft is now 'H' (like SPPB), Revise is 'D'.
-- Run once on db_opsys (pgsql7). Order matters: old Draft D -> H first, then the short-lived V -> D.
BEGIN;
UPDATE tr_pkr_daily SET status = 'H' WHERE status = 'D';
UPDATE tr_hk_daily  SET status = 'H' WHERE status = 'D';
UPDATE tr_sc_daily  SET status = 'H' WHERE status = 'D';
UPDATE tr_pkr_daily SET status = 'D' WHERE status = 'V';
UPDATE tr_hk_daily  SET status = 'D' WHERE status = 'V';
UPDATE tr_sc_daily  SET status = 'D' WHERE status = 'V';
COMMIT;
