-- =====================================================================
-- 7 : LIVE IAM database  (PostgreSQL, database: db_iamsystem)
-- Purchasing > Vendor group: Master Vendor and Penilaian Vendor
-- (vendor evaluation), copied from db_iamsystem_test2.
--   Part A  New role and menus, added INACTIVE (status 'X')
--   Part B  Switch on and move Vendor into the group - run only after
--           the code is live
-- Safe to re-run. Generated 2026-11-30. Part A was run on db_iamsystem that day.
-- =====================================================================
BEGIN;

-- Part A
-- VEACCESS: its holders see evaluations of all departments. No users are assigned here.
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'VEACCESS', 'Access Evaluasi Vendor', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'VEACCESS');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_icon, menu_sort_order, application_id, status, created_by, created_at)
SELECT 'VENDOREVAL', 'PURCH', 'Vendor',
       'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM17 8l2 2 3-3',
       11, 'PURCHAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'VENDOREVAL');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, application_id, status, created_by, created_at)
SELECT 'EVALVENDOR', 'VENDOREVAL', 'Penilaian Vendor', 'evaluasivendor',
       'M8.25 6.75h12M8.25 12h12M8.25 17.25h12M3.75 6.75h.008M3.75 12h.008M3.75 17.25h.008',
       2, 'PURCHAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'EVALVENDOR');

-- Same as test: every USERACCESS holder gets the menu and all six access rights.
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'USERACCESS', 'EVALVENDOR', 'VENDOREVAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'USERACCESS' AND menu_id = 'EVALVENDOR');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'USERACCESS', 'EVALVENDOR', 'PURCHAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE'),('APPROVE'),('FULLACCESS')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'USERACCESS' AND x.screen_id = 'EVALVENDOR' AND x.access_name = a.access_name);

COMMIT;

-- Part B : after the code is live (remove the leading "-- " and run it all together).
-- Moving Vendor under an inactive group would hide it, so keep these in one transaction.
-- BEGIN;
-- UPDATE sys_menu SET status = 'A', updated_by = 'system', updated_at = now()
-- WHERE application_id = 'PURCHAPP' AND menu_id IN ('VENDOREVAL', 'EVALVENDOR');
-- UPDATE sys_menu SET parent_menu_id = 'VENDOREVAL', menu_name = 'Master Vendor', menu_sort_order = 1,
--        updated_by = 'system', updated_at = now()
-- WHERE application_id = 'PURCHAPP' AND menu_id = 'VENDOR';
-- UPDATE sys_role_menu SET parent_menu_id = 'VENDOREVAL', updated_by = 'system', updated_at = now()
-- WHERE menu_id = 'VENDOR';
-- COMMIT;
