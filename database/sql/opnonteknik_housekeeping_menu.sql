-- Operation Non Teknik > "Daily Housekeeping" (route opnonteknik.hk = /daily-housekeeping), visible to role USERACCESS like Daily Parking. IAM DB (pgsql2). Idempotent.
-- Run only on a server that already has the code: the sidebar fails on a menu whose route does not exist.
-- Also needed once per company in Manage Approval: an approval line for doctype DHK, department HOUSEKEEPING (otherwise Submit says the approval line is not set up).
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'OPNTDAILYHK', 'Operation Non Teknik - Daily Housekeeping', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'OPNTDAILYHK' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OPNTDAILYHK', 'OPNONTEK', 'Daily Housekeeping', 'opnonteknik.hk',
       'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z',
       3, 'OPNTDAILYHK', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'OPNTDAILYHK' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILYHK', 'OPNONTEK', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'OPNTDAILYHK' AND m.application_id = 'OPNONTEKAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'USERACCESS' AND x.menu_id = 'OPNTDAILYHK');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILYHK', 'OPNONTEKAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'USERACCESS' AND x.screen_id = 'OPNTDAILYHK' AND x.access_name = a.access_name);

-- Name of the doctype for the dashboards ("Document" column and doctype dropdown); the numbers are made by the controller, the counter is not used.
INSERT INTO ms_autonbr (doctype, doctype_descr, year, month, number, status, created_by, created_at)
SELECT 'DHK', 'Daily Housekeeping', to_char(now(), 'YYYY'), to_char(now(), 'MM'), 0, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM ms_autonbr WHERE doctype = 'DHK');
