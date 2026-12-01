-- Complaint <-> WO link (Transfer to WO). Run BEFORE deploying the code.
--   tr_complaint.woid   (mysql5 / tenant DB)   = the WO the complaint was transferred to
--   tr_wo.complaint_id  (pgsql / purchasing DB) = the complaint number the WO came from

-- 1) Tenant DB (MySQL). Applied on dbtenancytest 2026-11-30.
ALTER TABLE tr_complaint
    ADD COLUMN woid VARCHAR(20) NULL AFTER status,
    ADD KEY idx_complaint_woid (woid);

-- Backfill complaints transferred before this column existed (WO number is in the activity note "WO WOxxxxxxxx").
UPDATE tr_complaint c
JOIN tr_complaint_activity a ON a.complaintnbr = c.complaintnbr AND a.status = 'W' AND a.activity_description LIKE 'WO WO%'
SET c.woid = SUBSTRING(a.activity_description, 4);

-- 2) Purchasing DB (PostgreSQL). The column already exists on db_purchasing_app_test2; this only covers a DB without it.
-- ALTER TABLE tr_wo ADD COLUMN IF NOT EXISTS complaint_id VARCHAR(20);

-- Backfill tr_wo: run this SELECT on the tenant DB (MySQL), then run the lines it returns on the purchasing DB.
-- SELECT CONCAT('UPDATE tr_wo SET complaint_id = ''', complaintnbr, ''' WHERE woid = ''', SUBSTRING(activity_description, 4), ''';')
-- FROM tr_complaint_activity WHERE status = 'W' AND activity_description LIKE 'WO WO%';
