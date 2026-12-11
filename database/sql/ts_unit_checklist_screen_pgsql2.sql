-- Tenancy Support > Master Data > Unit Checklist tab. Run on the IAM database (pgsql2 / db_iamsystem). Safe to re-run.
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSUNITCHECKLIST', 'Tenancy Support - Master Data: Unit Checklist', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = 'TSUNITCHECKLIST');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT g.rid, 'TSUNITCHECKLIST', 'TENANTSUPPORTAPP', 'VIEW', true, 'A', 'system', now()
FROM (VALUES ('ACCESSFITOUTADMIN'), ('ACCESSFITOUT')) AS g(rid)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right a WHERE a.role_id = g.rid AND a.screen_id = 'TSUNITCHECKLIST' AND a.access_name = 'VIEW');
