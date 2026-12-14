-- Fit Out Log > "Report Detail FO" (weekly report: General / Tenant / PIC FO). PGSQL2 / IAM. Idempotent.
-- Role: ACCESSFITOUTADMIN (the admin sees Fit Out Log under TR Log, like the other Fit Out menus). Super admin sees everything.
-- Run only on a server that already has the code: the sidebar fails on a menu whose route does not exist.

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSFITOUTREPORT', 'Tenancy Support - Report Detail FO', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSFITOUTREPORT' AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSFITOUTREPORT', 'TSFITOUTLOG', 'Report Detail FO', 'tenantsupport.fitoutreport',
       'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
       2, 'TSFITOUTREPORT', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSFITOUTREPORT' AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSFITOUTREPORT', 'TSTRLOG', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSFITOUTREPORT' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSFITOUTADMIN' AND x.menu_id = 'TSFITOUTREPORT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSFITOUTREPORT', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'), ('CREATE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSFITOUTADMIN' AND x.screen_id = 'TSFITOUTREPORT' AND x.access_name = a.access_name);

-- ACCESSFITOUT (PIC Fit Out) opens Report Detail FO too, but only for the sites of their companies (the controller scopes it).
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTREPORT', 'TSFITOUTLOG', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSFITOUTREPORT' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSFITOUT' AND x.menu_id = 'TSFITOUTREPORT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTREPORT', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'), ('CREATE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSFITOUT' AND x.screen_id = 'TSFITOUTREPORT' AND x.access_name = a.access_name);
