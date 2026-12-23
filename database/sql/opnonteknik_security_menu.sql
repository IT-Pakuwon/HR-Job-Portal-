-- Operation Non Teknik > "Daily Security" (route opnonteknik.sc = /daily-security), visible to role USERACCESS like Daily Parking. IAM DB (pgsql2). Idempotent.
-- Run only on a server that already has the code: the sidebar fails on a menu whose route does not exist.
-- Also needed once per company in Manage Approval: an approval line for doctype DSC, department SECURITY (otherwise Submit says the approval line is not set up).
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'OPNTDAILYSC', 'Operation Non Teknik - Daily Security', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'OPNTDAILYSC' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OPNTDAILYSC', 'OPNONTEK', 'Daily Security', 'opnonteknik.sc',
       'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
       4, 'OPNTDAILYSC', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'OPNTDAILYSC' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILYSC', 'OPNONTEK', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'OPNTDAILYSC' AND m.application_id = 'OPNONTEKAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'USERACCESS' AND x.menu_id = 'OPNTDAILYSC');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILYSC', 'OPNONTEKAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'USERACCESS' AND x.screen_id = 'OPNTDAILYSC' AND x.access_name = a.access_name);

-- Name of the doctype for the dashboards ("Document" column and doctype dropdown); the numbers are made by the controller, the counter is not used.
INSERT INTO ms_autonbr (doctype, doctype_descr, year, month, number, status, created_by, created_at)
SELECT 'DSC', 'Daily Security', to_char(now(), 'YYYY'), to_char(now(), 'MM'), 0, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM ms_autonbr WHERE doctype = 'DSC');
