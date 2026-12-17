-- Master Unit > Import from Excel (dbtenancy / mysql5). Safe to re-run.
-- Holding table: the uploaded sheet rows wait here until each is matched to an IFCA lot; then "Create units" makes the Master Units.
CREATE TABLE IF NOT EXISTS `msunitimport` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ms_site_id` bigint(20) unsigned NOT NULL COMMENT 'Purchasing ms_site.id (the mall)',
  `rownum` int(11) NOT NULL COMMENT 'row number in the uploaded sheet',
  `kode_unit` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `floor_text` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Lantai as typed, e.g. L1',
  `unittype` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `area` decimal(12,2) DEFAULT NULL,
  `status_text` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Status as typed',
  `store_name` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `detail_json` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'technical facilities (msunitdetail columns)',
  `tenant_json` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'tenant / lease columns, kept for reference only',
  `matched_lot` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA lot_no chosen for this row',
  `manual` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = no IFCA lot, create a manual unit',
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'P' COMMENT 'P pending, D unit created, S skipped',
  `unitid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'msunit.unitid made from this row',
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_unitimport_site` (`ms_site_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
