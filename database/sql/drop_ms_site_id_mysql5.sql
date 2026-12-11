-- msunit / mstenant no longer keep Purchasing ms_site.id: the tenancy site (siteid, from mssite) is enough; mssite and ms_site meet at ms_site.tenancy_site_id.
-- uniq_active (site + unit code) is redundant now that msunit.unitid is unique. Run on dbtenancy (mysql5).
ALTER TABLE `msunit` DROP INDEX `ux_unit_active`;
ALTER TABLE `msunit` DROP INDEX `idx_unit_site_floor`;
ALTER TABLE `msunit` DROP COLUMN `uniq_active`;
ALTER TABLE `msunit` DROP COLUMN `ms_site_id`;
ALTER TABLE `msunit` ADD KEY `idx_unit_site_floor` (`siteid`, `floorcode`, `status`);
ALTER TABLE `mstenant` DROP INDEX `idx_tenant_ms_site`;
ALTER TABLE `mstenant` DROP COLUMN `ms_site_id`;
