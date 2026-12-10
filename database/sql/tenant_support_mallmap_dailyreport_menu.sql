-- Tenancy Support > TR Log > "Mall Map" and "Daily Report" menus (PGSQL2), after "Fit Out Log". Idempotent.
-- Role: ACCESSFITOUT, VIEW/CREATE/EDIT/DELETE. Menu only: menu_route NULL until the screens exist.

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT v.id, v.nm, 'TENANTSUPPORTAPP', 'A', 'system', now()
FROM (VALUES ('TSMALLMAP', 'Tenancy Support - Mall Map'), ('TSDAILYREPORT', 'Tenancy Support - Daily Report')) AS v(id, nm)
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = v.id AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT v.id, 'TSTRLOG', v.nm, NULL, v.icon, v.so, v.id, 'TENANTSUPPORTAPP', 'A', 'system', now()
FROM (VALUES
  ('TSMALLMAP', 'Mall Map', 5, 'M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z'),
  ('TSDAILYREPORT', 'Daily Report', 6, 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z')
) AS v(id, nm, so, icon)
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = v.id AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUT', v.id, 'TSTRLOG', 'A', 'system', now()
FROM (VALUES ('TSMALLMAP'), ('TSDAILYREPORT')) AS v(id)
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = v.id AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSFITOUT' AND x.menu_id = v.id);

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSFITOUT', v.id, 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('TSMALLMAP'), ('TSDAILYREPORT')) AS v(id)
CROSS JOIN (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSFITOUT' AND x.screen_id = v.id AND x.access_name = a.access_name);
