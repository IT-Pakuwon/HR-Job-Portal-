-- 2026-12-11 Stage 3 (kode tenant): sisa tabel Tenancy Support menyimpan mstenant.tenantid (kode), bukan mstenant.id.
-- Baris yatim (tenant sudah tidak ada) dan trtenanthistory lama tetap berisi angka lama. Backup: *_code_261212.
CREATE TABLE IF NOT EXISTS mstenantcategory_code_261212 AS SELECT * FROM mstenantcategory;
CREATE TABLE IF NOT EXISTS mstenantcorrespondent_code_261212 AS SELECT * FROM mstenantcorrespondent;
CREATE TABLE IF NOT EXISTS trtenantevent_code_261212 AS SELECT * FROM trtenantevent;
CREATE TABLE IF NOT EXISTS trtenanthistory_code_261212 AS SELECT * FROM trtenanthistory;
CREATE TABLE IF NOT EXISTS trtenantwarning_code_261212 AS SELECT * FROM trtenantwarning;
CREATE TABLE IF NOT EXISTS tr_dailychecklist_code_261212 AS SELECT * FROM tr_dailychecklist;
CREATE TABLE IF NOT EXISTS tr_tenantactivity_code_261212 AS SELECT * FROM tr_tenantactivity;
CREATE TABLE IF NOT EXISTS tr_tenantviolation_code_261212 AS SELECT * FROM tr_tenantviolation;

ALTER TABLE mstenantcategory MODIFY COLUMN tenantid VARCHAR(20) NOT NULL;
ALTER TABLE mstenantcorrespondent MODIFY COLUMN tenantid VARCHAR(20) NULL;
ALTER TABLE trtenantevent MODIFY COLUMN tenantid VARCHAR(20) NULL;
ALTER TABLE trtenanthistory MODIFY COLUMN tenantid VARCHAR(20) NULL;
ALTER TABLE trtenantwarning MODIFY COLUMN tenantid VARCHAR(20) NULL;
ALTER TABLE tr_dailychecklist MODIFY COLUMN tenantid VARCHAR(20) NULL;
ALTER TABLE tr_tenantactivity MODIFY COLUMN tenantid VARCHAR(20) NULL;
ALTER TABLE tr_tenantviolation MODIFY COLUMN tenantid VARCHAR(20) NULL;

UPDATE mstenantcategory x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE mstenantcorrespondent x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE trtenantevent x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE trtenanthistory x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE trtenantwarning x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE tr_dailychecklist x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE tr_tenantactivity x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
UPDATE tr_tenantviolation x JOIN mstenant t ON t.id = CAST(x.tenantid AS UNSIGNED) SET x.tenantid = t.tenantid WHERE x.tenantid REGEXP '^[0-9]+$';
