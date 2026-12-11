-- user: siteid right after name (only the column order changes). Run on dbtenancy (mysql5).
ALTER TABLE `user` MODIFY `siteid` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `name`;
