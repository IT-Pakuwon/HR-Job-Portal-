-- =====================================================================
-- LIVE IAM database  (PostgreSQL, database: db_iamsystem)
-- "All Project" and "Penilaian Vendor" had no sys_menu.screen_id, so they
-- showed no star and could not be added to My Favourites.
--   1  register the screens in sys_screen (ALLTEAM was missing there too)
--   2  set screen_id on the two menus (only where it is still empty)
--   3  PROJECTAPP: PROADMINACCESS and PROJECTACCESS get all six access
--      rights on All Project and All Team
-- EVALVENDOR matches the screen id its routes and access rights already use;
-- USERACCESS already has its menu and all six rights.
-- Safe to re-run. Run on db_iamsystem 2026-12-01.
-- =====================================================================
BEGIN;

-- 1
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT v.screen_id, v.screen_name, v.application_id, 'A', 'system', now()
FROM (VALUES
    ('ALLPROJECT', 'All Project',      'PROJECTAPP'),
    ('ALLTEAM',    'All Team',         'PROJECTAPP'),
    ('EVALVENDOR', 'Penilaian Vendor', 'PURCHAPP')
) AS v(screen_id, screen_name, application_id)
WHERE NOT EXISTS (
    SELECT 1 FROM sys_screen s
    WHERE s.screen_id = v.screen_id AND s.application_id = v.application_id
);

-- 2
UPDATE sys_menu SET screen_id = menu_id, updated_by = 'system', updated_at = now()
WHERE ((menu_id = 'ALLPROJECT' AND application_id = 'PROJECTAPP')
    OR (menu_id = 'EVALVENDOR' AND application_id = 'PURCHAPP'))
  AND coalesce(screen_id, '') = '';

-- 3
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT r.role_id, s.screen_id, 'PROJECTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('PROADMINACCESS'), ('PROJECTACCESS')) AS r(role_id)
CROSS JOIN (VALUES ('ALLPROJECT'), ('ALLTEAM')) AS s(screen_id)
CROSS JOIN (VALUES ('VIEW'), ('CREATE'), ('EDIT'), ('DELETE'), ('APPROVE'), ('FULLACCESS')) AS a(access_name)
WHERE NOT EXISTS (
    SELECT 1 FROM sys_access_right x
    WHERE x.role_id = r.role_id
      AND x.screen_id = s.screen_id
      AND x.application_id = 'PROJECTAPP'
      AND x.access_name = a.access_name
);

-- Verification A: 3 rows, screen_id filled, screen_rows = 1 each
SELECT m.application_id, m.menu_id, m.menu_name, m.screen_id, count(s.id) AS screen_rows
FROM sys_menu m
LEFT JOIN sys_screen s ON s.screen_id = m.screen_id AND s.application_id = m.application_id
WHERE m.menu_id IN ('ALLPROJECT', 'ALLTEAM', 'EVALVENDOR')
GROUP BY m.application_id, m.menu_id, m.menu_name, m.screen_id;

-- Verification B: 4 rows for PROJECTAPP + 1 for USERACCESS, rights = 6 each
SELECT role_id, application_id, screen_id, count(*) AS rights
FROM sys_access_right
WHERE status = 'A' AND access_right
  AND ((application_id = 'PROJECTAPP' AND role_id IN ('PROADMINACCESS', 'PROJECTACCESS'))
    OR (screen_id = 'EVALVENDOR' AND role_id = 'USERACCESS'))
GROUP BY role_id, application_id, screen_id
ORDER BY application_id, role_id, screen_id;

COMMIT;  -- change to ROLLBACK to dry-run
