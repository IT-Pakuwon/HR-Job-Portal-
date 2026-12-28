-- Housekeeping + Security daily report: Outsource Contract head count per position (Actual - Contract = Diff), same as Daily Parking.
-- Run on db_opsys_test (pgsql7) first; run on live before deploy.
ALTER TABLE tr_hk_daily_manpower_note ADD COLUMN IF NOT EXISTS existing_total integer;
ALTER TABLE tr_sc_daily_manpower_note ADD COLUMN IF NOT EXISTS existing_total integer;
