-- Tenancy Support > Master Data (TSMASTERDATA) for ACCESSFITOUTADMIN and ACCESSFITOUT, who get the "Master Unit" tab (PGSQL2). Idempotent.
-- ACCESSFITOUTADMIN sees all Fit Out malls, ACCESSFITOUT only those of their company access.
-- Run tenant_support_fitout_role.sql first.

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT r.role_id, 'TSMASTERDATA', 'TENANTSUPPORT', 'A', 'system', now()
FROM (VALUES ('ACCESSFITOUTADMIN'),('ACCESSFITOUT')) AS r(role_id)
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSMASTERDATA' AND m.application_id = 'TENANTSUPPORTAPP')
  AND EXISTS (SELECT 1 FROM sys_role x WHERE x.role_id = r.role_id)
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu y WHERE y.role_id = r.role_id AND y.menu_id = 'TSMASTERDATA');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT r.role_id, 'TSMASTERDATA', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('ACCESSFITOUTADMIN'),('ACCESSFITOUT')) AS r(role_id)
CROSS JOIN (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name)
WHERE EXISTS (SELECT 1 FROM sys_role x WHERE x.role_id = r.role_id)
  AND NOT EXISTS (SELECT 1 FROM sys_access_right y WHERE y.role_id = r.role_id AND y.screen_id = 'TSMASTERDATA' AND y.access_name = a.access_name);
