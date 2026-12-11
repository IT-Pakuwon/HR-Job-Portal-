-- The CHECKER user type is no longer used in Tenancy > User: existing CHECKER users become USER.
-- dbtenancy / mysql5. Safe to re-run.
--
-- BEFORE RUNNING: Checker TS (Posko) also let a legacy CHECKER user in by username
-- (TenantSupportCheckerController::posts). After this change those people only keep Posko access
-- if they hold the ACCESSCHECKERTS role in IAM (sys_user_role). List them first:
SELECT `username`, `name`, `siteid`, `status` FROM `user` WHERE `usertype` = 'CHECKER';

UPDATE `user`
   SET `usertype` = 'USER',
       `lastupdate_user` = 'system',
       `lastupdate_datetime` = NOW()
 WHERE `usertype` = 'CHECKER';
