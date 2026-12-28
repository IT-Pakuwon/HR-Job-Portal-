-- Operation Non Teknik > "Action Plan" (route opnonteknik.ap = /action-plan), placed right under Master Setup and above Daily Parking. IAM DB (pgsql2). Idempotent.
-- Run only on a server that already has the code: the sidebar fails on a menu whose route does not exist.
-- Order becomes: Master Setup 1, Action Plan 2, Daily Parking 3, Daily Housekeeping 4.

-- Make room first, only the first time (before the menu exists), so running it again does not shift the others again.
UPDATE sys_menu SET menu_sort_order = menu_sort_order + 1
WHERE parent_menu_id = 'OPNONTEK' AND application_id = 'OPNONTEKAPP' AND menu_sort_order >= 2
  AND NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'OPNTACTIONPLAN' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'OPNTACTIONPLAN', 'Operation Non Teknik - Action Plan', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'OPNTACTIONPLAN' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OPNTACTIONPLAN', 'OPNONTEK', 'Action Plan', 'opnonteknik.ap',
       'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
       2, 'OPNTACTIONPLAN', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'OPNTACTIONPLAN' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT r.role_id, 'OPNTACTIONPLAN', 'OPNONTEK', 'A', 'system', now()
FROM (VALUES ('OPRNONTEKACCESS')) AS r(role_id)
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'OPNTACTIONPLAN' AND m.application_id = 'OPNONTEKAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = r.role_id AND x.menu_id = 'OPNTACTIONPLAN');

-- OMACCESS (Operation Manager) gets the menu too, view only: it sees every operation department but changes nothing.
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'OMACCESS', 'OPNTACTIONPLAN', 'OPNONTEK', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'OPNTACTIONPLAN' AND m.application_id = 'OPNONTEKAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'OMACCESS' AND x.menu_id = 'OPNTACTIONPLAN');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT r.role_id, 'OPNTACTIONPLAN', 'OPNONTEKAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('OPRNONTEKACCESS')) AS r(role_id)
CROSS JOIN (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = r.role_id AND x.screen_id = 'OPNTACTIONPLAN' AND x.access_name = a.access_name);

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'OMACCESS', 'OPNTACTIONPLAN', 'OPNONTEKAPP', 'VIEW', true, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'OMACCESS' AND x.screen_id = 'OPNTACTIONPLAN' AND x.access_name = 'VIEW');

-- GMACCESS and DIRECTORACCESS get the menu too, view only: like OMACCESS they see every operation department inside their companies.
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT r.role_id, 'OPNTACTIONPLAN', 'OPNONTEK', 'A', 'system', now()
FROM (VALUES ('GMACCESS'), ('DIRECTORACCESS')) AS r(role_id)
WHERE EXISTS (SELECT 1 FROM sys_role x WHERE x.role_id = r.role_id)
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = r.role_id AND x.menu_id = 'OPNTACTIONPLAN');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT r.role_id, 'OPNTACTIONPLAN', 'OPNONTEKAPP', 'VIEW', true, 'A', 'system', now()
FROM (VALUES ('GMACCESS'), ('DIRECTORACCESS')) AS r(role_id)
WHERE EXISTS (SELECT 1 FROM sys_role x WHERE x.role_id = r.role_id)
  AND NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = r.role_id AND x.screen_id = 'OPNTACTIONPLAN' AND x.access_name = 'VIEW');
