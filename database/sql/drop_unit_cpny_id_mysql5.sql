-- msunit no longer keeps cpny_id: the company comes from mssite.cpny_id through siteid. Run on dbtenancy (mysql5).
ALTER TABLE `msunit` DROP COLUMN `cpny_id`;
