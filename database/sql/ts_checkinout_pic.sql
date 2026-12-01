-- Checker TS: what Security fills in at Check In. MySQL, db_tenancy = connection mysql5. Idempotent.
-- pic_name / pic_company = the person in charge on site; media_ids = msattachment.id list (comma separated) of the photos / videos taken at that Check In.
-- Run before deploying the code: a Security Check In fails without these columns.
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tr_ts_checkinout' AND COLUMN_NAME = 'pic_name');
SET @ddl := IF(@has = 0, 'ALTER TABLE tr_ts_checkinout ADD COLUMN pic_name VARCHAR(100) NULL, ADD COLUMN pic_company VARCHAR(150) NULL, ADD COLUMN media_ids VARCHAR(255) NULL', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
