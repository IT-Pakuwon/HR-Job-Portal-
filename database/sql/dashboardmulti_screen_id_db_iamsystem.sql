-- =====================================================================
-- Screen id for the "Overview" menu (DASHBOARDMULTI, route 'dashboard').
-- Run against LIVE db_iamsystem (PGSQL2 sys_* tables). Idempotent.
-- Menu status is NOT changed. Not in MultiDashboardController::DASHBOARD_COMPONENTS,
-- so it does not appear in the homepage-dashboard pickers.
-- =====================================================================
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'DASHBOARDMULTI', 'Overview', COALESCE(m.application_id, 'DASHBOARD'), 'A', 'system', now()
FROM sys_menu m
WHERE m.menu_id = 'DASHBOARDMULTI'
  AND NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'DASHBOARDMULTI');

UPDATE sys_menu SET screen_id = 'DASHBOARDMULTI'
WHERE menu_id = 'DASHBOARDMULTI' AND screen_id IS NULL;

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT rm.role_id, s.screen_id, s.application_id, a.access_name, true, 'A', 'system', now()
FROM sys_role_menu rm
JOIN sys_screen s ON s.screen_id = 'DASHBOARDMULTI'
CROSS JOIN (VALUES ('VIEW'), ('CREATE'), ('EDIT'), ('DELETE')) AS a(access_name)
WHERE rm.menu_id = 'DASHBOARDMULTI' AND rm.status = 'A'
  AND NOT EXISTS (
      SELECT 1 FROM sys_access_right r
      WHERE r.role_id = rm.role_id AND r.screen_id = s.screen_id AND r.access_name = a.access_name
  );
