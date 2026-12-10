-- Role ACCESSFITOUT (Access Fit Out) for Fit Out Log / Mall Map / Daily Report, and removes ACCESSTR from those three. Idempotent.
-- Run before tenant_support_fitoutlog_menu.sql and tenant_support_mallmap_dailyreport_menu.sql (which grant ACCESSFITOUT).

INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'Access Fit Out', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role r WHERE r.role_id = 'ACCESSFITOUT');

DELETE FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id IN ('TSFITOUTLOG', 'TSMALLMAP', 'TSDAILYREPORT');
DELETE FROM sys_role_menu WHERE role_id = 'ACCESSTR' AND menu_id IN ('TSFITOUTLOG', 'TSMALLMAP', 'TSDAILYREPORT');

-- ACCESSFITOUTADMIN: same menus and rights as ACCESSFITOUT, but sees all four malls (AW, EP, PSA, GPS) whatever its company access.
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'Access Fit Out Admin', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role r WHERE r.role_id = 'ACCESSFITOUTADMIN');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', m.menu_id, 'TSTRLOG', 'A', 'system', now()
FROM sys_menu m
WHERE m.menu_id IN ('TSFITOUTLOG', 'TSMALLMAP', 'TSDAILYREPORT') AND m.application_id = 'TENANTSUPPORTAPP'
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = 'ACCESSFITOUTADMIN' AND x.menu_id = m.menu_id);

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', s.screen_id, 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM sys_screen s CROSS JOIN (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE s.screen_id IN ('TSFITOUTLOG', 'TSMALLMAP', 'TSDAILYREPORT') AND s.application_id = 'TENANTSUPPORTAPP'
  AND NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = 'ACCESSFITOUTADMIN' AND x.screen_id = s.screen_id AND x.access_name = a.access_name);
