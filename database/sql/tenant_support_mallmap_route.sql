-- Mall Map: point the menu at its screen and give bedriamaail the ACCESSFITOUT role (db_iamsystem / PGSQL2). Idempotent.
UPDATE sys_menu SET menu_route = 'tenantsupport.mallmap', updated_by = 'system', updated_at = now()
WHERE menu_id = 'TSMALLMAP' AND application_id = 'TENANTSUPPORTAPP' AND menu_route IS DISTINCT FROM 'tenantsupport.mallmap';

INSERT INTO sys_user_role (username, role_id, status, created_by, created_at)
SELECT 'bedriamaail', 'ACCESSFITOUT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_user_role x WHERE x.username = 'bedriamaail' AND x.role_id = 'ACCESSFITOUT');
