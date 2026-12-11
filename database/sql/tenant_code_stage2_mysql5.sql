-- 2026-12-11 Stage 2 (kode tenant): akun + dokumen WPS menyimpan mstenant.tenantid (mis. TKK000001), bukan mstenant.id.
-- Urutan di live: file ini, lalu fix_tenancy_views_mysql5.sql (view memakai join tenantid). Backup: *_code_261212.
CREATE TABLE IF NOT EXISTS user_code_261212 AS SELECT * FROM `user` WHERE usertype IN ('TENANT','TENANTFO');
CREATE TABLE IF NOT EXISTS msusertenant_code_261212 AS SELECT * FROM msusertenant;
CREATE TABLE IF NOT EXISTS trsik_code_261212 AS SELECT * FROM trsik;
CREATE TABLE IF NOT EXISTS trsia_code_261212 AS SELECT * FROM trsia;
CREATE TABLE IF NOT EXISTS trsimkb_code_261212 AS SELECT * FROM trsimkb;
CREATE TABLE IF NOT EXISTS tr_complaint_code_261212 AS SELECT * FROM tr_complaint;

ALTER TABLE `user` MODIFY COLUMN refid VARCHAR(20) NULL;
ALTER TABLE msusertenant MODIFY COLUMN tenantid VARCHAR(20) NULL;
ALTER TABLE trsik MODIFY COLUMN tenantid VARCHAR(20) NULL;
ALTER TABLE trsia MODIFY COLUMN tenantid VARCHAR(20) NULL;
ALTER TABLE trsimkb MODIFY COLUMN tenantid VARCHAR(20) NULL;
ALTER TABLE tr_complaint MODIFY COLUMN tenantid VARCHAR(20) NULL;

UPDATE `user` x JOIN mstenant t ON t.id = CAST(x.refid AS UNSIGNED) SET x.refid = t.tenantid WHERE x.usertype IN ('TENANT','TENANTFO') AND x.refid REGEXP '^[0-9]+$';
UPDATE msusertenant x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE trsik x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE trsia x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE trsimkb x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE tr_complaint x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
