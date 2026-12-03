-- =====================================================================
-- Give the "Performance Appraisal" menu (PERFORMANCE_PLANNING) a screen id.
-- Run against LIVE db_iamsystem (PGSQL2 sys_* tables). Idempotent.
-- Menu status is NOT changed. Skipped if the menu does not exist on live.
-- =====================================================================
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_PLANNING', 'Performance Appraisal',
       COALESCE(m.application_id, 'PERFORMANCE_MANAGEMENT'), 'A', 'system', now()
FROM sys_menu m
WHERE m.menu_id = 'PERFORMANCE_PLANNING'
  AND NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'PERFORMANCE_PLANNING');

UPDATE sys_menu SET screen_id = 'PERFORMANCE_PLANNING'
WHERE menu_id = 'PERFORMANCE_PLANNING' AND screen_id IS NULL;

-- Access rights for every role that has the menu active
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT rm.role_id, s.screen_id, s.application_id, a.access_name, true, 'A', 'system', now()
FROM sys_role_menu rm
JOIN sys_screen s ON s.screen_id = 'PERFORMANCE_PLANNING'
CROSS JOIN (VALUES ('VIEW'), ('CREATE'), ('EDIT'), ('DELETE')) AS a(access_name)
WHERE rm.menu_id = 'PERFORMANCE_PLANNING' AND rm.status = 'A'
  AND NOT EXISTS (
      SELECT 1 FROM sys_access_right r
      WHERE r.role_id = rm.role_id AND r.screen_id = s.screen_id AND r.access_name = a.access_name
  );
