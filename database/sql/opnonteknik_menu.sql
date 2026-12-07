-- Operation Non Teknik (PGSQL2 / IAM): application, role, screen, menus, role access. Idempotent.
--   OPNONTEK "Operation Non Teknik"
--     └─ OPNTMASTER "Master Setup"   (route opnonteknik.master)
-- Role: OPRNONTEKACCESS (Operation Non Teknik Access), VIEW/CREATE/EDIT/DELETE. Assigned to bedriamaail.
-- Visible only to role OPRNONTEKACCESS (no admin bypass). Every non-parent menu carries a screen_id.
-- Run only on a server that already has the code: the sidebar fails on a menu whose route does not exist.

INSERT INTO sys_application (application_id, application_name, status, created_by, created_at)
SELECT 'OPNONTEKAPP', 'Operation Non Teknik APP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_application WHERE application_id = 'OPNONTEKAPP');

INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'Operation Non Teknik Access', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'OPRNONTEKACCESS');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'OPNTMASTER', 'Operation Non Teknik - Master Setup', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'OPNTMASTER' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT v.menu_id, v.parent_menu_id, v.menu_name, v.menu_route, v.menu_icon, v.sort_order, v.screen_id, 'OPNONTEKAPP', 'A', 'system', now()
FROM (VALUES
  ('OPNONTEK',   NULL::varchar,  'Operation Non Teknik', NULL::varchar,
     'M2.25 21h19.5M3.75 3v18m16.5-18v18M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75',
     21, NULL::varchar),
  ('OPNTMASTER', 'OPNONTEK',     'Master Setup', 'opnonteknik.master',
     'M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75',
     1, 'OPNTMASTER')
) AS v(menu_id, parent_menu_id, menu_name, menu_route, menu_icon, sort_order, screen_id)
WHERE NOT EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = v.menu_id AND m.application_id = 'OPNONTEKAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'OPNTMASTER', 'OPNONTEK', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'OPNTMASTER' AND m.application_id = 'OPNONTEKAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'OPRNONTEKACCESS' AND x.menu_id = 'OPNTMASTER');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'OPNTMASTER', 'OPNONTEKAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'OPRNONTEKACCESS' AND x.screen_id = 'OPNTMASTER' AND x.access_name = a.access_name);

INSERT INTO sys_user_role (username, role_id, status, created_by, created_at)
SELECT 'bedriamaail', 'OPRNONTEKACCESS', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_user_role WHERE username = 'bedriamaail' AND role_id = 'OPRNONTEKACCESS');

-- Cleanup: the first draft used role ACCESSOPNT (test DB only); remove it.
DELETE FROM sys_user_role WHERE role_id = 'ACCESSOPNT';
DELETE FROM sys_access_right WHERE role_id = 'ACCESSOPNT';
DELETE FROM sys_role_menu WHERE role_id = 'ACCESSOPNT';
DELETE FROM sys_role WHERE role_id = 'ACCESSOPNT';

-- Operation Non Teknik > "Daily Parking" (route opnonteknik.daily = /daily-parking), visible to role USERACCESS (Access User), VIEW/CREATE/EDIT/DELETE.
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'OPNTDAILY', 'Operation Non Teknik - Daily Parking', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'OPNTDAILY' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OPNTDAILY', 'OPNONTEK', 'Daily Parking', 'opnonteknik.daily',
       'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
       2, 'OPNTDAILY', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'OPNTDAILY' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILY', 'OPNONTEK', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'OPNTDAILY' AND m.application_id = 'OPNONTEKAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'USERACCESS' AND x.menu_id = 'OPNTDAILY');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILY', 'OPNONTEKAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'USERACCESS' AND x.screen_id = 'OPNTDAILY' AND x.access_name = a.access_name);

-- It was first called "Daily Department": rename the rows that already exist.
UPDATE sys_menu SET menu_name = 'Daily Parking', menu_route = 'opnonteknik.daily', updated_by = 'system', updated_at = now()
WHERE menu_id = 'OPNTDAILY' AND application_id = 'OPNONTEKAPP' AND (menu_name <> 'Daily Parking' OR menu_route <> 'opnonteknik.daily');
UPDATE sys_screen SET screen_name = 'Operation Non Teknik - Daily Parking', updated_by = 'system', updated_at = now()
WHERE screen_id = 'OPNTDAILY' AND application_id = 'OPNONTEKAPP' AND screen_name <> 'Operation Non Teknik - Daily Parking';
