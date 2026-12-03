-- =====================================================================
-- 1) Screen ids for OPRAH menus DAC / DDP / ACP
-- 2) Remove the unused PADELDASH menu
-- Run against LIVE db_iamsystem (PGSQL2 sys_* tables). Idempotent.
-- Menu statuses are NOT changed.
-- =====================================================================
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT m.menu_id, v.screen_name, COALESCE(m.application_id, 'OPRAH'), 'A', 'system', now()
FROM sys_menu m
JOIN (VALUES ('DAC', 'Daily Activity'), ('DDP', 'Daily Department'), ('ACP', 'Action Plan')) AS v(menu_id, screen_name)
  ON v.menu_id = m.menu_id
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = m.menu_id);

UPDATE sys_menu SET screen_id = menu_id
WHERE menu_id IN ('DAC', 'DDP', 'ACP') AND screen_id IS NULL;

-- Access rights for every role that has the menu active
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT rm.role_id, s.screen_id, s.application_id, a.access_name, true, 'A', 'system', now()
FROM sys_role_menu rm
JOIN sys_screen s ON s.screen_id = rm.menu_id
CROSS JOIN (VALUES ('VIEW'), ('CREATE'), ('EDIT'), ('DELETE')) AS a(access_name)
WHERE rm.menu_id IN ('DAC', 'DDP', 'ACP') AND rm.status = 'A'
  AND NOT EXISTS (
      SELECT 1 FROM sys_access_right r
      WHERE r.role_id = rm.role_id AND r.screen_id = s.screen_id AND r.access_name = a.access_name
  );

-- Remove PADELDASH (only if it has no child menus)
DELETE FROM sys_role_menu
WHERE menu_id = 'PADELDASH'
  AND NOT EXISTS (SELECT 1 FROM sys_menu c WHERE c.parent_menu_id = 'PADELDASH');
DELETE FROM sys_menu
WHERE menu_id = 'PADELDASH'
  AND NOT EXISTS (SELECT 1 FROM sys_menu c WHERE c.parent_menu_id = 'PADELDASH');
