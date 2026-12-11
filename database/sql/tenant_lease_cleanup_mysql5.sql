-- Lease cycles and Fit Out documents: msleasetenant / msdocumenttenant are used for Data Sewa, Data Memo Leasing, Jadwal Proyek Fit Out and the Fit Out documents.
-- mstenantdetail (made by mistake, same data) is dropped. Both tables point to the tenant code (mstenant.tenantid, e.g. TGC000001), not the auto number.
-- The memo's "Durasi Fit Out" is the project duration (project_weeks); "Tanggal Buka Toko" is mstenant.openingdate. Run on dbtenancy (mysql5), tables are empty.
DROP TABLE IF EXISTS `mstenantdetail`;
ALTER TABLE `msleasetenant` MODIFY `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'mstenant.tenantid';
ALTER TABLE `msleasetenant` DROP COLUMN `fitout_duration`, DROP COLUMN `opening_date`;
ALTER TABLE `msdocumenttenant` MODIFY `tenantid` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'mstenant.tenantid';
ALTER TABLE `msdocumenttenant` MODIFY `doctype_categoryid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'mscategory.categoryid';
