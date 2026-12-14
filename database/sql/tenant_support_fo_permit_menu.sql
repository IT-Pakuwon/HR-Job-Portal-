-- Tenancy Support > "FO Permits Request" (PGSQL2 / IAM db), beside "TR Permit Request". Idempotent.
--   TENANTSUPPORT
--     └─ TSFOPERMIT "FO Permits Request"      <- group (no route/screen)
--          ├─ TSSIKFOREQUEST  "SIKFO Request"   tenantsupport.sikfo   (Surat Izin Kerja Fit Out)
--          ├─ TSSIMBFOREQUEST "SIMBFO Request"  tenantsupport.simbfo  (Surat Izin Masuk Barang Fit Out)
--          └─ TSSIKBFOREQUEST "SIKBFO Request"  tenantsupport.sikbfo  (Surat Izin Keluar Barang Fit Out)
-- Roles: ACCESSTS, ACCESSFITOUT and ACCESSFITOUTADMIN (same as the controllers check). Data lives in dbtenancy
-- (trsikfo / trsimbfo / trsikbfo, from WPS fitout_setup.sql), so run that script on the same environment first.
BEGIN;

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT v.id, v.name, 'TENANTSUPPORTAPP', 'A', 'system', now()
FROM (VALUES ('TSSIKFOREQUEST','Tenancy Support - SIKFO Request'),('TSSIMBFOREQUEST','Tenancy Support - SIMBFO Request'),('TSSIKBFOREQUEST','Tenancy Support - SIKBFO Request')) AS v(id, name)
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = v.id AND s.application_id = 'TENANTSUPPORTAPP');

-- Group: icon copied from the TR Permit Request group. Sort order 4, so TR Log / Fit Out Log / Checker TS are moved down one (absolute values, safe to re-run).
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSFOPERMIT', 'TENANTSUPPORT', 'FO Permits Request', NULL, m.menu_icon, 4, NULL, 'TENANTSUPPORTAPP', 'A', 'system', now()
FROM sys_menu m
WHERE m.menu_id = 'TSPERMIT' AND m.application_id = 'TENANTSUPPORTAPP'
  AND NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSFOPERMIT' AND x.application_id = 'TENANTSUPPORTAPP');

UPDATE sys_menu SET menu_sort_order = CASE menu_id WHEN 'TSFOPERMIT' THEN 4 WHEN 'TSTRLOG' THEN 5 WHEN 'TSFITOUTLOG' THEN 6 WHEN 'TSCHECKER' THEN 7 END
WHERE application_id = 'TENANTSUPPORTAPP' AND menu_id IN ('TSFOPERMIT','TSTRLOG','TSFITOUTLOG','TSCHECKER')
  AND EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSFOPERMIT');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT v.id, 'TSFOPERMIT', v.name, v.route, m.menu_icon, v.sort, v.id, 'TENANTSUPPORTAPP', 'A', 'system', now()
FROM sys_menu m
JOIN (VALUES ('TSSIKFOREQUEST','SIKFO Request','tenantsupport.sikfo',1),('TSSIMBFOREQUEST','SIMBFO Request','tenantsupport.simbfo',2),('TSSIKBFOREQUEST','SIKBFO Request','tenantsupport.sikbfo',3)) AS v(id, name, route, sort) ON true
WHERE m.menu_id = 'TSSIKMBREQUEST' AND m.application_id = 'TENANTSUPPORTAPP'
  AND NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = v.id AND x.application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT r.role_id, v.id, 'TSFOPERMIT', 'A', 'system', now()
FROM (VALUES ('ACCESSTS'),('ACCESSFITOUT'),('ACCESSFITOUTADMIN')) AS r(role_id)
JOIN (VALUES ('TSSIKFOREQUEST'),('TSSIMBFOREQUEST'),('TSSIKBFOREQUEST')) AS v(id) ON true
WHERE EXISTS (SELECT 1 FROM sys_menu m WHERE m.menu_id = v.id AND m.application_id = 'TENANTSUPPORTAPP')
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = r.role_id AND x.menu_id = v.id);

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT r.role_id, v.id, 'TENANTSUPPORTAPP', a.access_name, true, 'A', 'system', now()
FROM (VALUES ('ACCESSTS'),('ACCESSFITOUT'),('ACCESSFITOUTADMIN')) AS r(role_id)
JOIN (VALUES ('TSSIKFOREQUEST'),('TSSIMBFOREQUEST'),('TSSIKBFOREQUEST')) AS v(id) ON true
JOIN (VALUES ('VIEW'),('CREATE'),('EDIT'),('DELETE')) AS a(access_name) ON true
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right x WHERE x.role_id = r.role_id AND x.screen_id = v.id AND x.access_name = a.access_name);

SELECT menu_id, parent_menu_id, menu_name, menu_route, menu_sort_order, status FROM sys_menu
WHERE menu_id = 'TSFOPERMIT' OR parent_menu_id = 'TSFOPERMIT' ORDER BY parent_menu_id, menu_sort_order;

COMMIT;  -- change to ROLLBACK to dry-run
