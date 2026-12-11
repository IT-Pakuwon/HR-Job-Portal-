-- 2026-12-11 Stage 1 (kode tenant): msunit.tenantid menyimpan mstenant.tenantid (mis. TKK000001), bukan mstenant.id.
CREATE TABLE IF NOT EXISTS msunit_261212 AS SELECT * FROM msunit;
ALTER TABLE msunit MODIFY COLUMN tenantid VARCHAR(20) NULL;
UPDATE msunit u JOIN mstenant t ON t.id = CAST(u.tenantid AS UNSIGNED) SET u.tenantid = t.tenantid WHERE u.tenantid REGEXP '^[0-9]+$';
UPDATE msunit SET tenantid = NULL WHERE tenantid REGEXP '^[0-9]+$'; -- yatim (tenant sudah tidak ada)
