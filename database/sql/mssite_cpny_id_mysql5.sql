-- mssite.cpny_id: the company code of the site (ms_company.cpny_id: EP, AW, PSA, GPS) as a copy in dbtenancy, so WPS (which cannot read
-- Purchasing) and the tenancy screens know a site's company. Kept in sync from the Purchasing site master (ms_site) automatically.
-- dbtenancy / mysql5. Safe to re-run.
ALTER TABLE `mssite` ADD COLUMN IF NOT EXISTS `cpny_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'company code, copy of Purchasing ms_site.cpny_id' AFTER `companyid`;
ALTER TABLE `mssite` ADD KEY IF NOT EXISTS `idx_mssite_cpny` (`cpny_id`);

-- First fill: the sites that are linked to a Purchasing site (ms_site.tenancy_site_id). Check against db_purchasing_app.ms_site before running.
UPDATE `mssite` SET `cpny_id` = 'EP'  WHERE `siteid` = 'KK'  AND `cpny_id` IS NULL;
UPDATE `mssite` SET `cpny_id` = 'AW'  WHERE `siteid` = 'GC'  AND `cpny_id` IS NULL;
UPDATE `mssite` SET `cpny_id` = 'PSA' WHERE `siteid` = 'PBM' AND `cpny_id` IS NULL;
UPDATE `mssite` SET `cpny_id` = 'GPS' WHERE `siteid` = 'PMB' AND `cpny_id` IS NULL;
