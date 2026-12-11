-- Future (next) tenants: a tenant with Type = Future is queued on a unit that may already have a tenant. It does not take the unit
-- (uniq_unit ignores Future), and becomes the unit's tenant when its Type is changed to Fit Out / Occupied. Run on dbtenancy (mysql5).
INSERT INTO `mscategory` (`categoryid`, `name`, `type`, `status`, `created_user`, `created_datetime`)
SELECT 'future', 'Future', 'Tenant Type', 'A', 'system', NOW() FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `mscategory` WHERE `type` = 'Tenant Type' AND `name` = 'Future');

ALTER TABLE `mstenant` DROP INDEX `ux_tenant_unit`;
ALTER TABLE `mstenant` DROP COLUMN `uniq_unit`;
ALTER TABLE `mstenant` ADD COLUMN `uniq_unit` varchar(50) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if(`status` <> 'X' and `unitid` is not null and coalesce(`unittype`, '') <> 'Future', `unitid`, NULL)) VIRTUAL;
ALTER TABLE `mstenant` ADD UNIQUE KEY `ux_tenant_unit` (`uniq_unit`);

-- Negotiation note of a lease; the Memo Leasing PDF is a Fit Out document type.
ALTER TABLE `msleasetenant` ADD COLUMN IF NOT EXISTS `negotiation_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Catatan Negosiasi' AFTER `lease_months`;
INSERT INTO `mscategory` (`categoryid`, `name`, `type`, `status`, `created_user`, `created_datetime`)
SELECT 'memo_leasing', 'Memo Leasing', 'tenant_document', 'A', 'system', NOW() FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `mscategory` WHERE `type` = 'tenant_document' AND `name` = 'Memo Leasing');
