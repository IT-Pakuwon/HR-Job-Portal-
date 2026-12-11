-- Tenancy Support > Master Unit: the "Type Unit" (type = master_unit) and "AC" (type = master_AC) options, in mscategory (dbtenancy / mysql5). Safe to re-run.
INSERT INTO `mscategory` (`name`, `type`, `status`, `created_user`, `created_datetime`, `lastupdate_user`, `lastupdate_datetime`)
SELECT v.name, 'master_unit', 'A', 'system', NOW(), 'system', NOW()
FROM (SELECT 'Anchor' AS name UNION ALL SELECT 'Unit F&B' UNION ALL SELECT 'Unit Retail' UNION ALL SELECT 'Unit Health & Beauty'
      UNION ALL SELECT 'Island Unit F&B' UNION ALL SELECT 'Island Unit Retail' UNION ALL SELECT 'Pushcart' UNION ALL SELECT 'Storage') AS v
WHERE NOT EXISTS (SELECT 1 FROM `mscategory` c WHERE c.`type` = 'master_unit' AND c.`name` = v.name);

-- The "AC" options of the unit's technical facilities: type = 'master_AC'.
INSERT INTO `mscategory` (`name`, `type`, `status`, `created_user`, `created_datetime`, `lastupdate_user`, `lastupdate_datetime`)
SELECT v.name, 'master_AC', 'A', 'system', NOW(), 'system', NOW()
FROM (SELECT 'AHU' AS name UNION ALL SELECT 'FCU' UNION ALL SELECT 'WCPU') AS v
WHERE NOT EXISTS (SELECT 1 FROM `mscategory` c WHERE c.`type` = 'master_AC' AND c.`name` = v.name);
