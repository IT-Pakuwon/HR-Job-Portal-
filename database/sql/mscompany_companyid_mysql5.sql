-- mscompany: add companyid = the company code (IAM ms_company.cpny_id, e.g. EP, AW, PSA, GPS) next to companyname.
-- mscompany.id (auto number) stays: the old SIK/SIMKB/SIA documents point to it (trsik.companyid, mssite.companyid ...).
-- Run on dbtenancy (mysql5).
ALTER TABLE `mscompany` ADD COLUMN IF NOT EXISTS `companyid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'company code, ms_company.cpny_id' AFTER `id`;

-- Fill from the sites that already use the company (mssite.companyid = mscompany.id, mssite.cpny_id = the code).
UPDATE `mscompany` c JOIN `mssite` s ON s.`companyid` = c.`id` AND s.`cpny_id` IS NOT NULL AND s.`cpny_id` <> ''
   SET c.`companyid` = s.`cpny_id` WHERE c.`companyid` IS NULL;

ALTER TABLE `mscompany` ADD UNIQUE KEY IF NOT EXISTS `ux_mscompany_companyid` (`companyid`);
