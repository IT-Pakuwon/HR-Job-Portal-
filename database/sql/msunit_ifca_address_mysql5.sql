-- msunit.ifca_address = the IFCA company address of the latest contract of the unit at creation (npwp_addr, else mailing_addr).
-- A new tenant starts with it as Company Address; the user can edit it. Run on dbtenancy (mysql5). Existing units are filled by the app (see below).
ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_address` text COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA company address at creation' AFTER `ifca_company`;

ALTER TABLE `msunit` ADD COLUMN IF NOT EXISTS `ifca_email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IFCA contract e-mail at creation (email_addr, else email_addr2); starts the Lessee Email of a new tenant' AFTER `ifca_address`;
