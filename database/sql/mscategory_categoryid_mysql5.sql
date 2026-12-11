-- Master Category: a readable Category ID (like ms_category.categoryid in IAM), and every table that kept a category
-- by NAME now also keeps the category row (mscategory.id). dbtenancy / mysql5. Safe to re-run.
--
-- Naming: other tables already have a column "categoryid" holding mscategory.id (Complaint, Violation, Event, Activity,
-- Correspondent, Tenant Category). mscategory.categoryid is the CODE of a category, unique within its Type.

-- 1) mscategory.categoryid (code) ---------------------------------------------------------------------------------
ALTER TABLE `mscategory` ADD COLUMN IF NOT EXISTS `categoryid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `id`;

-- Current rows: lower-case snake_case of the name ...
UPDATE `mscategory`
   SET `categoryid` = LEFT(COALESCE(NULLIF(TRIM(BOTH '_' FROM REGEXP_REPLACE(LOWER(`name`), '[^a-z0-9]+', '_')), ''), CONCAT('cat_', `id`)), 50)
 WHERE `categoryid` IS NULL OR `categoryid` = '';

-- ... numbered _2, _3 ... when the same code repeats inside a Type (the lowest id keeps the plain code).
UPDATE `mscategory` c
JOIN (SELECT a.id, COUNT(*) AS rn
        FROM `mscategory` a
        JOIN `mscategory` b ON COALESCE(a.`type`, '') = COALESCE(b.`type`, '') AND a.`categoryid` = b.`categoryid` AND b.id <= a.id
       GROUP BY a.id) r ON r.id = c.id
   SET c.`categoryid` = LEFT(CONCAT(c.`categoryid`, '_', r.rn), 50)
 WHERE r.rn > 1;

-- One code per Type
ALTER TABLE `mscategory` ADD UNIQUE KEY IF NOT EXISTS `ux_mscategory_type_categoryid` (`type`, `categoryid`);

-- 2) Tables that saved the category by name now also save the category id (the name column stays, so reports keep working) --
-- Tenant "Type" (mscategory type 'Tenant Type')
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `unittype_categoryid` bigint(20) unsigned DEFAULT NULL AFTER `unittype`;
UPDATE `mstenant` t JOIN `mscategory` c ON c.`type` = 'Tenant Type' AND c.`name` = t.`unittype` COLLATE utf8mb4_unicode_ci
   SET t.`unittype_categoryid` = c.`id` WHERE t.`unittype_categoryid` IS NULL AND t.`unittype` IS NOT NULL AND t.`unittype` <> '';

-- Master Unit "Type Unit" (type 'master_unit') and "AC" (type 'master_AC')
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `unittype_categoryid` bigint(20) unsigned DEFAULT NULL AFTER `unittype`;
UPDATE `msunit` u JOIN `mscategory` c ON c.`type` = 'master_unit' AND c.`name` = u.`unittype` COLLATE utf8mb4_unicode_ci
   SET u.`unittype_categoryid` = c.`id` WHERE u.`unittype_categoryid` IS NULL AND u.`unittype` IS NOT NULL AND u.`unittype` <> '';

ALTER TABLE `msunitdetail` ADD COLUMN IF NOT EXISTS `ac_type_categoryid` bigint(20) unsigned DEFAULT NULL AFTER `ac_type`;
UPDATE `msunitdetail` d JOIN `mscategory` c ON c.`type` = 'master_AC' AND c.`name` = d.`ac_type` COLLATE utf8mb4_unicode_ci
   SET d.`ac_type_categoryid` = c.`id` WHERE d.`ac_type_categoryid` IS NULL AND d.`ac_type` IS NOT NULL AND d.`ac_type` <> '';

-- Fit Out documents (type 'tenant_document')
ALTER TABLE `msdocumenttenant` ADD COLUMN IF NOT EXISTS `doctype_categoryid` bigint(20) unsigned DEFAULT NULL AFTER `doctype`;
UPDATE `msdocumenttenant` d JOIN `mscategory` c ON c.`type` = 'tenant_document' AND c.`name` = d.`doctype` COLLATE utf8mb4_unicode_ci
   SET d.`doctype_categoryid` = c.`id` WHERE d.`doctype_categoryid` IS NULL AND d.`doctype` IS NOT NULL AND d.`doctype` <> '';

-- Check: rows that still have a name but no category id (name not found in mscategory)
SELECT 'mstenant' AS tbl, COUNT(*) AS missing FROM `mstenant` WHERE `unittype` IS NOT NULL AND `unittype` <> '' AND `unittype_categoryid` IS NULL
UNION ALL SELECT 'msunit', COUNT(*) FROM `msunit` WHERE `unittype` IS NOT NULL AND `unittype` <> '' AND `unittype_categoryid` IS NULL
UNION ALL SELECT 'msunitdetail', COUNT(*) FROM `msunitdetail` WHERE `ac_type` IS NOT NULL AND `ac_type` <> '' AND `ac_type_categoryid` IS NULL
UNION ALL SELECT 'mscategory (no code)', COUNT(*) FROM `mscategory` WHERE `categoryid` IS NULL OR `categoryid` = '';
