-- Master Unit > "Civil facilities inside the unit" (dbtenancy / mysql5). Safe to re-run.
-- Six choice columns on msunitdetail; the choices live in mscategory (type master_civil_<field>).
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'msunitdetail' AND COLUMN_NAME = 'civil_floor');
SET @s = IF(@c = 0, 'ALTER TABLE `msunitdetail` ADD COLUMN `civil_floor` varchar(50) NULL, ADD COLUMN `civil_column` varchar(50) NULL, ADD COLUMN `civil_wall` varchar(50) NULL, ADD COLUMN `civil_ceiling` varchar(50) NULL, ADD COLUMN `civil_facade` varchar(50) NULL, ADD COLUMN `civil_door` varchar(50) NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

INSERT INTO `mscategory` (`name`, `type`, `status`, `created_user`, `created_datetime`, `lastupdate_user`, `lastupdate_datetime`)
SELECT v.name, v.type, 'A', 'system', NOW(), 'system', NOW()
FROM (
  SELECT 'Bare' AS name, 'master_civil_floor' AS type UNION ALL SELECT 'Lantai Existing', 'master_civil_floor'
  UNION ALL SELECT 'Beton', 'master_civil_column' UNION ALL SELECT 'Covered', 'master_civil_column'
  UNION ALL SELECT 'Beton', 'master_civil_wall' UNION ALL SELECT 'Bata Ringan', 'master_civil_wall' UNION ALL SELECT 'Gypsum', 'master_civil_wall'
  UNION ALL SELECT 'Slab Beton', 'master_civil_ceiling' UNION ALL SELECT 'Gypsum', 'master_civil_ceiling'
  UNION ALL SELECT 'Bare', 'master_civil_facade' UNION ALL SELECT 'Glass', 'master_civil_facade' UNION ALL SELECT 'Rolling Door', 'master_civil_facade'
  UNION ALL SELECT 'Besi', 'master_civil_door' UNION ALL SELECT 'Kayu', 'master_civil_door'
) AS v
WHERE NOT EXISTS (SELECT 1 FROM `mscategory` c WHERE c.`type` = v.type AND c.`name` = v.name);
