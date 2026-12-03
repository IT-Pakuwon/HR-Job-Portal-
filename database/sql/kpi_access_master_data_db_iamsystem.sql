-- =====================================================================
-- KPI Access role + "Master Data" menu (Performance Management)
-- Run against LIVE db_iamsystem (PGSQL2 sys_* tables). Idempotent.
-- Same data the migration 2026_12_03_100000_add_kpi_access_master_data_menu
-- creates on db_iamsystem_test2, except the MENU IS INACTIVE here (status 'X').
-- To go live later: UPDATE sys_menu SET status = 'A' WHERE menu_id = 'PERFORMANCE_MASTER_DATA';
-- Requires the PERFORMANCE_MANAGEMENT parent menu to exist already
-- (the menu row is skipped if it does not).
-- =====================================================================

-- ── Role ─────────────────────────────────────────────────────────────
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'KPIACCESS', 'KPI Access', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'KPIACCESS');

-- ── Screen (application copied from the parent menu) ─────────────────
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_MASTER_DATA', 'Performance Master Data',
       COALESCE((SELECT application_id FROM sys_menu WHERE menu_id = 'PERFORMANCE_MANAGEMENT'), 'PERFORMANCE_MANAGEMENT'),
       'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'PERFORMANCE_MASTER_DATA');

-- ── Menu (INACTIVE) ──────────────────────────────────────────────────
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_MASTER_DATA', 'PERFORMANCE_MANAGEMENT', 'Master Data',
       'performance-management.master-data.index',
       'M4 7c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zm0 5c0 1.7 3.6 3 8 3s8-1.3 8-3M4 7v10c0 1.7 3.6 3 8 3s8-1.3 8-3V7',
       2, 'PERFORMANCE_MASTER_DATA', p.application_id, 'X', 'system', now()
FROM sys_menu p
WHERE p.menu_id = 'PERFORMANCE_MANAGEMENT'
  AND NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'PERFORMANCE_MASTER_DATA');

-- ── Role -> menu: KPIACCESS + HCBPACCESS 'A', every other role 'X' ───
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT r.role_id, 'PERFORMANCE_MASTER_DATA', 'PERFORMANCE_MANAGEMENT',
       CASE WHEN r.role_id IN ('KPIACCESS', 'HCBPACCESS') THEN 'A' ELSE 'X' END,
       'system', now()
FROM sys_role r
WHERE r.status = 'A'
  AND EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'PERFORMANCE_MASTER_DATA')
  AND NOT EXISTS (
      SELECT 1 FROM sys_role_menu rm
      WHERE rm.role_id = r.role_id AND rm.menu_id = 'PERFORMANCE_MASTER_DATA'
  );

-- ── Access rights (role x screen x action) ───────────────────────────
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT ro.role_id, s.screen_id, s.application_id, a.access_name, true, 'A', 'system', now()
FROM sys_screen s
CROSS JOIN (VALUES ('KPIACCESS'), ('HCBPACCESS')) AS ro(role_id)
CROSS JOIN (VALUES ('VIEW'), ('CREATE'), ('EDIT'), ('DELETE')) AS a(access_name)
WHERE s.screen_id = 'PERFORMANCE_MASTER_DATA'
  AND EXISTS (SELECT 1 FROM sys_role WHERE role_id = ro.role_id)
  AND NOT EXISTS (
      SELECT 1 FROM sys_access_right r
      WHERE r.role_id = ro.role_id AND r.screen_id = s.screen_id AND r.access_name = a.access_name
  );

-- ── User assignment ──────────────────────────────────────────────────
INSERT INTO sys_user_role (username, role_id, status, created_by, created_at)
SELECT 'bedriamaail', 'KPIACCESS', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'KPIACCESS')
  AND NOT EXISTS (SELECT 1 FROM sys_user_role WHERE username = 'bedriamaail' AND role_id = 'KPIACCESS');
