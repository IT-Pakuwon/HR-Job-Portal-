-- Daily Parking approval (doctype DPKR, db_das_test / pgsql5): new status codes and the "free day" index.
--   D Draft (also after Revise), P On Progress (waiting approval), C Completed (fully approved), R Rejected, X Cancelled
-- Old codes were S Submitted and C Cancelled. The status move runs only while the old index is still in place,
-- so this file can be run again without turning Completed reports into Cancelled ones.
DO $$
BEGIN
  IF EXISTS (SELECT 1 FROM pg_indexes WHERE indexname = 'ux_tr_pkr_daily_live' AND indexdef LIKE '%<> ''C''%') THEN
    UPDATE tr_pkr_daily SET status = 'X' WHERE status = 'C';   -- Cancelled
    UPDATE tr_pkr_daily SET status = 'C' WHERE status = 'S';   -- Submitted -> Completed
    DROP INDEX ux_tr_pkr_daily_live;
  END IF;
END $$;
-- one live report per company + department + day; a Rejected or Cancelled one frees the day for a new report
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_pkr_daily_live ON tr_pkr_daily (cpny_id, department_id, report_date) WHERE status NOT IN ('X', 'R');
