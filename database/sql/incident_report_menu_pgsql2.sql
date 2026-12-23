-- Incident Report Log (TIR) menu under "Operation Non Teknik" (PGSQL2 / IAM). Idempotent.
-- Roles + access rights are copied from the Daily Security menu (OPNTDAILYSC), so the same people see it.
-- Run only on a server that already has the code: the sidebar fails on a menu whose route does not exist.
-- Also needs ms_approval lines for doctype 'TIR' per company + department_opr_id (see bottom).

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'OPNTINCIDENT', 'Operation Non Teknik - Incident Report Log', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'OPNTINCIDENT' AND s.application_id = 'OPNONTEKAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OPNTINCIDENT', 'OPNONTEK', 'Incident Report Log', 'incident-report',
       (SELECT menu_icon FROM sys_menu WHERE menu_id = 'OPNTDAILYSC' LIMIT 1),
       5, 'OPNTINCIDENT', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'OPNTINCIDENT' AND x.application_id = 'OPNONTEKAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT DISTINCT rm.role_id, 'OPNTINCIDENT', 'OPNONTEK', 'A', 'system', now()
FROM sys_role_menu rm
WHERE rm.menu_id = 'OPNTDAILYSC'
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = rm.role_id AND x.menu_id = 'OPNTINCIDENT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT ar.role_id, 'OPNTINCIDENT', 'OPNONTEKAPP', ar.access_name, ar.access_right, 'A', 'system', now()
FROM sys_access_right ar
WHERE ar.screen_id = 'OPNTDAILYSC'
  AND NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = ar.role_id AND x.screen_id = 'OPNTINCIDENT' AND x.access_name = ar.access_name);

-- Jenis Kejadian (ms_category type = 'Incident_report'). Starter values -- edit freely.
INSERT INTO ms_category (doctype, categoryid, category_name, type, status, created_by, created_at)
SELECT 'TIR', v.id, v.name, 'Incident_report', 'A', 'system', now()
FROM (VALUES ('PENCURIAN','Pencurian'), ('KEBAKARAN','Kebakaran'), ('KECELAKAAN','Kecelakaan'),
             ('PERKELAHIAN','Perkelahian / Keributan'), ('VANDALISME','Vandalisme / Perusakan'), ('LAINNYA','Lainnya')) AS v(id, name)
WHERE NOT EXISTS (SELECT 1 FROM ms_category c WHERE c.categoryid = v.id AND c.type = 'Incident_report');

-- Approval chain (per company + Type Incident). Example only, fill real approvers:
-- INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, status, created_by, created_at)
-- VALUES (1, 'TIR', 'AW', 'SECURITY', '<username>', '<name>', 'Normal', 'A', 'system', now());

-- Setup button (Jenis Kejadian categories): needs the SETUP right. Given to the role that owns Master Setup.
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'OPNTINCIDENT', 'OPNONTEK', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'OPRNONTEKACCESS' AND x.menu_id = 'OPNTINCIDENT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'OPNTINCIDENT', 'OPNONTEKAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('VIEW'), ('CREATE'), ('EDIT'), ('SETUP')) AS a(access_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'OPRNONTEKACCESS' AND x.screen_id = 'OPNTINCIDENT' AND x.access_name = a.access_name);

-- 2026-12-23 access: USERACCESS has no access. OM / GM / Director view (and approve) every report of their company;
-- OPRNONTEKACCESS (granted above) sees only the reports it created.
DELETE FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'OPNTINCIDENT';
DELETE FROM sys_role_menu    WHERE role_id = 'USERACCESS' AND menu_id   = 'OPNTINCIDENT';

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT r.role_id, 'OPNTINCIDENT', 'OPNONTEK', 'A', 'system', now()
FROM (VALUES ('OMACCESS'), ('GMACCESS'), ('DIRECTORACCESS')) AS r(role_id)
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = r.role_id AND x.menu_id = 'OPNTINCIDENT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT r.role_id, 'OPNTINCIDENT', 'OPNONTEKAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('OMACCESS'), ('GMACCESS'), ('DIRECTORACCESS')) AS r(role_id)
CROSS JOIN (VALUES ('VIEW'), ('EDIT')) AS a(access_name)   -- EDIT = the approve / revise / reject routes
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = r.role_id AND x.screen_id = 'OPNTINCIDENT' AND x.access_name = a.access_name);


-- 2026-12-23: approvers who may be added to a TIR approval line need OPRNONTEKACCESS (agunggunawan, pb).
INSERT INTO sys_user_role (username, role_id, status, created_by)
SELECT v.username, 'OPRNONTEKACCESS', 'A', 'bedriamaail'
FROM (VALUES ('agunggunawan'), ('pb')) AS v(username)
WHERE NOT EXISTS (SELECT 1 FROM sys_user_role r WHERE r.username = v.username AND r.role_id = 'OPRNONTEKACCESS');
