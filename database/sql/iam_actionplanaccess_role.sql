-- New role ACTIONPLANACCESS: sees the Action Plan of every operation department (inside the user's companies) but changes nothing.
-- IAM DB (pgsql2). Run after opnonteknik_action_plan_menu.sql. Idempotent. Users are assigned to the role separately.
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ACTIONPLANACCESS', 'Access Action Plan (view all)', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'ACTIONPLANACCESS');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACTIONPLANACCESS', 'OPNTACTIONPLAN', 'OPNONTEK', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'OPNTACTIONPLAN' AND m.application_id = 'OPNONTEKAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACTIONPLANACCESS' AND x.menu_id = 'OPNTACTIONPLAN');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACTIONPLANACCESS', 'OPNTACTIONPLAN', 'OPNONTEKAPP', 'VIEW', true, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACTIONPLANACCESS' AND x.screen_id = 'OPNTACTIONPLAN' AND x.access_name = 'VIEW');
