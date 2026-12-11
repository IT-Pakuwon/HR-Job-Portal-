-- Master Tenant: Tenant Type (own Master Category type TYPE_TENANT, separate from the status-like "Tenant Type" Occupied / Fit Out / Vacant),
-- Company Address, and the lessee (Penyewa): name, phone, email, contact person - separate from the PIC. Run on dbtenancy (mysql5).
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `tenanttype` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Tipe Tenant, mscategory TYPE_TENANT name' AFTER `perusahaan`;
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `tenanttype_categoryid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'mscategory.categoryid' AFTER `tenanttype`;
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `perusahaan_alamat` text COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Alamat Perusahaan' AFTER `perusahaan`;
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `lessee_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Nama Penyewa' AFTER `picphone`;
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `lessee_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Telpon Penyewa' AFTER `lessee_name`;
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `lessee_email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Email Penyewa' AFTER `lessee_phone`;
ALTER TABLE `mstenant` ADD COLUMN IF NOT EXISTS `lessee_contact` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Contact Person Penyewa' AFTER `lessee_email`;

-- The choices (a name may only be added once)
INSERT INTO `mscategory` (`categoryid`, `name`, `type`, `status`, `created_user`, `created_datetime`)
SELECT v.`categoryid`, v.`name`, 'TYPE_TENANT', 'A', 'system', NOW()
  FROM (SELECT 'anchor' AS categoryid, 'Anchor' AS name UNION ALL SELECT 'f_b', 'F&B' UNION ALL SELECT 'retail', 'Retail'
        UNION ALL SELECT 'health_beauty', 'Health & Beauty' UNION ALL SELECT 'island_f_b', 'Island F&B' UNION ALL SELECT 'island_retail', 'Island Retail'
        UNION ALL SELECT 'pushcart', 'Pushcart' UNION ALL SELECT 'storage', 'Storage') v
 WHERE NOT EXISTS (SELECT 1 FROM `mscategory` c WHERE c.`type` = 'TYPE_TENANT' AND c.`name` = v.`name` COLLATE utf8mb4_unicode_ci);
