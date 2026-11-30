-- Tenancy Support > "Calendar Event" menu (PGSQL2), last entry of the group. Idempotent.
-- Role: ACCESSTR (Access Tenant Relation), VIEW/CREATE/EDIT/DELETE.
-- Run only on a server that already has the code: the sidebar fails on a menu whose route does not exist.

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSCALENDAR', 'Tenancy Support - Calendar Event', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSCALENDAR' AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSCALENDAR', 'TENANTSUPPORT', 'Calendar Event', 'tenantsupport.calendar',
       'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
       7, 'TSCALENDAR', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSCALENDAR' AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSCALENDAR', 'TENANTSUPPORT', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSCALENDAR' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSTR' AND x.menu_id = 'TSCALENDAR');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSCALENDAR', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSTR' AND x.screen_id = 'TSCALENDAR' AND x.access_name = a.access_name);
