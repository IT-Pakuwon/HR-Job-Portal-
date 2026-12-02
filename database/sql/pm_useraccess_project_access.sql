-- =====================================================================
-- LIVE IAM database  (PostgreSQL, database: db_iamsystem)
-- USERACCESS gets the same Project menus and access rights as
-- PROJECTACCESS (menu Project > All Team / All Project).
-- RUN ONLY AFTER THE CODE IS DEPLOYED (User::PROJECT_ACCESS_ROLES),
-- otherwise users see the menu and get "403 Forbidden".
-- Safe to re-run. Run on db_iamsystem 2026-12-01.
-- To undo: set status 'X' on the rows created here (role USERACCESS,
-- menus PROJECT/ALLTEAM/ALLPROJECT, application PROJECTAPP).
-- =====================================================================
BEGIN;

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'USERACCESS', m.menu_id, m.parent_menu_id, 'A', 'system', now()
FROM sys_menu m
WHERE m.application_id = 'PROJECTAPP'
  AND m.menu_id IN ('PROJECT', 'ALLTEAM', 'ALLPROJECT')
  AND NOT EXISTS (
      SELECT 1 FROM sys_role_menu r
      WHERE r.role_id = 'USERACCESS' AND r.menu_id = m.menu_id
  );

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'USERACCESS', s.screen_id, 'PROJECTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('ALLPROJECT'), ('ALLTEAM')) AS s(screen_id)
CROSS JOIN (VALUES ('VIEW'), ('CREATE'), ('EDIT'), ('DELETE'), ('APPROVE'), ('FULLACCESS')) AS a(access_name)
WHERE NOT EXISTS (
    SELECT 1 FROM sys_access_right x
    WHERE x.role_id = 'USERACCESS'
      AND x.screen_id = s.screen_id
      AND x.application_id = 'PROJECTAPP'
      AND x.access_name = a.access_name
);

-- Verification: 3 menus 'A', then 2 screens with 6 rights each
SELECT menu_id, status FROM sys_role_menu
WHERE role_id = 'USERACCESS' AND menu_id IN ('PROJECT', 'ALLTEAM', 'ALLPROJECT')
ORDER BY menu_id;

SELECT screen_id, count(*) AS rights FROM sys_access_right
WHERE role_id = 'USERACCESS' AND application_id = 'PROJECTAPP' AND status = 'A' AND access_right
GROUP BY screen_id
ORDER BY screen_id;

COMMIT;  -- change to ROLLBACK to dry-run
