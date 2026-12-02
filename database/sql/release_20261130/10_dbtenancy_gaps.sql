-- =====================================================================
-- 10 : LIVE tenancy database  (MariaDB, database: dbtenancy)
-- Run AFTER 1_dbtenancy.sql and 5_dbtenancy_new.sql.
-- Covers what those two files do not have (found 2026-12-02 by comparing
-- dbtenancy with dbtenancytest). Safe to re-run. It has NOT been run.
-- =====================================================================
USE dbtenancy;

-- ---------- Security Check In: PIC name / company + photos ----------
ALTER TABLE tr_ts_checkinout
  ADD COLUMN IF NOT EXISTS pic_name    varchar(100) NULL,
  ADD COLUMN IF NOT EXISTS pic_company varchar(150) NULL,
  ADD COLUMN IF NOT EXISTS media_ids   varchar(255) NULL;

-- ---------- TR Log document numbers (VIO / TAC) ----------
ALTER TABLE tr_tenantviolation ADD COLUMN IF NOT EXISTS docnbr varchar(20) NULL AFTER id;
ALTER TABLE tr_tenantactivity  ADD COLUMN IF NOT EXISTS docnbr varchar(20) NULL AFTER id;

-- number existing rows by month of creation, oldest first (only rows still empty)
UPDATE tr_tenantviolation v JOIN (
  SELECT a.id, COUNT(*) rn FROM tr_tenantviolation a JOIN tr_tenantviolation b
    ON DATE_FORMAT(a.created_datetime, '%y%m') = DATE_FORMAT(b.created_datetime, '%y%m') AND b.id <= a.id
  GROUP BY a.id
) n ON n.id = v.id
SET v.docnbr = CONCAT('VIO', DATE_FORMAT(v.created_datetime, '%y%m'), LPAD(n.rn, 5, '0'))
WHERE v.docnbr IS NULL;

UPDATE tr_tenantactivity v JOIN (
  SELECT a.id, COUNT(*) rn FROM tr_tenantactivity a JOIN tr_tenantactivity b
    ON DATE_FORMAT(a.created_datetime, '%y%m') = DATE_FORMAT(b.created_datetime, '%y%m') AND b.id <= a.id
  GROUP BY a.id
) n ON n.id = v.id
SET v.docnbr = CONCAT('TAC', DATE_FORMAT(v.created_datetime, '%y%m'), LPAD(n.rn, 5, '0'))
WHERE v.docnbr IS NULL;

ALTER TABLE tr_tenantviolation ADD UNIQUE KEY IF NOT EXISTS uq_tenantviolation_docnbr (docnbr);
ALTER TABLE tr_tenantactivity  ADD UNIQUE KEY IF NOT EXISTS uq_tenantactivity_docnbr (docnbr);
