-- mstenant.tenantid = the tenant code per site: T + siteid + 6-digit running number (TGC000001, TKK000001, TPMB000001 ...).
-- mstenantseq keeps the last number of every site, so two users saving at the same time never get the same code. Run on dbtenancy (mysql5).
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'tenant code: T + siteid + 6 digits' AFTER `id`;

CREATE TABLE IF NOT EXISTS `mstenantseq` (
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_no` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`siteid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tenants that already exist: numbered per site in the order they were created.
UPDATE `mstenant` t
   SET t.`tenantid` = CONCAT('T', t.`siteid`, LPAD((SELECT COUNT(*) FROM (SELECT `id`, `siteid` FROM `mstenant`) x WHERE x.`siteid` = t.`siteid` AND x.`id` <= t.`id`), 6, '0'))
 WHERE t.`tenantid` IS NULL OR t.`tenantid` = '';

INSERT INTO `mstenantseq` (`siteid`, `last_no`)
SELECT `siteid`, COUNT(*) FROM `mstenant` GROUP BY `siteid`
ON DUPLICATE KEY UPDATE `last_no` = GREATEST(`last_no`, VALUES(`last_no`));

ALTER TABLE `mstenant` ADD UNIQUE KEY IF NOT EXISTS `ux_mstenant_tenantid` (`tenantid`);
