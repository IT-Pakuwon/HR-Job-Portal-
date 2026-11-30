-- Tenancy Support > "Tenant Activity Log" menu (PGSQL2), after "Daily Checklist". Idempotent.
-- Role: ACCESSTR (Access Tenant Relation), VIEW/CREATE/EDIT/DELETE.
-- Run only on a server that already has the code: the sidebar fails on a menu whose route does not exist.

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSACTIVITYLOG', 'Tenancy Support - Tenant Activity Log', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSACTIVITYLOG' AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSACTIVITYLOG', 'TENANTSUPPORT', 'Tenant Activity Log', 'tenantsupport.activitylog',
       'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
       9, 'TSACTIVITYLOG', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSACTIVITYLOG' AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSACTIVITYLOG', 'TENANTSUPPORT', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSACTIVITYLOG' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSTR' AND x.menu_id = 'TSACTIVITYLOG');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSACTIVITYLOG', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSTR' AND x.screen_id = 'TSACTIVITYLOG' AND x.access_name = a.access_name);
