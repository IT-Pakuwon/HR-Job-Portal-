-- Tenancy Support > Master Unit (dbtenancy / mysql5). Safe to re-run.
-- msunit = the unit (Data Unit), msunitdetail = Fasilitas Teknis di Dalam Unit (1 row per unit),
-- msunitfile = documents / images, trunithistory = every change (who / what / when + full snapshot).
-- A unit is created from IFCA: ms_site_id = Purchasing ms_site.id (a site ticked Fit Out); floorcode = IFCA level_no and
-- unitcode = IFCA lot_no from staging_contract_agreement (db_das, pgsql5) of that site's company. No cross-DB foreign keys.

CREATE TABLE IF NOT EXISTS `msunit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ms_site_id` bigint(20) unsigned NOT NULL COMMENT 'Purchasing ms_site.id',
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'tenancy site (mssite.siteid) of that site, when linked',
  `cpny_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `floorcode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'IFCA level_no, e.g. LG, UG, GF, 01',
  `propertycd` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA property_cd, e.g. MALL, OFF',
  `unitcode` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'IFCA lot_no',
  `unittype` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unitsize` decimal(12,2) DEFAULT NULL COMMENT 'm2',
  `pos_x` decimal(8,5) DEFAULT NULL COMMENT 'percent of the floor map width',
  `pos_y` decimal(8,5) DEFAULT NULL COMMENT 'percent of the floor map height',
  `tenantid` bigint(20) unsigned DEFAULT NULL COMMENT 'current tenant (mstenant.id)',
  `unitstatus` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'VACANT' COMMENT 'VACANT, FITOUT, OPERATIONAL, PULLOUT, RENOVASI - derived from the tenant',
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A' COMMENT 'A active, X deleted',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  `uniq_active` varchar(80) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if(`status` = 'A', concat(`ms_site_id`, '|', `unitcode`), NULL)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_unit_active` (`uniq_active`),
  KEY `idx_unit_site_floor` (`ms_site_id`, `floorcode`, `status`),
  KEY `idx_unit_tenant` (`tenantid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `msunitdetail` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unitid` bigint(20) unsigned NOT NULL,
  `electric_watt` decimal(12,2) DEFAULT NULL COMMENT 'Listrik (Watt)',
  `cable_tufur` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Kabel Tufur (Ukuran), e.g. 4 x 16 mm2',
  `dirty_water_points` int(11) DEFAULT NULL COMMENT 'Air Kotor (Jumlah Titik)',
  `dirty_water_inch` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Air Kotor (Inch), e.g. 4 atau 2 & 4',
  `clean_water_inch` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Air Bersih (Inch)',
  `gas_inch` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Gas (Inch)',
  `exhaust_cfm` decimal(12,2) DEFAULT NULL,
  `fresh_air_cfm` decimal(12,2) DEFAULT NULL,
  `sprinkler_points` int(11) DEFAULT NULL,
  `smoke_detector_points` int(11) DEFAULT NULL,
  `heat_detector_points` int(11) DEFAULT NULL,
  `hydrant_box_units` int(11) DEFAULT NULL,
  `phone_cable_lines` int(11) DEFAULT NULL,
  `ac_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ac_count` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Jumlah AC (unit/VD)',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_unitdetail_unit` (`unitid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `msunitfile` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unitid` bigint(20) unsigned NOT NULL,
  `filepath` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'pkwjkt-attachment/att-fitoutme/masterunit/<Mall>/<Unit code>/...',
  `filename` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fileext` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'jpeg, png, pdf, dwg',
  `filesize` bigint(20) unsigned DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_unitfile_unit` (`unitid`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trunithistory` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unitid` bigint(20) unsigned NOT NULL,
  `action` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'CREATE, UPDATE, DETAIL, FILE_ADD, FILE_DEL, TENANT_LINK, TENANT_UNLINK, STATUS, DEACTIVATE',
  `changes` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'json: field => [old, new]',
  `snapshot` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'json: the unit + its details after the change',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_unithistory_unit` (`unitid`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Upgrade of a table made by the first version (floor from ms_location): the floor now comes from IFCA.
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `floorcode` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA level_no' AFTER `cpny_id`;
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `propertycd` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA property_cd' AFTER `floorcode`;
ALTER TABLE `msunit` DROP INDEX IF EXISTS `idx_unit_site_floor`;
ALTER TABLE `msunit` DROP COLUMN IF EXISTS `floorid`, DROP COLUMN IF EXISTS `floorname`;
ALTER TABLE `msunit` ADD KEY IF NOT EXISTS `idx_unit_site_floor` (`ms_site_id`, `floorcode`, `status`);

-- Our own floor / unit name (typed by the user) and the IFCA data saved into the header at creation (read-only afterwards).
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `floorname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'our own floor name' AFTER `floorcode`;
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `unitname` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'our own unit name' AFTER `unitcode`;
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_area` decimal(12,2) DEFAULT NULL COMMENT 'IFCA area at creation';
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_area_uom` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL;
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_trade_name` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA latest tenant at creation';
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_tenant_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_contract_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL;
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_commence_date` datetime DEFAULT NULL;
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_terminate_date` datetime DEFAULT NULL;
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_status_kontrak` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

-- The IFCA tenant company (contract holder, staging_contract_agreement.name) saved next to the trade name.
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_company` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `ifca_trade_name`;
