-- Tenancy Support > FO Permits Request: SIMBFO Request + SIKBFO Request become ONE "SIMKBFO Request"
-- (PGSQL2 / IAM db). Run after tenant_support_fo_permit_menu.sql. Idempotent. Run on the test IAM db first.
--   TSFOPERMIT
--     ├─ TSSIKFOREQUEST   "SIKFO Request"    tenantsupport.sikfo
--     └─ TSSIMKBFOREQUEST "SIMKBFO Request"  tenantsupport.simkbfo   (Surat Izin Masuk Keluar Barang Fit Out)
-- The WPS side (trsimkbfo and the document move) is database/sql/simkbfo_merge.sql in the WPS project.
BEGIN;

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSSIMKBFOREQUEST', 'Tenancy Support - SIMKBFO Request', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSSIMKBFOREQUEST' AND s.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSSIMKBFOREQUEST', 'TSFOPERMIT', 'SIMKBFO Request', 'tenantsupport.simkbfo', m.menu_icon, 2, 'TSSIMKBFOREQUEST', 'TENANTSUPPORTAPP', 'A', 'system', now()
FROM sys_menu m
WHERE m.menu_id = 'TSSIMBFOREQUEST' AND m.application_id = 'TENANTSUPPORTAPP'
  AND NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSSIMKBFOREQUEST' AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT r.role_id, 'TSSIMKBFOREQUEST', 'TSFOPERMIT', 'A', 'system', now()
FROM (VALUES ('ACCESSTS'),('ACCESSFITOUT'),('ACCESSFITOUTADMIN')) AS r(role_id)
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = 'TSSIMKBFOREQUEST' AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = r.role_id AND x.menu_id = 'TSSIMKBFOREQUEST');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT r.role_id, 'TSSIMKBFOREQUEST', 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('ACCESSTS'),('ACCESSFITOUT'),('ACCESSFITOUTADMIN')) AS r(role_id)
JOIN (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name) ON true
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = r.role_id AND x.screen_id = 'TSSIMKBFOREQUEST' AND x.access_name = a.access_name);

-- The two old menus go away (their routes no longer exist).
DELETE FROM sys_role_menu WHERE menu_id IN ('TSSIMBFOREQUEST', 'TSSIKBFOREQUEST');
DELETE FROM sys_access_right WHERE screen_id IN ('TSSIMBFOREQUEST', 'TSSIKBFOREQUEST') AND application_id = 'TENANTSUPPORTAPP';
DELETE FROM sys_menu WHERE menu_id IN ('TSSIMBFOREQUEST', 'TSSIKBFOREQUEST') AND application_id = 'TENANTSUPPORTAPP';
DELETE FROM sys_screen WHERE screen_id IN ('TSSIMBFOREQUEST', 'TSSIKBFOREQUEST') AND application_id = 'TENANTSUPPORTAPP';

SELECT menu_id, parent_menu_id, menu_name, menu_route, menu_sort_order, status FROM sys_menu
WHERE parent_menu_id = 'TSFOPERMIT' ORDER BY menu_sort_order;

COMMIT;  -- change to ROLLBACK to dry-run
