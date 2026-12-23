-- Master Unit: store name kept on units made without IFCA, so they can be matched to an IFCA lot later (dbtenancytest, run on live before deploy)
ALTER TABLE `msunit` ADD COLUMN `store_name` varchar(150) NULL AFTER `unitsize`;
