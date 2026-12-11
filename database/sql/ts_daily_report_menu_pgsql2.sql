-- Tenancy Support > "Daily Report" menu + screen (PGSQL2 / IAM). Idempotent.
-- Roles: ACCESSFITOUT (the PIC Fit Out: sees only the units where he is PIC FO) and ACCESSFITOUTADMIN (all units, summary, export).
-- Run only on a server that already has the code: the sidebar fails on a menu whose route does not exist.

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSDAILYREPORT', 'Tenancy Support - Daily Report PIC Fit Out', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSDAILYREPORT' AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSDAILYREPORT', 'TENANTSUPPORT', 'Daily Report', 'tenantsupport.dailyreport',
       'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
       9, 'TSDAILYREPORT', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSDAILYREPORT' AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT r.rid, 'TSDAILYREPORT', 'TENANTSUPPORT', 'A', 'system', now()
FROM (VALUES ('ACCESSFITOUT'), ('ACCESSFITOUTADMIN')) AS r(rid)
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSDAILYREPORT' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = r.rid AND x.menu_id = 'TSDAILYREPORT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT r.rid, 'TSDAILYREPORT', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('ACCESSFITOUT'), ('ACCESSFITOUTADMIN')) AS r(rid), (VALUES ('VIEW'),('CREATE'),('EDIT')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = r.rid AND x.screen_id = 'TSDAILYREPORT' AND x.access_name = a.access_name);

-- The menu may already exist as a placeholder (under "Fit Out Log") without a route: point it at the page.
UPDATE sys_menu SET menu_route = 'tenantsupport.dailyreport', updated_by = 'system', updated_at = now()
WHERE menu_id = 'TSDAILYREPORT' AND application_id = 'TENANTSUPPORTAPP' AND (menu_route IS NULL OR menu_route = '');
