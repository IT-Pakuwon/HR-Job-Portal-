-- Master Tenant is created from a Master Unit (dbtenancy / mysql5). Safe to re-run. Run after tenant_unit_mysql5.sql.
-- mstenant.unitid = msunit.id; the mall (ms_site_id / siteid / cpny_id) is copied from the unit. One tenant that is not inactive per unit.
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `unitid` bigint(20) unsigned DEFAULT NULL COMMENT 'msunit.id';
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `ms_site_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Purchasing ms_site.id, from the unit';
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `cpny_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'company, from the unit';
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `uniq_unit` bigint(20) unsigned GENERATED ALWAYS AS (if(`status` <> 'X' and `unitid` is not null, `unitid`, NULL)) VIRTUAL;
ALTER TABLE `mstenant` ADD UNIQUE KEY IF NOT EXISTS `ux_tenant_unit` (`uniq_unit`);
ALTER TABLE `mstenant` ADD KEY IF NOT EXISTS `idx_tenant_ms_site` (`ms_site_id`);

-- Lease cycles of a tenant: Data Sewa, Memo Leasing, Jadwal Proyek Fit Out / Renovasi. One row per cycle, is_current marks the active one.
CREATE TABLE IF NOT EXISTS `msleasetenant` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenantid` bigint(20) unsigned NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `lease_start` date DEFAULT NULL,
  `lease_end` date DEFAULT NULL,
  `lease_months` int(11) DEFAULT NULL,
  `memo_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `memo_date` date DEFAULT NULL,
  `handover_date` date DEFAULT NULL,
  `opening_date` date DEFAULT NULL,
  `fitout_duration` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `project_start` date DEFAULT NULL,
  `project_weeks` tinyint(3) unsigned DEFAULT NULL COMMENT '2-10',
  `project_end` date DEFAULT NULL,
  `pic_fo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'username of the Fit Out staff in charge',
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_lease_tenant` (`tenantid`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fit Out documents of a lease cycle; doctype = mscategory.name of type 'tenant_document'. Files are in the bucket under att-fitoutme/tenant/<Mall>/<Tenant>/.
CREATE TABLE IF NOT EXISTS `msdocumenttenant` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenantid` bigint(20) unsigned NOT NULL,
  `leaseid` bigint(20) unsigned DEFAULT NULL COMMENT 'msleasetenant.id',
  `doctype` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `filepath` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `filename` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fileext` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `filesize` bigint(20) unsigned DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_doc_tenant` (`tenantid`, `doctype`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mscategory` (`name`, `type`, `status`, `created_user`, `created_datetime`, `lastupdate_user`, `lastupdate_datetime`)
SELECT v.name, 'tenant_document', 'A', 'system', NOW(), 'system', NOW()
FROM (SELECT 'Design Approved' AS name UNION ALL SELECT 'Handover Form' UNION ALL SELECT 'SIK/SIMB Form'
      UNION ALL SELECT 'Pre-Opening Checklist Form' UNION ALL SELECT 'Renovation Memo' UNION ALL SELECT 'Store Opening Photo') AS v
WHERE NOT EXISTS (SELECT 1 FROM `mscategory` c WHERE c.`type` = 'tenant_document' AND c.`name` = v.name);

-- Location and floor now come from the unit, so the old columns may stay empty.
ALTER TABLE `mstenant` MODIFY `locationid` bigint(20) DEFAULT NULL, MODIFY `floorid` bigint(20) DEFAULT NULL;
