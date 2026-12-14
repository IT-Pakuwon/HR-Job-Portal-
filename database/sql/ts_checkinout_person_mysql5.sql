-- Checker TS, Posko FCC Check In: the people who come in, each with a name and a photo.
-- The names start from the permit's worker list; the checker can remove a worker who is not coming and add others.
-- Run on dbtenancytest first, then live before deploying. Safe to re-run.
CREATE TABLE IF NOT EXISTS `tr_ts_checkinout_person` (
  `id`               bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `checkinout_id`    bigint(20) unsigned NOT NULL COMMENT 'tr_ts_checkinout.id of the Check In',
  `name`             varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone`            varchar(30)  COLLATE utf8mb4_unicode_ci NULL COMMENT 'phone / HP of the person',
  `from_permit`      tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = name came from the permit worker list, 0 = added at the post',
  `attachment_id`    bigint(20) unsigned NULL COMMENT 'msattachment.id of the photo (doctype CHK)',
  `created_user`     varchar(50) COLLATE utf8mb4_unicode_ci NULL,
  `created_datetime` datetime NULL,
  PRIMARY KEY (`id`),
  KEY `idx_checkinout_person` (`checkinout_id`),
  KEY `idx_checkinout_person_att` (`attachment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Added later: the phone number of each person. Run this on a database that already has the table without it.
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tr_ts_checkinout_person' AND COLUMN_NAME = 'phone');
SET @sql := IF(@has = 0, 'ALTER TABLE `tr_ts_checkinout_person` ADD COLUMN `phone` varchar(30) COLLATE utf8mb4_unicode_ci NULL AFTER `name`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
