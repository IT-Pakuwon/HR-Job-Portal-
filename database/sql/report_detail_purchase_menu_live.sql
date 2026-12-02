-- Report Detail Purchase (KPI Purchaser), LIVE db_iamsystem. PGSQL2 / IAM DB. Idempotent.
-- The menu is added INACTIVE (status 'X'): activate later with
--   UPDATE sys_menu SET status = 'A' WHERE menu_id = 'REPORTPURCHASE' AND application_id = 'DASHBOARD';
-- Screen and access right are active, restricted to MGRPURCHACCESS.

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'REPORTPURCHASE', 'Report Detail Purchase', 'DASHBOARD', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'REPORTPURCHASE' AND application_id = 'DASHBOARD');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'REPORTPURCHASE', 'DASHBOARD', 'Report Detail Purchase', 'reportdetailpurchase',
       'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
       8, 'REPORTPURCHASE', 'DASHBOARD', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'REPORTPURCHASE' AND application_id = 'DASHBOARD');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'MGRPURCHACCESS', 'REPORTPURCHASE', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'MGRPURCHACCESS' AND x.menu_id = 'REPORTPURCHASE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'MGRPURCHACCESS', 'REPORTPURCHASE', 'DASHBOARD', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'MGRPURCHACCESS' AND x.screen_id = 'REPORTPURCHASE' AND x.access_name = 'VIEW');
