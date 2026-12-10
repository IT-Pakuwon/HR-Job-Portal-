-- Tenancy Support > TR Log > "Fit Out Log" menu (PGSQL2), after "Violation Log". Idempotent.
-- Role: ACCESSFITOUT (Access Fit Out), VIEW/CREATE/EDIT/DELETE.
-- Menu only: menu_route is NULL (sidebar renders '#') until the Fit Out Log screen/route exists.
-- Run tenant_support_fitout_role.sql first, and after tenant_support_trlog_menu.sql (needs the TSTRLOG group).

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSFITOUTLOG', 'Tenancy Support - Fit Out Log', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSFITOUTLOG' AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSFITOUTLOG', 'TSTRLOG', 'Fit Out Log', NULL,
       'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085',
       4, 'TSFITOUTLOG', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSFITOUTLOG' AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTLOG', 'TSTRLOG', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSFITOUTLOG' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSFITOUT' AND x.menu_id = 'TSFITOUTLOG');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTLOG', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSFITOUT' AND x.screen_id = 'TSFITOUTLOG' AND x.access_name = a.access_name);
