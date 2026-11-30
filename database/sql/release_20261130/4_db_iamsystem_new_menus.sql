-- =====================================================================
-- 4 : LIVE IAM database  (PostgreSQL, database: db_iamsystem)
-- Additions after commit 20261130_1035:
--   Part A  Profile > notification panel choice (column on ms_user)
--   Part B  Four Tenancy Support menus, added INACTIVE (status 'X')
--   Part C  Switch the menus on - run only after the code is live
-- Safe to re-run. Generated and run on db_iamsystem 2026-11-30.
-- =====================================================================
BEGIN;

-- Part A
ALTER TABLE ms_user
    ADD COLUMN IF NOT EXISTS notif_panel VARCHAR(10) NOT NULL DEFAULT 'default';

-- Part B

-- ---------- calendar ----------

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSCALENDAR', 'Tenancy Support - Calendar Event', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSCALENDAR' AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSCALENDAR', 'TENANTSUPPORT', 'Calendar Event', 'tenantsupport.calendar',
       'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
       7, 'TSCALENDAR', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSCALENDAR' AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSCALENDAR', 'TENANTSUPPORT', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSCALENDAR' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSTR' AND x.menu_id = 'TSCALENDAR');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSCALENDAR', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSTR' AND x.screen_id = 'TSCALENDAR' AND x.access_name = a.access_name);

-- ---------- dailychecklist ----------

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSDAILYCHECKLIST', 'Tenancy Support - Daily Checklist', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSDAILYCHECKLIST' AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSDAILYCHECKLIST', 'TENANTSUPPORT', 'Daily Checklist', 'tenantsupport.dailychecklist',
       'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
       8, 'TSDAILYCHECKLIST', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSDAILYCHECKLIST' AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSDAILYCHECKLIST', 'TENANTSUPPORT', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSDAILYCHECKLIST' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSTR' AND x.menu_id = 'TSDAILYCHECKLIST');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSDAILYCHECKLIST', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSTR' AND x.screen_id = 'TSDAILYCHECKLIST' AND x.access_name = a.access_name);

-- ---------- activitylog ----------

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSACTIVITYLOG', 'Tenancy Support - Tenant Activity Log', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSACTIVITYLOG' AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSACTIVITYLOG', 'TENANTSUPPORT', 'Tenant Activity Log', 'tenantsupport.activitylog',
       'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
       9, 'TSACTIVITYLOG', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSACTIVITYLOG' AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSACTIVITYLOG', 'TENANTSUPPORT', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSACTIVITYLOG' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSTR' AND x.menu_id = 'TSACTIVITYLOG');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSACTIVITYLOG', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSTR' AND x.screen_id = 'TSACTIVITYLOG' AND x.access_name = a.access_name);

-- ---------- violationlog ----------

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSVIOLATIONLOG', 'Tenancy Support - Violation Log', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSVIOLATIONLOG' AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSVIOLATIONLOG', 'TENANTSUPPORT', 'Violation Log', 'tenantsupport.violationlog',
       'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
       10, 'TSVIOLATIONLOG', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSVIOLATIONLOG' AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSVIOLATIONLOG', 'TENANTSUPPORT', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSVIOLATIONLOG' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSTR' AND x.menu_id = 'TSVIOLATIONLOG');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSVIOLATIONLOG', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSTR' AND x.screen_id = 'TSVIOLATIONLOG' AND x.access_name = a.access_name);

COMMIT;

-- Part C : switch on after the code is live (remove the leading "-- ")
-- UPDATE sys_menu SET status = 'A', updated_by = 'system', updated_at = now()
-- WHERE application_id = 'TENANTSUPPORTAPP'
--   AND menu_id IN ('TSCALENDAR', 'TSDAILYCHECKLIST', 'TSACTIVITYLOG', 'TSVIOLATIONLOG');
