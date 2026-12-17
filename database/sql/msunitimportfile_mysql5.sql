-- Master Unit > Import from Excel (dbtenancy / mysql5). Safe to re-run.
-- One row per uploaded file; the original file itself is kept in the GCS bucket (object path in gcs_path).
CREATE TABLE IF NOT EXISTS `msunitimportfile` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ms_site_id` bigint(20) unsigned NOT NULL COMMENT 'Purchasing ms_site.id (the mall)',
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'name of the file as uploaded',
  `gcs_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'object path in the GCS bucket',
  `row_count` int(11) NOT NULL DEFAULT 0,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_unitimportfile_site` (`ms_site_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
