-- GA Support > Report Detail Parking (PGSQL2 / IAM DB). Idempotent.
-- Visible only to role PARKINGACCESS. Run on the test IAM DB first, then live before deploy.

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'REPORTPARKING', 'Report Detail Parking', 'GAAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'REPORTPARKING' AND application_id = 'GAAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'REPORTPARKING', 'GA', 'Report Detail Parking', 'reportparking',
       COALESCE((SELECT MAX(menu_sort_order) FROM sys_menu WHERE parent_menu_id = 'GA' AND application_id = 'GAAPP'), 0) + 1,
       'REPORTPARKING', 'GAAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'REPORTPARKING' AND application_id = 'GAAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'PARKINGACCESS', 'REPORTPARKING', 'GA', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'PARKINGACCESS' AND x.menu_id = 'REPORTPARKING');

-- The route middleware (access:REPORTPARKING,VIEW) reads sys_access_right.
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'PARKINGACCESS', 'REPORTPARKING', 'GAAPP', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'PARKINGACCESS' AND x.screen_id = 'REPORTPARKING' AND x.access_name = 'VIEW');

-- Icon (parking "P" in a rounded square). Only fills an empty icon.
UPDATE sys_menu
SET menu_icon = 'M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2zM9.5 17V7.5h3.25a2.75 2.75 0 010 5.5H9.5',
    updated_by = 'system', updated_at = now()
WHERE menu_id = 'REPORTPARKING' AND application_id = 'GAAPP' AND (menu_icon IS NULL OR trim(menu_icon) = '');
