-- Data-table sync for the menus in Tenancy Support + Operation Non Teknik. Generated 2026-12-14 from dbtenancytest / db_opsys_test.
-- Grouped per menu. Tables use IF NOT EXISTS; column adds are guarded. NOT YET RUN ON LIVE.
-- Part A: dbtenancy (MySQL).   Part B: db_opsys (PostgreSQL).

-- =====================================================
-- PART A  dbtenancy (MySQL/MariaDB: 10.3.28-MariaDB)
-- =====================================================
SET FOREIGN_KEY_CHECKS=0;

-- ---- Master Data ----
CREATE TABLE IF NOT EXISTS `mscategory` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `categoryid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mscategory_type_name_unique` (`type`,`name`),
  UNIQUE KEY `ux_mscategory_type_categoryid` (`type`,`categoryid`),
  KEY `mscategory_type_index` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mstenantcategory` (
  `tenantid` varchar(20) NOT NULL,
  `categoryid` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`tenantid`,`categoryid`),
  KEY `idx_category` (`categoryid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `mstenantcorrespondent` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `categoryid` bigint(20) unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_status` (`tenantid`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mstenantdocument` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'mstenant.tenantid',
  `leaseid` bigint(20) unsigned DEFAULT NULL COMMENT 'msleasetenant.id',
  `doctype` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `doctype_categoryid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'mscategory.categoryid',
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
  KEY `idx_doc_tenant` (`tenantid`,`doctype`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mstenantlease` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'mstenant.tenantid',
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `lease_start` date DEFAULT NULL,
  `lease_end` date DEFAULT NULL,
  `lease_months` int(11) DEFAULT NULL,
  `negotiation_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Catatan Negosiasi',
  `memo_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `memo_date` date DEFAULT NULL,
  `handover_date` date DEFAULT NULL,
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
  KEY `idx_lease_tenant` (`tenantid`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mstenantseq` (
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_no` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`siteid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `msunit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unitid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'IFCA unit code (lot_no); the key other tables point to',
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'tenancy site (mssite.siteid) of that site, when linked',
  `cpny_id` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `propertycd` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA property_cd',
  `floorcode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'IFCA level_no, e.g. LG, UG, GF, 01',
  `floorname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'our own floor name',
  `unitcode` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'IFCA lot_no',
  `unitname` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'our own unit name',
  `unittype` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unittype_categoryid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unitsize` decimal(12,2) DEFAULT NULL COMMENT 'm2',
  `pos_x` decimal(8,5) DEFAULT NULL COMMENT 'percent of the floor map width',
  `pos_y` decimal(8,5) DEFAULT NULL COMMENT 'percent of the floor map height',
  `unitstatus` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'VACANT' COMMENT 'VACANT, FITOUT, OPERATIONAL, PULLOUT, RENOVASI - derived from the tenant',
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ifca_trade_name` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA latest tenant at creation',
  `ifca_company` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ifca_address` text COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA company address at creation',
  `ifca_email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA contract e-mail at creation',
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
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_unit_unitid` (`unitid`),
  KEY `idx_unit_tenant` (`tenantid`),
  KEY `idx_unit_site_floor` (`siteid`,`floorcode`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `msunitdetail` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unitid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `electric_watt` decimal(12,2) DEFAULT NULL COMMENT 'Listrik (Watt)',
  `cable_tufur` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Kabel Tufur (Ukuran), e.g. 4 x 16 mm2',
  `dirty_water_points` int(11) DEFAULT NULL COMMENT 'Air Kotor (Jumlah Titik)',
  `dirty_water_inch` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Air Kotor (Inch), e.g. 4 atau 2 & 4',
  `clean_water_inch` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Air Bersih (Inch)',
  `gas_inch` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Gas (Inch)',
  `ac_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ac_type_categoryid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ac_count` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Jumlah AC (unit/VD)',
  `exhaust_cfm` decimal(12,2) DEFAULT NULL,
  `fresh_air_cfm` decimal(12,2) DEFAULT NULL,
  `sprinkler_points` int(11) DEFAULT NULL,
  `smoke_detector_points` int(11) DEFAULT NULL,
  `heat_detector_points` int(11) DEFAULT NULL,
  `hydrant_box_units` int(11) DEFAULT NULL,
  `phone_cable_lines` int(11) DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_unitdetail_unit` (`unitid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `msunitfile` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unitid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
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
  KEY `idx_unitfile_unit` (`unitid`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trtenantblast` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `subject` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `from_email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scope` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `types` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reply_to` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_blast_user` (`created_user`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trtenantblastrecipient` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `blastid` bigint(20) unsigned NOT NULL,
  `role` char(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TO',
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenants` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'P',
  `error` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sent_datetime` datetime DEFAULT NULL,
  `updated_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_blast_status` (`blastid`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trtenanthistory` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `storename` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenantcompanyid` bigint(20) DEFAULT NULL,
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unitid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `locationid` bigint(20) DEFAULT NULL,
  `floorid` bigint(20) DEFAULT NULL,
  `unit` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unittype` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `typestatus` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unitsize` decimal(12,2) DEFAULT NULL,
  `categories` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brandtype` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brandorigin` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `perusahaan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `picname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `picphone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `picemail` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changes` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime NOT NULL,
  `tenanttype` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `perusahaan_alamat` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lessee_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lessee_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lessee_email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lessee_contact` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lease_start` date DEFAULT NULL,
  `lease_end` date DEFAULT NULL,
  `lease_months` int(11) DEFAULT NULL,
  `negotiation_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `memo_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `memo_date` date DEFAULT NULL,
  `handover_date` date DEFAULT NULL,
  `project_start` date DEFAULT NULL,
  `project_weeks` int(11) DEFAULT NULL,
  `project_end` date DEFAULT NULL,
  `pic_fo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_warned` tinyint(1) DEFAULT NULL,
  `warning_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allow_sik` tinyint(1) DEFAULT NULL,
  `allow_sia` tinyint(1) DEFAULT NULL,
  `allow_simkb_in` tinyint(1) DEFAULT NULL,
  `allow_simkb_out` tinyint(1) DEFAULT NULL,
  `allow_simkb_inout` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_history_tenant` (`tenantid`,`id`),
  KEY `idx_history_type` (`unittype`,`created_datetime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trtenantwarning` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenantid` varchar(20) DEFAULT NULL,
  `reason` varchar(500) NOT NULL,
  `status` char(1) NOT NULL DEFAULT 'A',
  `issued_user` varchar(50) NOT NULL,
  `issued_datetime` datetime NOT NULL,
  `cleared_user` varchar(50) DEFAULT NULL,
  `cleared_datetime` datetime DEFAULT NULL,
  `clear_reason` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant` (`tenantid`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `trunithistory` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unitid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'CREATE, UPDATE, DETAIL, FILE_ADD, FILE_DEL, TENANT_LINK, TENANT_UNLINK, STATUS, DEACTIVATE',
  `changes` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'json: field => [old, new]',
  `snapshot` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'json: the unit + its details after the change',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_unithistory_unit` (`unitid`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `msapproval` ADD COLUMN IF NOT EXISTS `categoryid` varchar(50) DEFAULT NULL AFTER `conditiontype`;

ALTER TABLE `mscompany` ADD COLUMN IF NOT EXISTS `companyid` varchar(20) DEFAULT NULL COMMENT 'company code, ms_company.cpny_id' AFTER `id`;

ALTER TABLE `mssite` ADD COLUMN IF NOT EXISTS `cpny_id` varchar(20) DEFAULT NULL COMMENT 'company code, copy of Purchasing ms_site.cpny_id' AFTER `companyid`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `tenantid` varchar(20) DEFAULT NULL COMMENT 'tenant code: T + siteid + 6 digits' AFTER `id`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `tenanttype` varchar(100) DEFAULT NULL COMMENT 'Tipe Tenant, mscategory TYPE_TENANT name' AFTER `tenantcompanyid`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `tenanttype_categoryid` varchar(50) DEFAULT NULL COMMENT 'mscategory.categoryid' AFTER `tenanttype`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `perusahaan` varchar(255) DEFAULT NULL AFTER `tenanttype_categoryid`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `perusahaan_alamat` text DEFAULT NULL COMMENT 'Alamat Perusahaan' AFTER `perusahaan`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `brandtype` varchar(30) DEFAULT NULL AFTER `perusahaan_alamat`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `brandorigin` varchar(100) DEFAULT NULL AFTER `brandtype`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `cpny_id` varchar(20) DEFAULT NULL COMMENT 'company, from the unit' AFTER `siteid`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `unitid` varchar(50) DEFAULT NULL COMMENT 'msunit.id (IFCA unit code)' AFTER `cpny_id`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `unittype` varchar(100) DEFAULT NULL AFTER `unit`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `unittype_categoryid` varchar(50) DEFAULT NULL AFTER `unittype`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `typestatus` varchar(50) DEFAULT NULL AFTER `unittype_categoryid`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `picname` varchar(100) DEFAULT NULL AFTER `status`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `picphone` varchar(30) DEFAULT NULL AFTER `picname`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `picemail` varchar(150) DEFAULT NULL AFTER `picphone`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `lessee_name` varchar(100) DEFAULT NULL COMMENT 'Nama Penyewa' AFTER `picemail`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `lessee_phone` varchar(30) DEFAULT NULL COMMENT 'Telpon Penyewa' AFTER `lessee_name`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `lessee_email` varchar(150) DEFAULT NULL COMMENT 'Email Penyewa' AFTER `lessee_phone`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `lessee_contact` varchar(100) DEFAULT NULL COMMENT 'Contact Person Penyewa' AFTER `lessee_email`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `is_warned` tinyint(1) NOT NULL DEFAULT 0 AFTER `lessee_contact`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `warning_reason` varchar(500) DEFAULT NULL AFTER `is_warned`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `allow_sik` tinyint(1) NOT NULL DEFAULT 1 AFTER `warning_reason`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `allow_sia` tinyint(1) NOT NULL DEFAULT 1 AFTER `allow_sik`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `allow_simkb_in` tinyint(1) NOT NULL DEFAULT 1 AFTER `allow_sia`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `allow_simkb_out` tinyint(1) NOT NULL DEFAULT 1 AFTER `allow_simkb_in`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `allow_simkb_inout` tinyint(1) NOT NULL DEFAULT 1 AFTER `allow_simkb_out`;

ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `uniq_unit` varchar(50) DEFAULT NULL VIRTUAL GENERATED AFTER `lastupdate_datetime`;

ALTER TABLE `msworkhour` ADD COLUMN IF NOT EXISTS `tenanttype` varchar(100) NOT NULL DEFAULT '\'ALL\'' AFTER `siteid`;

ALTER TABLE `msworktype` ADD COLUMN IF NOT EXISTS `tenanttype` varchar(100) NOT NULL DEFAULT '\'ALL\'' AFTER `siteid`;

-- ---- TR Permit Request (SIK / SIKMB / SIA) ----
CREATE TABLE IF NOT EXISTS `mssafetyreg` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `departmentid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SAFETY' COMMENT 'approvers of this department trigger the document',
  `remind_day1` int(11) NOT NULL DEFAULT 3 COMMENT 'first reminder, days after generated',
  `remind_day2` int(11) NOT NULL DEFAULT 7 COMMENT 'second reminder, days after generated',
  `posko_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `posko_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_safetyreg_site` (`siteid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trsafetyreg` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `doctype` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SIK',
  `refnbr` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'permit number, e.g. SIK261200023',
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `approval_id` bigint(20) unsigned DEFAULT NULL COMMENT 'trapproval.id of the SAFETY approver that is blocked',
  `safety_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requester` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'user who created the permit',
  `attachment_id` bigint(20) unsigned DEFAULT NULL COMMENT 'msattachment.id of the generated document',
  `signed_attachment_id` bigint(20) unsigned DEFAULT NULL COMMENT 'msattachment.id of the signed copy uploaded by the requester',
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'P' COMMENT 'P waiting for the upload, U uploaded, X cancelled',
  `generated_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `generated_datetime` datetime NOT NULL,
  `uploaded_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uploaded_datetime` datetime DEFAULT NULL,
  `remind3_datetime` datetime DEFAULT NULL COMMENT 'when the day-3 reminder was sent',
  `remind7_datetime` datetime DEFAULT NULL COMMENT 'when the day-7 reminder was sent',
  PRIMARY KEY (`id`),
  KEY `idx_safetyreg_doc` (`doctype`,`refnbr`,`status`),
  KEY `idx_safetyreg_status` (`status`,`generated_datetime`),
  KEY `idx_safetyreg_approval` (`approval_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trsia` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sianbr` varchar(13) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siadate` datetime DEFAULT NULL,
  `departmentid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `companyid` bigint(20) NOT NULL,
  `locationid` bigint(20) NOT NULL,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestpenanggungjawab` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestalamat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestphone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestemail` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `startdate` date DEFAULT NULL,
  `enddate` date DEFAULT NULL,
  `starttime` time DEFAULT NULL,
  `endtime` time DEFAULT NULL,
  `eventtype` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eventlocation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eventguests` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `coordinatorname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `picsecurity` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `picengineering` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organizername` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organizerpic` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agreeterms` tinyint(1) NOT NULL DEFAULT 0,
  `extendstartdate` date DEFAULT NULL,
  `extendenddate` date DEFAULT NULL,
  `totalextend` int(11) DEFAULT NULL,
  `status` varchar(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_sia_nbr_site` (`sianbr`,`siteid`),
  KEY `idx_sia_creator` (`created_user`),
  KEY `idx_sia_tenant` (`tenantid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE IF NOT EXISTS `trsikbfo` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `simkbnbr` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `simkbdate` datetime DEFAULT NULL,
  `departmentid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `companyid` bigint(20) NOT NULL,
  `locationid` bigint(20) NOT NULL,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestpenanggungjawab` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestalamat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestphone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requesttelp` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestemail` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `isevent` tinyint(1) NOT NULL DEFAULT 0,
  `namaevent` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `periodeawalevent` date DEFAULT NULL,
  `periodeakhirevent` date DEFAULT NULL,
  `lokasievent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `simkbtypeid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `startdate` date DEFAULT NULL,
  `enddate` date DEFAULT NULL,
  `extendstartdate` date DEFAULT NULL,
  `extendenddate` date DEFAULT NULL,
  `totalextend` int(11) DEFAULT NULL,
  `workhour` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `startworkhour` time DEFAULT NULL,
  `endworkhour` time DEFAULT NULL,
  `gateid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `workdescription` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `workdescription_keluar` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `workerdescription` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agreeterms` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE IF NOT EXISTS `trsikfo` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `siknbr` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sikdate` datetime DEFAULT NULL,
  `departmentid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `companyid` bigint(20) NOT NULL,
  `locationid` bigint(20) NOT NULL,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestpenanggungjawab` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestalamat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestphone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requesttelp` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestemail` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `startdate` date DEFAULT NULL,
  `enddate` date DEFAULT NULL,
  `extendstartdate` date DEFAULT NULL,
  `extendenddate` date DEFAULT NULL,
  `totalextend` int(11) DEFAULT NULL,
  `workhour` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `startworkhour` time DEFAULT NULL,
  `endworkhour` time DEFAULT NULL,
  `workdescription` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `workerdescription` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agreeterms` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE IF NOT EXISTS `trsimbfo` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `simkbnbr` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `simkbdate` datetime DEFAULT NULL,
  `departmentid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `companyid` bigint(20) NOT NULL,
  `locationid` bigint(20) NOT NULL,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestpenanggungjawab` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestalamat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestphone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requesttelp` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestemail` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `isevent` tinyint(1) NOT NULL DEFAULT 0,
  `namaevent` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `periodeawalevent` date DEFAULT NULL,
  `periodeakhirevent` date DEFAULT NULL,
  `lokasievent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `simkbtypeid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `startdate` date DEFAULT NULL,
  `enddate` date DEFAULT NULL,
  `extendstartdate` date DEFAULT NULL,
  `extendenddate` date DEFAULT NULL,
  `totalextend` int(11) DEFAULT NULL,
  `workhour` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `startworkhour` time DEFAULT NULL,
  `endworkhour` time DEFAULT NULL,
  `gateid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `workdescription` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `workdescription_keluar` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `workerdescription` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agreeterms` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

ALTER TABLE `trsimkb` ADD COLUMN IF NOT EXISTS `workdescription_keluar` text DEFAULT NULL AFTER `workdescription`;

-- ---- TR Log (Complaint / Tenant Activity / Violation) ----
CREATE TABLE IF NOT EXISTS `tr_complaint` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `complaintnbr` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `complaintdate` datetime NOT NULL,
  `siteid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `floorid` bigint(20) unsigned DEFAULT NULL,
  `categoryid` bigint(20) unsigned NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'C',
  `woid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  `resolved_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trcomplaint_complaintnbr_unique` (`complaintnbr`),
  KEY `trcomplaint_siteid_index` (`siteid`),
  KEY `trcomplaint_tenantid_index` (`tenantid`),
  KEY `trcomplaint_categoryid_index` (`categoryid`),
  KEY `trcomplaint_status_index` (`status`),
  KEY `idx_complaint_woid` (`woid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tr_complaint_activity` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `complaintnbr` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siteid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activitytype` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activity_date` datetime DEFAULT NULL,
  `activity` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activity_description` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_complaint` (`complaintnbr`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tr_tenantactivity` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `docnbr` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_mode` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'R',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'tenant site (mssite.siteid)',
  `floorid` bigint(20) unsigned DEFAULT NULL,
  `activitytypeid` bigint(20) unsigned NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visitor_count` int(10) unsigned DEFAULT NULL,
  `chargeable` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `charge_type` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nominal` decimal(18,0) unsigned DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime NOT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tenantactivity_docnbr` (`docnbr`),
  KEY `idx_tenantactivity_dates` (`status`,`end_date`,`start_date`),
  KEY `idx_tenantactivity_tenant` (`tenantid`),
  KEY `idx_tenantactivity_creator` (`created_user`),
  KEY `idx_tenantactivity_site` (`siteid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tr_tenantactivity_date` (
  `activityid` bigint(20) unsigned NOT NULL,
  `activity_date` date NOT NULL,
  PRIMARY KEY (`activityid`,`activity_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tr_tenantviolation` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `docnbr` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `violation_date` date NOT NULL,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'tenant site (mssite.siteid)',
  `floorid` bigint(20) unsigned DEFAULT NULL,
  `categoryid` bigint(20) unsigned NOT NULL,
  `take_action` char(1) COLLATE utf8mb4_unicode_ci NOT NULL,
  `charge_amount` decimal(18,2) DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime NOT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tenantviolation_docnbr` (`docnbr`),
  KEY `idx_tenantviolation_date` (`status`,`violation_date`),
  KEY `idx_tenantviolation_tenant` (`tenantid`),
  KEY `idx_tenantviolation_creator` (`created_user`),
  KEY `idx_tenantviolation_site` (`siteid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---- Daily Checklist ----
CREATE TABLE IF NOT EXISTS `tr_dailychecklist` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `checklist_date` date NOT NULL,
  `pic` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `floorid` bigint(20) unsigned DEFAULT NULL,
  `subject` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'O',
  `remarks` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `siteids` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime NOT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_checklist_status` (`status`,`checklist_date`),
  KEY `idx_checklist_tenant` (`tenantid`),
  KEY `idx_checklist_creator` (`created_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tr_dailychecklist_activity` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `checklistid` bigint(20) unsigned NOT NULL,
  `activitytype` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_from` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_checklist_activity` (`checklistid`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---- Checker TS ----
CREATE TABLE IF NOT EXISTS `tr_ts_checkinout` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `doctype` varchar(10) NOT NULL,
  `ref_id` bigint(20) unsigned NOT NULL,
  `ref_nbr` varchar(20) NOT NULL,
  `action` varchar(3) NOT NULL,
  `post` varchar(10) NOT NULL DEFAULT 'POSKO',
  `checked_by` varchar(50) NOT NULL,
  `checked_at` datetime NOT NULL DEFAULT current_timestamp(),
  `notes` varchar(255) DEFAULT NULL,
  `pic_name` varchar(100) DEFAULT NULL,
  `pic_company` varchar(150) DEFAULT NULL,
  `media_ids` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_tr_ts_checkinout_ref` (`doctype`,`ref_id`,`checked_at`),
  KEY `ix_tr_ts_checkinout_post` (`doctype`,`ref_id`,`post`,`checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tr_ts_checkinout_person` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `checkinout_id` bigint(20) unsigned NOT NULL COMMENT 'tr_ts_checkinout.id of the Check In',
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `from_permit` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = name came from the permit worker list, 0 = added at the post',
  `attachment_id` bigint(20) unsigned DEFAULT NULL COMMENT 'msattachment.id of the photo (doctype CHK)',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_checkinout_person` (`checkinout_id`),
  KEY `idx_checkinout_person_att` (`attachment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---- Calendar Event ----
CREATE TABLE IF NOT EXISTS `trtenantevent` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `categoryid` bigint(20) unsigned NOT NULL,
  `date_mode` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'R',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `location` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` char(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'tenant site, empty for events of all tenants (all_tenant_sites) or without a tenant',
  `all_tenant_sites` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime NOT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_event_dates` (`status`,`start_date`,`end_date`),
  KEY `idx_event_tenant` (`tenantid`),
  KEY `idx_tenantevent_site` (`siteid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trtenanteventdate` (
  `eventid` bigint(20) unsigned NOT NULL,
  `event_date` date NOT NULL,
  PRIMARY KEY (`eventid`,`event_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---- Views (after tables) ----
CREATE OR REPLACE VIEW `viewtrsia` AS select `sia`.`id` AS `id`,`sia`.`sianbr` AS `sianbr`,`sia`.`siadate` AS `siadate`,`sia`.`departmentid` AS `departmentid`,`dept`.`departmentname` AS `departmentname`,`sia`.`siteid` AS `siteid`,`site`.`sitename` AS `sitename`,`sia`.`companyid` AS `companyid`,`cpny`.`companyname` AS `companyname`,`sia`.`locationid` AS `locationid`,`loc`.`locationname` AS `locationname`,`sia`.`tenantid` AS `tenantid`,`tenant`.`storename` AS `storename`,coalesce(nullif(`un`.`floorname`,''),`un`.`floorcode`) AS `floor`,coalesce(nullif(`un`.`unitname`,''),`un`.`unitcode`) AS `unit`,coalesce(`sia`.`requestname`,`sia`.`requestpenanggungjawab`) AS `requestname`,`sia`.`requestpenanggungjawab` AS `requestpenanggungjawab`,`sia`.`requestalamat` AS `requestalamat`,`sia`.`requestphone` AS `requestphone`,`sia`.`requestemail` AS `requestemail`,`sia`.`startdate` AS `startdate`,`sia`.`enddate` AS `enddate`,`sia`.`starttime` AS `starttime`,`sia`.`endtime` AS `endtime`,`sia`.`eventtype` AS `eventtype`,`sia`.`eventlocation` AS `eventlocation`,`sia`.`eventguests` AS `eventguests`,`sia`.`coordinatorname` AS `coordinatorname`,`sia`.`picsecurity` AS `picsecurity`,`sia`.`picengineering` AS `picengineering`,`sia`.`organizername` AS `organizername`,`sia`.`organizerpic` AS `organizerpic`,replace(`sia`.`catatan`,'\n',' ') AS `catatan`,`sia`.`agreeterms` AS `agreeterms`,`sia`.`extendstartdate` AS `extendstartdate`,`sia`.`extendenddate` AS `extendenddate`,`sia`.`totalextend` AS `totalextend`,`sia`.`status` AS `status`,`sia`.`created_user` AS `created_user`,`sia`.`created_datetime` AS `created_datetime`,`sia`.`lastupdate_user` AS `lastupdate_user`,`sia`.`lastupdate_datetime` AS `lastupdate_datetime` from ((((((`trsia` `sia` left join `msdepartment` `dept` on(`sia`.`departmentid` = `dept`.`departmentid` and `sia`.`siteid` = `dept`.`siteid`)) left join `mscompany` `cpny` on(`sia`.`companyid` = `cpny`.`id`)) left join `mssite` `site` on(`sia`.`siteid` = `site`.`siteid`)) left join `mslocation` `loc` on(`sia`.`locationid` = `loc`.`id`)) left join `mstenant` `tenant` on(`sia`.`tenantid` = `tenant`.`tenantid`)) left join `msunit` `un` on(`tenant`.`unitid` = `un`.`unitid`)) where `dept`.`doctype` = 'SIA';

CREATE OR REPLACE VIEW `viewtrsikbfo` AS select `b`.`id` AS `id`,`b`.`simkbnbr` AS `simkbnbr`,`b`.`simkbdate` AS `simkbdate`,`b`.`departmentid` AS `departmentid`,`dept`.`departmentname` AS `departmentname`,`b`.`siteid` AS `siteid`,`site`.`sitename` AS `sitename`,`b`.`companyid` AS `companyid`,`cpny`.`companyname` AS `companyname`,`b`.`locationid` AS `locationid`,`loc`.`locationname` AS `locationname`,`b`.`tenantid` AS `tenantid`,`tenant`.`storename` AS `storename`,coalesce(nullif(`un`.`floorname`,''),`un`.`floorcode`) AS `floor`,coalesce(nullif(`un`.`unitname`,''),`un`.`unitcode`) AS `unit`,`b`.`requestname` AS `requestname`,`b`.`requestpenanggungjawab` AS `requestpenanggungjawab`,`b`.`requestalamat` AS `requestalamat`,`b`.`requestphone` AS `requestphone`,`b`.`requesttelp` AS `requesttelp`,`b`.`requestemail` AS `requestemail`,`b`.`isevent` AS `isevent`,`b`.`namaevent` AS `namaevent`,`b`.`periodeawalevent` AS `periodeawalevent`,`b`.`periodeakhirevent` AS `periodeakhirevent`,`b`.`lokasievent` AS `lokasievent`,`b`.`simkbtypeid` AS `simkbtypeid`,`b`.`startdate` AS `startdate`,`b`.`enddate` AS `enddate`,`b`.`extendstartdate` AS `extendstartdate`,`b`.`extendenddate` AS `extendenddate`,`b`.`totalextend` AS `totalextend`,`b`.`workhour` AS `workhour`,`b`.`startworkhour` AS `startworkhour`,`b`.`endworkhour` AS `endworkhour`,`b`.`gateid` AS `gateid`,`gates`.`entranceexitgate` AS `entranceexitgate`,`gates`.`entrancetype` AS `entrancetype`,replace(`b`.`workdescription`,'\n',' ') AS `workdescription`,replace(`b`.`workerdescription`,'\n',' ') AS `workerdescription`,replace(`b`.`catatan`,'\n',' ') AS `catatan`,`b`.`agreeterms` AS `agreeterms`,`b`.`status` AS `status`,`b`.`created_user` AS `created_user`,`b`.`created_datetime` AS `created_datetime`,`b`.`lastupdate_user` AS `lastupdate_user`,`b`.`lastupdate_datetime` AS `lastupdate_datetime` from (((((((`trsikbfo` `b` left join `msdepartment` `dept` on(`b`.`departmentid` = `dept`.`departmentid` and `b`.`siteid` = `dept`.`siteid` and `dept`.`doctype` = 'SIKBFO')) left join `mscompany` `cpny` on(`b`.`companyid` = `cpny`.`id`)) left join `mssite` `site` on(`b`.`siteid` = `site`.`siteid`)) left join `mslocation` `loc` on(`b`.`locationid` = `loc`.`id`)) left join `mstenant` `tenant` on(`b`.`tenantid` = `tenant`.`tenantid`)) left join `msunit` `un` on(`tenant`.`unitid` = `un`.`unitid`)) left join `msentranceexitgate` `gates` on(`b`.`gateid` = `gates`.`entranceexitgateid` and `b`.`siteid` = `gates`.`siteid` and `gates`.`doctype` = 'SIMKB'));

CREATE OR REPLACE VIEW `viewtrsikfo` AS select `sik`.`id` AS `id`,`sik`.`siknbr` AS `siknbr`,`sik`.`sikdate` AS `sikdate`,`sik`.`departmentid` AS `departmentid`,`dept`.`departmentname` AS `departmentname`,`sik`.`siteid` AS `siteid`,`site`.`sitename` AS `sitename`,`sik`.`companyid` AS `companyid`,`cpny`.`companyname` AS `companyname`,`sik`.`locationid` AS `locationid`,`loc`.`locationname` AS `locationname`,`sik`.`tenantid` AS `tenantid`,`tenant`.`storename` AS `storename`,coalesce(nullif(`un`.`floorname`,''),`un`.`floorcode`) AS `floor`,coalesce(nullif(`un`.`unitname`,''),`un`.`unitcode`) AS `unit`,`sik`.`requestname` AS `requestname`,`sik`.`requestpenanggungjawab` AS `requestpenanggungjawab`,`sik`.`requestalamat` AS `requestalamat`,`sik`.`requestphone` AS `requestphone`,`sik`.`requesttelp` AS `requesttelp`,`sik`.`requestemail` AS `requestemail`,`sik`.`startdate` AS `startdate`,`sik`.`enddate` AS `enddate`,`sik`.`extendstartdate` AS `extendstartdate`,`sik`.`extendenddate` AS `extendenddate`,`sik`.`totalextend` AS `totalextend`,`sik`.`workhour` AS `workhour`,`sik`.`startworkhour` AS `startworkhour`,`sik`.`endworkhour` AS `endworkhour`,replace(`sik`.`workdescription`,'\n',' ') AS `workdescription`,replace(`sik`.`workerdescription`,'\n',' ') AS `workerdescription`,replace(`sik`.`catatan`,'\n',' ') AS `catatan`,`sik`.`agreeterms` AS `agreeterms`,`sik`.`status` AS `status`,`sik`.`created_user` AS `created_user`,`sik`.`created_datetime` AS `created_datetime`,`sik`.`lastupdate_user` AS `lastupdate_user`,`sik`.`lastupdate_datetime` AS `lastupdate_datetime` from ((((((`trsikfo` `sik` left join `msdepartment` `dept` on(`sik`.`departmentid` = `dept`.`departmentid` and `sik`.`siteid` = `dept`.`siteid` and `dept`.`doctype` = 'SIKFO')) left join `mscompany` `cpny` on(`sik`.`companyid` = `cpny`.`id`)) left join `mssite` `site` on(`sik`.`siteid` = `site`.`siteid`)) left join `mslocation` `loc` on(`sik`.`locationid` = `loc`.`id`)) left join `mstenant` `tenant` on(`sik`.`tenantid` = `tenant`.`tenantid`)) left join `msunit` `un` on(`tenant`.`unitid` = `un`.`unitid`));

CREATE OR REPLACE VIEW `viewtrsimbfo` AS select `b`.`id` AS `id`,`b`.`simkbnbr` AS `simkbnbr`,`b`.`simkbdate` AS `simkbdate`,`b`.`departmentid` AS `departmentid`,`dept`.`departmentname` AS `departmentname`,`b`.`siteid` AS `siteid`,`site`.`sitename` AS `sitename`,`b`.`companyid` AS `companyid`,`cpny`.`companyname` AS `companyname`,`b`.`locationid` AS `locationid`,`loc`.`locationname` AS `locationname`,`b`.`tenantid` AS `tenantid`,`tenant`.`storename` AS `storename`,coalesce(nullif(`un`.`floorname`,''),`un`.`floorcode`) AS `floor`,coalesce(nullif(`un`.`unitname`,''),`un`.`unitcode`) AS `unit`,`b`.`requestname` AS `requestname`,`b`.`requestpenanggungjawab` AS `requestpenanggungjawab`,`b`.`requestalamat` AS `requestalamat`,`b`.`requestphone` AS `requestphone`,`b`.`requesttelp` AS `requesttelp`,`b`.`requestemail` AS `requestemail`,`b`.`isevent` AS `isevent`,`b`.`namaevent` AS `namaevent`,`b`.`periodeawalevent` AS `periodeawalevent`,`b`.`periodeakhirevent` AS `periodeakhirevent`,`b`.`lokasievent` AS `lokasievent`,`b`.`simkbtypeid` AS `simkbtypeid`,`b`.`startdate` AS `startdate`,`b`.`enddate` AS `enddate`,`b`.`extendstartdate` AS `extendstartdate`,`b`.`extendenddate` AS `extendenddate`,`b`.`totalextend` AS `totalextend`,`b`.`workhour` AS `workhour`,`b`.`startworkhour` AS `startworkhour`,`b`.`endworkhour` AS `endworkhour`,`b`.`gateid` AS `gateid`,`gates`.`entranceexitgate` AS `entranceexitgate`,`gates`.`entrancetype` AS `entrancetype`,replace(`b`.`workdescription`,'\n',' ') AS `workdescription`,replace(`b`.`workerdescription`,'\n',' ') AS `workerdescription`,replace(`b`.`catatan`,'\n',' ') AS `catatan`,`b`.`agreeterms` AS `agreeterms`,`b`.`status` AS `status`,`b`.`created_user` AS `created_user`,`b`.`created_datetime` AS `created_datetime`,`b`.`lastupdate_user` AS `lastupdate_user`,`b`.`lastupdate_datetime` AS `lastupdate_datetime` from (((((((`trsimbfo` `b` left join `msdepartment` `dept` on(`b`.`departmentid` = `dept`.`departmentid` and `b`.`siteid` = `dept`.`siteid` and `dept`.`doctype` = 'SIMBFO')) left join `mscompany` `cpny` on(`b`.`companyid` = `cpny`.`id`)) left join `mssite` `site` on(`b`.`siteid` = `site`.`siteid`)) left join `mslocation` `loc` on(`b`.`locationid` = `loc`.`id`)) left join `mstenant` `tenant` on(`b`.`tenantid` = `tenant`.`tenantid`)) left join `msunit` `un` on(`tenant`.`unitid` = `un`.`unitid`)) left join `msentranceexitgate` `gates` on(`b`.`gateid` = `gates`.`entranceexitgateid` and `b`.`siteid` = `gates`.`siteid` and `gates`.`doctype` = 'SIMKB'));

SET FOREIGN_KEY_CHECKS=1;

-- =====================================================
-- PART B  db_opsys (PostgreSQL)  (foreign keys not copied)
-- =====================================================

BEGIN;

-- ---- Operation Non Teknik (Master Setup / Daily Parking / Daily Housekeeping) ----
CREATE TABLE IF NOT EXISTS public."ms_department_item" (
  "id" bigserial,
  "cpny_id" varchar(20) NOT NULL,
  "department_id" varchar(50) NOT NULL,
  "section" varchar(12) NOT NULL,
  "item_name" varchar(150) NOT NULL,
  "category" varchar(100),
  "unit" varchar(20),
  "sort_no" integer DEFAULT 0 NOT NULL,
  "status" varchar(1) DEFAULT 'A'::character varying NOT NULL,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  "updated_by" varchar(50),
  "updated_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_item ON public.ms_department_item USING btree (cpny_id, department_id, section, item_name);

CREATE TABLE IF NOT EXISTS public."ms_item" (
  "id" bigserial,
  "itemid" varchar(255) NOT NULL,
  "categoryid" varchar(255),
  "item_name" varchar(255) NOT NULL,
  "status" varchar(1) DEFAULT 'A'::character varying NOT NULL,
  "created_by" varchar(255),
  "created_at" timestamp(0) DEFAULT CURRENT_TIMESTAMP NOT NULL,
  "updated_by" varchar(255),
  "updated_at" timestamp(0),
  "deleted_by" varchar(255),
  "deleted_at" timestamp(0),
  PRIMARY KEY (id),
  UNIQUE (itemid)
);

CREATE TABLE IF NOT EXISTS public."ms_sub_item" (
  "id" bigserial,
  "subitemid" varchar(255) NOT NULL,
  "itemid" varchar(255),
  "subitem_name" varchar(255) NOT NULL,
  "status" varchar(1) DEFAULT 'A'::character varying NOT NULL,
  "created_by" varchar(255),
  "created_at" timestamp(0) DEFAULT CURRENT_TIMESTAMP NOT NULL,
  "updated_by" varchar(255),
  "updated_at" timestamp(0),
  "deleted_by" varchar(255),
  "deleted_at" timestamp(0),
  PRIMARY KEY (id),
  UNIQUE (subitemid)
);

CREATE TABLE IF NOT EXISTS public."tr_hk_daily" (
  "id" bigserial,
  "doc_no" varchar(20),
  "cpny_id" varchar(20) NOT NULL,
  "department_id" varchar(50) NOT NULL,
  "report_date" date NOT NULL,
  "status" varchar(1) DEFAULT 'D'::character varying NOT NULL,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  "updated_by" varchar(50),
  "updated_at" timestamp(6),
  "completed_by" varchar(50),
  "completed_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_hk_daily_docno ON public.tr_hk_daily USING btree (doc_no);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_hk_daily_live ON public.tr_hk_daily USING btree (cpny_id, department_id, report_date) WHERE ((status)::text <> ALL ((ARRAY['X'::character varying, 'R'::character varying])::text[]));

CREATE TABLE IF NOT EXISTS public."tr_hk_daily_item" (
  "id" bigserial,
  "report_id" bigint NOT NULL,
  "item_id" bigint NOT NULL,
  "balance_stock" numeric(18,2),
  "delivery" numeric(18,2),
  "daily_use" numeric(18,2),
  "ending_stock" numeric(18,2),
  "qty" numeric(18,2),
  "remark" varchar(500),
  PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_hk_daily_item ON public.tr_hk_daily_item USING btree (report_id, item_id);

CREATE TABLE IF NOT EXISTS public."tr_hk_daily_line" (
  "id" bigserial,
  "report_id" bigint NOT NULL,
  "section" varchar(10) NOT NULL,
  "line_no" integer DEFAULT 1 NOT NULL,
  "label" varchar(100),
  "description" text,
  "remark" text,
  "photos" jsonb DEFAULT '[]'::jsonb NOT NULL,
  PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_hk_daily_line ON public.tr_hk_daily_line USING btree (report_id, section, line_no);

CREATE TABLE IF NOT EXISTS public."tr_hk_daily_manpower" (
  "id" bigserial,
  "report_id" bigint NOT NULL,
  "position_id" bigint NOT NULL,
  "shift_id" bigint NOT NULL,
  "qty" integer DEFAULT 0 NOT NULL,
  PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_hk_daily_manpower ON public.tr_hk_daily_manpower USING btree (report_id, position_id, shift_id);

CREATE TABLE IF NOT EXISTS public."tr_hk_daily_manpower_note" (
  "id" bigserial,
  "report_id" bigint NOT NULL,
  "position_id" bigint NOT NULL,
  "remark" varchar(500),
  PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_hk_daily_manpower_note ON public.tr_hk_daily_manpower_note USING btree (report_id, position_id);

ALTER TABLE public."ms_department_position" ADD COLUMN IF NOT EXISTS "group_name" varchar(100);

-- ---- Fit Out Log (Mall Map / Daily Report / Report Detail FO) ----
CREATE TABLE IF NOT EXISTS public."ms_mall_map" (
  "id" bigserial,
  "cpny_id" varchar(20),
  "floor_id" bigint NOT NULL,
  "floor_name" varchar(100),
  "image_path" varchar(500) NOT NULL,
  "image_name" varchar(255),
  "image_width" integer,
  "image_height" integer,
  "status" varchar(1) DEFAULT 'A'::character varying NOT NULL,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  "updated_by" varchar(50),
  "updated_at" timestamp(6),
  "deleted_by" varchar(50),
  "deleted_at" timestamp(6),
  "site_id" bigint,
  PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_mall_map_floor ON public.ms_mall_map USING btree (site_id, floor_id) WHERE ((status)::text = 'A'::text);

CREATE TABLE IF NOT EXISTS public."ms_mall_map_pin" (
  "id" bigserial,
  "map_id" bigint NOT NULL,
  "tenant_id" varchar(20) NOT NULL,
  "pos_x" numeric(8,5) NOT NULL,
  "pos_y" numeric(8,5) NOT NULL,
  "color" varchar(20) DEFAULT 'VACANT'::character varying NOT NULL,
  "status" varchar(1) DEFAULT 'A'::character varying NOT NULL,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  "updated_by" varchar(50),
  "updated_at" timestamp(6),
  "deleted_by" varchar(50),
  "deleted_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS ix_ms_mall_map_pin_map ON public.ms_mall_map_pin USING btree (map_id);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_mall_map_pin_tenant ON public.ms_mall_map_pin USING btree (map_id, tenant_id) WHERE ((status)::text = 'A'::text);

CREATE TABLE IF NOT EXISTS public."ms_unit_checklist_item" (
  "id" bigserial,
  "name" varchar(100) NOT NULL,
  "sort_no" integer DEFAULT 0 NOT NULL,
  "status" varchar(1) DEFAULT 'A'::character varying NOT NULL,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  "updated_by" varchar(50),
  "updated_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_unit_checklist_item_name ON public.ms_unit_checklist_item USING btree (upper((name)::text)) WHERE ((status)::text = 'A'::text);

CREATE TABLE IF NOT EXISTS public."ms_unit_checklist_type" (
  "id" bigserial,
  "item_id" bigint NOT NULL,
  "unittype_categoryid" varchar(100) NOT NULL,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_unit_checklist_type ON public.ms_unit_checklist_type USING btree (item_id, unittype_categoryid);

CREATE TABLE IF NOT EXISTS public."tr_daily_report" (
  "id" bigserial,
  "site_id" varchar(20),
  "unit_id" varchar(50) NOT NULL,
  "unit_code" varchar(50),
  "tenant_id" varchar(20),
  "unittype_categoryid" varchar(100),
  "report_date" date NOT NULL,
  "progress" smallint DEFAULT 0 NOT NULL,
  "notes" text,
  "status" varchar(1) DEFAULT 'A'::character varying NOT NULL,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  "updated_by" varchar(50),
  "updated_at" timestamp(6),
  "cancel_reason" text,
  "cancelled_by" varchar(50),
  "cancelled_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_daily_report_date ON public.tr_daily_report USING btree (report_date);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_daily_report_unit_tenant_date ON public.tr_daily_report USING btree (unit_id, COALESCE(tenant_id, ''::character varying), report_date) WHERE ((status)::text = 'A'::text);

CREATE TABLE IF NOT EXISTS public."tr_daily_report_comment" (
  "id" bigserial,
  "report_id" bigint NOT NULL,
  "kind" varchar(1) NOT NULL,
  "body" text,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_daily_report_comment_report ON public.tr_daily_report_comment USING btree (report_id);

CREATE TABLE IF NOT EXISTS public."tr_daily_report_item" (
  "id" bigserial,
  "report_id" bigint NOT NULL,
  "item_id" bigint NOT NULL,
  "item_name" varchar(100) NOT NULL,
  "sort_no" integer DEFAULT 0 NOT NULL,
  "item_status" varchar(1) DEFAULT 'N'::character varying NOT NULL,
  "notes" text,
  PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_daily_report_item ON public.tr_daily_report_item USING btree (report_id, item_id);

CREATE TABLE IF NOT EXISTS public."tr_daily_report_log" (
  "id" bigserial,
  "report_id" bigint,
  "unit_id" varchar(50),
  "action" varchar(20) NOT NULL,
  "note" text,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_daily_report_log_unit ON public.tr_daily_report_log USING btree (unit_id, created_at);

CREATE TABLE IF NOT EXISTS public."tr_daily_report_photo" (
  "id" bigserial,
  "report_id" bigint NOT NULL,
  "item_id" bigint,
  "filepath" varchar(500) NOT NULL,
  "filename" varchar(255),
  "filesize" bigint,
  "status" varchar(1) DEFAULT 'A'::character varying NOT NULL,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_daily_report_photo_report ON public.tr_daily_report_photo USING btree (report_id) WHERE ((status)::text = 'A'::text);

CREATE TABLE IF NOT EXISTS public."tr_fitout_backup_pic" (
  "id" bigserial,
  "unit_id" varchar(50) NOT NULL,
  "username" varchar(50) NOT NULL,
  "start_date" date NOT NULL,
  "end_date" date NOT NULL,
  "status" varchar(1) DEFAULT 'A'::character varying NOT NULL,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_fitout_backup_pic_user ON public.tr_fitout_backup_pic USING btree (username) WHERE ((status)::text = 'A'::text);

CREATE TABLE IF NOT EXISTS public."tr_fitout_weekly_report" (
  "id" bigserial,
  "report_type" varchar(1) NOT NULL,
  "site_id" varchar(20) NOT NULL,
  "week_start" date NOT NULL,
  "scope" varchar(50) DEFAULT ''::character varying NOT NULL,
  "version" integer NOT NULL,
  "payload" jsonb NOT NULL,
  "created_by" varchar(50),
  "created_at" timestamp(6),
  PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_fitout_weekly_version ON public.tr_fitout_weekly_report USING btree (report_type, site_id, week_start, scope, version);

CREATE TABLE IF NOT EXISTS public."tr_issue_report" (
  "id" bigserial,
  "docid" varchar(255) NOT NULL,
  "issue_date" date NOT NULL,
  "cpny_id" varchar(255) NOT NULL,
  "department_id" varchar(255) NOT NULL,
  "location_id" varchar(255) NOT NULL,
  "sub_location_id" varchar(255) NOT NULL,
  "categoryid" varchar(255) NOT NULL,
  "itemid" varchar(255) NOT NULL,
  "subitemid" varchar(255) NOT NULL,
  "description" text NOT NULL,
  "status" varchar(1) DEFAULT 'O'::character varying NOT NULL,
  "created_by" varchar(255),
  "created_at" timestamp(0) DEFAULT CURRENT_TIMESTAMP NOT NULL,
  "updated_by" varchar(255),
  "updated_at" timestamp(0),
  "deleted_by" varchar(255),
  "deleted_at" timestamp(0),
  PRIMARY KEY (id),
  UNIQUE (docid)
);

COMMIT;
