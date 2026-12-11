-- msunitdetail: columns grouped as Utilities, Air & AC, Fire protection, Telecom, then audit. Only the order changes. Run on dbtenancy (mysql5).
ALTER TABLE `msunitdetail`
  MODIFY `ac_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `gas_inch`,
  MODIFY `ac_type_categoryid` bigint(20) unsigned DEFAULT NULL AFTER `ac_type`,
  MODIFY `ac_count` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Jumlah AC (unit/VD)' AFTER `ac_type_categoryid`,
  MODIFY `exhaust_cfm` decimal(12,2) DEFAULT NULL AFTER `ac_count`,
  MODIFY `fresh_air_cfm` decimal(12,2) DEFAULT NULL AFTER `exhaust_cfm`;
