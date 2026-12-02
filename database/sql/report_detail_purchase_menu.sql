-- Report Detail Purchase (KPI Purchaser) under the Dashboard menu, after Legal Lease. PGSQL2 / IAM DB. Idempotent.
-- Run on the test IAM DB first, then live before deploy.

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'REPORTPURCHASE', 'Report Detail Purchase', 'DASHBOARD', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'REPORTPURCHASE' AND application_id = 'DASHBOARD');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'REPORTPURCHASE', 'DASHBOARD', 'Report Detail Purchase', 'reportdetailpurchase', 8, 'REPORTPURCHASE', 'DASHBOARD', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'REPORTPURCHASE' AND application_id = 'DASHBOARD');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT r.role_id, 'REPORTPURCHASE', NULL, 'A', 'system', now()
FROM (VALUES ('MGRPURCHACCESS')) AS r(role_id)
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = r.role_id AND x.menu_id = 'REPORTPURCHASE');

-- Only MGRPURCHACCESS may open this menu: drop any other role.
DELETE FROM sys_role_menu WHERE menu_id = 'REPORTPURCHASE' AND role_id <> 'MGRPURCHACCESS';

-- The route middleware (access:REPORTPURCHASE,VIEW) reads sys_access_right, not sys_role_menu.
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'MGRPURCHACCESS', 'REPORTPURCHASE', 'DASHBOARD', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'MGRPURCHACCESS' AND x.screen_id = 'REPORTPURCHASE' AND x.access_name = 'VIEW');

DELETE FROM sys_access_right WHERE screen_id = 'REPORTPURCHASE' AND role_id <> 'MGRPURCHACCESS';
