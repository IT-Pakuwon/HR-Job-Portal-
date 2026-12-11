-- mstenant keeps unit, floorid and locationid again (the WPS tenant app reads them: unit and floor on its documents / PDFs / sidebar / profile, the floor of a complaint).
-- They are copies of the Master Unit (msunit, by unitid) and are kept in step by Tenancy Support whenever a tenant is saved or its unit is edited.
--   unit       = the IFCA unit name (msunit.unitname, else the unit code)
--   floorid    = msfloor.id that matches the unit's floor code (GF -> "Lantai GF")
--   locationid = the location (mslocation.id) of the tenant's site
-- Run on dbtenancy (mysql5), instead of dropping them (mstenant_drop_unit_columns_mysql5.sql now drops unitsize only). Safe to re-run.
ALTER TABLE mstenant
  ADD COLUMN IF NOT EXISTS locationid BIGINT(20) UNSIGNED NULL AFTER unitid,
  ADD COLUMN IF NOT EXISTS floorid    BIGINT(20) UNSIGNED NULL AFTER locationid,
  ADD COLUMN IF NOT EXISTS unit       VARCHAR(50)         NULL AFTER floorid;

UPDATE mstenant t
JOIN msunit u ON u.unitid = t.unitid
SET t.unit = COALESCE(NULLIF(u.unitname, ''), u.unitcode),
    t.floorid = (SELECT f.id FROM msfloor f
                 WHERE f.status = 'A' AND LOWER(TRIM(f.floor)) IN (LOWER(TRIM(u.floorcode)), CONCAT('lantai ', LOWER(TRIM(u.floorcode))))
                 ORDER BY f.id LIMIT 1),
    t.locationid = (SELECT l.id FROM mslocation l WHERE l.siteid = t.siteid AND l.status = 'A' ORDER BY l.id LIMIT 1)
WHERE t.unitid IS NOT NULL AND t.unitid <> '';
