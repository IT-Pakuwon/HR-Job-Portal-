-- =====================================================================
-- Project module: roles, menus and menu grants for db_iamsystem (live)
--
-- Run against db_iamsystem. Runs in one transaction and is safe to run
-- again. It does not assign any user to a role, and leaves
-- ORGPROJECTACCESS alone (see retire_orgprojectaccess.sql).
--
-- The "All Team" menu is added INACTIVE (status 'X'). A sidebar without
-- the all-team.index route throws on every page for users who can see the
-- menu, so switch it on only after the Team code is on the live server:
--
--   UPDATE sys_menu SET status = 'A', updated_by = 'system', updated_at = now()
--   WHERE menu_id = 'ALLTEAM' AND application_id = 'PROJECTAPP';
-- (Done on db_iamsystem on 2026-11-30. To switch it off again, set the
-- same row's status to 'X'.)
--
-- Before this script: PROJECT menu and PROJECTACCESS -> PROJECT grant
-- were status 'X'.
-- =====================================================================

BEGIN;

SET LOCAL search_path TO public;

DO $$
BEGIN
    IF current_database() <> 'db_iamsystem' THEN
        RAISE EXCEPTION 'Connected to %, expected db_iamsystem', current_database();
    END IF;
END $$;

-- 1. Roles
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT v.role_id, v.role_name, 'A', 'system', now()
FROM (VALUES
    ('CAPTACCESS',     'Captain Access (create/manage Teams)'),
    ('PROADMINACCESS', 'Project Admin Access (see all Teams/Projects)')
) AS v(role_id, role_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_role r WHERE r.role_id = v.role_id);

-- 2. Menus: switch on "Project", add "All Team"
UPDATE sys_menu SET status = 'A', updated_by = 'system', updated_at = now()
WHERE menu_id = 'PROJECT' AND application_id = 'PROJECTAPP' AND status <> 'A';

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'ALLTEAM', 'PROJECT', 'All Team', 'all-team.index',
       'M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z',
       0, 'ALLTEAM', 'PROJECTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'ALLTEAM' AND application_id = 'PROJECTAPP');

-- 3. Menu grants: re-activate existing rows, then add the missing ones
CREATE TEMP TABLE pm_grant (role_id varchar(50), menu_id varchar(50), parent_menu_id varchar(50)) ON COMMIT DROP;
INSERT INTO pm_grant VALUES
    ('PROJECTACCESS',  'PROJECT',    NULL),
    ('PROJECTACCESS',  'ALLTEAM',    'PROJECT'),
    ('PROJECTACCESS',  'ALLPROJECT', 'PROJECT'),
    ('CAPTACCESS',     'PROJECT',    NULL),
    ('CAPTACCESS',     'ALLTEAM',    'PROJECT'),
    ('PROADMINACCESS', 'PROJECT',    NULL),
    ('PROADMINACCESS', 'ALLTEAM',    'PROJECT'),
    ('PROADMINACCESS', 'ALLPROJECT', 'PROJECT');

UPDATE sys_role_menu rm SET status = 'A', updated_by = 'system', updated_at = now()
FROM pm_grant g
WHERE rm.role_id = g.role_id AND rm.menu_id = g.menu_id AND rm.status <> 'A';

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT g.role_id, g.menu_id, g.parent_menu_id, 'A', 'system', now()
FROM pm_grant g
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu rm WHERE rm.role_id = g.role_id AND rm.menu_id = g.menu_id);

COMMIT;
