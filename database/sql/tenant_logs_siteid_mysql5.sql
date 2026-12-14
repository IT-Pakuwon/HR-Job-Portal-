-- Site saved on every Calendar Event / Tenant Activity Log / Violation Log entry (filled from the tenant's site on save).
-- Run on dbtenancytest (mysql5) first, then live before deploying. Safe to re-run.
ALTER TABLE `tr_tenantactivity` ADD COLUMN IF NOT EXISTS `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NULL COMMENT 'tenant site (mssite.siteid)' AFTER `tenantid`;
ALTER TABLE `tr_tenantviolation` ADD COLUMN IF NOT EXISTS `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NULL COMMENT 'tenant site (mssite.siteid)' AFTER `tenantid`;
ALTER TABLE `trtenantevent` ADD COLUMN IF NOT EXISTS `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NULL COMMENT 'tenant site, empty for events of all tenants (all_tenant_sites) or without a tenant' AFTER `tenantid`;

UPDATE `tr_tenantactivity` a JOIN `mstenant` t ON t.tenantid = a.tenantid SET a.siteid = t.siteid WHERE a.siteid IS NULL;
UPDATE `tr_tenantviolation` v JOIN `mstenant` t ON t.tenantid = v.tenantid SET v.siteid = t.siteid WHERE v.siteid IS NULL;
UPDATE `trtenantevent` e JOIN `mstenant` t ON t.tenantid = e.tenantid SET e.siteid = t.siteid WHERE e.siteid IS NULL AND e.tenantid IS NOT NULL;

ALTER TABLE `tr_tenantactivity` ADD KEY IF NOT EXISTS `idx_tenantactivity_site` (`siteid`);
ALTER TABLE `tr_tenantviolation` ADD KEY IF NOT EXISTS `idx_tenantviolation_site` (`siteid`);
ALTER TABLE `trtenantevent` ADD KEY IF NOT EXISTS `idx_tenantevent_site` (`siteid`);
