-- Tenancy Setup > Settings > Safety Regulation: per site, which department is "Safety" and the reminder days. Run on dbtenancytest first, then live. Safe to re-run.
CREATE TABLE IF NOT EXISTS `mssafetyreg` (
  `id`                 bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `siteid`             varchar(5)  COLLATE utf8mb4_unicode_ci NOT NULL,
  `departmentid`       varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SAFETY' COMMENT 'approvers of this department trigger the document',
  `remind_day1`        int(11) NOT NULL DEFAULT 3 COMMENT 'first reminder, days after generated',
  `remind_day2`        int(11) NOT NULL DEFAULT 7 COMMENT 'second reminder, days after generated',
  `posko_name`         varchar(50)  COLLATE utf8mb4_unicode_ci NULL COMMENT 'e.g. Posko FCC',
  `posko_number`       varchar(100) COLLATE utf8mb4_unicode_ci NULL COMMENT 'emergency phone number(s) printed on the document',
  `status`             char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user`       varchar(50) COLLATE utf8mb4_unicode_ci NULL,
  `created_datetime`   datetime NULL,
  `lastupdate_user`    varchar(50) COLLATE utf8mb4_unicode_ci NULL,
  `lastupdate_datetime` datetime NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_safetyreg_site` (`siteid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
