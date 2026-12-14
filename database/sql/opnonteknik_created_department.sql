-- Department of the user who created the report (anyone can add a Daily Parking / Housekeeping report).
-- Run on db_opsys_test (pgsql7); live pending.
ALTER TABLE tr_pkr_daily ADD COLUMN IF NOT EXISTS created_department varchar(100);
ALTER TABLE tr_hk_daily  ADD COLUMN IF NOT EXISTS created_department varchar(100);
