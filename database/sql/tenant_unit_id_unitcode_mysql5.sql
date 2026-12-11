-- msunit.id = the IFCA unit code (e.g. PMB000GF000002) instead of an auto number; every unitid column follows. Run on dbtenancy (mysql5), MariaDB 10.3.
ALTER TABLE `mstenant` DROP INDEX `ux_tenant_unit`;
ALTER TABLE `mstenant` DROP COLUMN `uniq_unit`;

ALTER TABLE `msunit` MODIFY `id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'IFCA unit code';
ALTER TABLE `msunitdetail` MODIFY `unitid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL;
ALTER TABLE `msunitfile` MODIFY `unitid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL;
ALTER TABLE `trunithistory` MODIFY `unitid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL;
ALTER TABLE `mstenant` MODIFY `unitid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'msunit.id (IFCA unit code)';

UPDATE `msunitdetail` d JOIN `msunit` u ON u.id = d.unitid SET d.unitid = u.unitcode;
UPDATE `msunitfile` d JOIN `msunit` u ON u.id = d.unitid SET d.unitid = u.unitcode;
UPDATE `trunithistory` d JOIN `msunit` u ON u.id = d.unitid SET d.unitid = u.unitcode;
UPDATE `mstenant` d JOIN `msunit` u ON u.id = d.unitid SET d.unitid = u.unitcode;
UPDATE `msunit` SET id = unitcode;

ALTER TABLE `mstenant` ADD COLUMN `uniq_unit` varchar(50) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if(`status` <> 'X' and `unitid` is not null, `unitid`, NULL)) VIRTUAL;
ALTER TABLE `mstenant` ADD UNIQUE KEY `ux_tenant_unit` (`uniq_unit`);
