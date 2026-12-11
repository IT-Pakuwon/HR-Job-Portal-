-- msunit.id back to an auto number; the IFCA unit code is the new column unitid (msunitdetail/msunitfile/trunithistory/mstenant .unitid = msunit.unitid).
-- The columns are also put in a clear order. Run on dbtenancy (mysql5), MariaDB 10.3, after tenant_unit_id_unitcode_mysql5.sql.
RENAME TABLE `msunit` TO `msunit_old`;

CREATE TABLE `msunit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unitid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'IFCA unit code (lot_no); the key other tables point to',
  `ms_site_id` bigint(20) unsigned NOT NULL COMMENT 'Purchasing ms_site.id',
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'tenancy site (mssite.siteid) of that site, when linked',
  `cpny_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `propertycd` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA property_cd',
  `floorcode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'IFCA level_no, e.g. LG, UG, GF, 01',
  `floorname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'our own floor name',
  `unitcode` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'IFCA lot_no',
  `unitname` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'our own unit name',
  `unittype` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unittype_categoryid` bigint(20) unsigned DEFAULT NULL,
  `unitsize` decimal(12,2) DEFAULT NULL COMMENT 'm2',
  `pos_x` decimal(8,5) DEFAULT NULL COMMENT 'percent of the floor map width',
  `pos_y` decimal(8,5) DEFAULT NULL COMMENT 'percent of the floor map height',
  `unitstatus` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'VACANT' COMMENT 'VACANT, FITOUT, OPERATIONAL, PULLOUT, RENOVASI - derived from the tenant',
  `tenantid` bigint(20) unsigned DEFAULT NULL COMMENT 'current tenant (mstenant.id)',
  `ifca_trade_name` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA latest tenant at creation',
  `ifca_company` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ifca_tenant_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ifca_contract_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ifca_area` decimal(12,2) DEFAULT NULL COMMENT 'IFCA area at creation',
  `ifca_area_uom` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ifca_commence_date` datetime DEFAULT NULL,
  `ifca_terminate_date` datetime DEFAULT NULL,
  `ifca_status_kontrak` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A' COMMENT 'A active, X deleted',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  `uniq_active` varchar(80) GENERATED ALWAYS AS (if(`status` = 'A',concat(`ms_site_id`,'|',`unitcode`),NULL)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_unit_unitid` (`unitid`),
  UNIQUE KEY `ux_unit_active` (`uniq_active`),
  KEY `idx_unit_tenant` (`tenantid`),
  KEY `idx_unit_site_floor` (`ms_site_id`,`floorcode`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `msunit` (`unitid`,`ms_site_id`,`siteid`,`cpny_id`,`propertycd`,`floorcode`,`floorname`,`unitcode`,`unitname`,`unittype`,`unittype_categoryid`,`unitsize`,`pos_x`,`pos_y`,`unitstatus`,`tenantid`,`ifca_trade_name`,`ifca_company`,`ifca_tenant_no`,`ifca_contract_no`,`ifca_area`,`ifca_area_uom`,`ifca_commence_date`,`ifca_terminate_date`,`ifca_status_kontrak`,`status`,`created_user`,`created_datetime`,`lastupdate_user`,`lastupdate_datetime`)
SELECT `id`,`ms_site_id`,`siteid`,`cpny_id`,`propertycd`,`floorcode`,`floorname`,`unitcode`,`unitname`,`unittype`,`unittype_categoryid`,`unitsize`,`pos_x`,`pos_y`,`unitstatus`,`tenantid`,`ifca_trade_name`,`ifca_company`,`ifca_tenant_no`,`ifca_contract_no`,`ifca_area`,`ifca_area_uom`,`ifca_commence_date`,`ifca_terminate_date`,`ifca_status_kontrak`,`status`,`created_user`,`created_datetime`,`lastupdate_user`,`lastupdate_datetime`
FROM `msunit_old` ORDER BY `created_datetime`;

DROP TABLE `msunit_old`;
