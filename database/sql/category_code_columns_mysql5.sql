-- The "*_categoryid" companions of a category name now keep the category CODE (mscategory.categoryid, e.g. unit_retail), not the numeric mscategory.id.
-- Affects msunit.unittype_categoryid, msunitdetail.ac_type_categoryid, mstenant.unittype_categoryid. Run on dbtenancy (mysql5), after mscategory_categoryid_mysql5.sql.
ALTER TABLE `msunit` MODIFY `unittype_categoryid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;
ALTER TABLE `msunitdetail` MODIFY `ac_type_categoryid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;
ALTER TABLE `mstenant` MODIFY `unittype_categoryid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

UPDATE `msunit` u JOIN `mscategory` c ON c.`type` = 'master_unit' AND c.`id` = u.`unittype_categoryid` SET u.`unittype_categoryid` = c.`categoryid`;
UPDATE `msunitdetail` d JOIN `mscategory` c ON c.`type` = 'master_AC' AND c.`id` = d.`ac_type_categoryid` SET d.`ac_type_categoryid` = c.`categoryid`;
UPDATE `mstenant` t JOIN `mscategory` c ON c.`type` = 'Tenant Type' AND c.`id` = t.`unittype_categoryid` SET t.`unittype_categoryid` = c.`categoryid`;
