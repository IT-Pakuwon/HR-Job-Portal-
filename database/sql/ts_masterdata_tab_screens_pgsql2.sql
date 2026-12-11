-- Tenancy Support > Master Data: one screen per tab, access from the role (sys_access_right VIEW) instead of role names in code.
-- Run on the IAM database (pgsql2 / db_iamsystem). Unit = ACCESSFITOUTADMIN / ACCESSFITOUT; Master Tenant, User Tenant, User Tenant Fit Out =
-- ACCESSTR / ACCESSFITOUTADMIN (all sites) / ACCESSFITOUT (own sites only, TenantRelationScope); Warning = ACCESSTR + ACCESSFINTS + ACCESSFITOUTADMIN + ACCESSFITOUT.
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT v.sid, v.sname, 'TENANTSUPPORTAPP', 'A', 'system', now()
FROM (VALUES
  ('TSMASTERUNIT',     'Tenancy Support - Master Data: Master Unit'),
  ('TSMASTERTENANT',   'Tenancy Support - Master Data: Master Tenant'),
  ('TSUSERTENANT',     'Tenancy Support - Master Data: User Tenant'),
  ('TSUSERTENANTFO',   'Tenancy Support - Master Data: User Tenant Fit Out'),
  ('TSWARNING',        'Tenancy Support - Master Data: Warning')
) AS v(sid, sname)
WHERE NOT EXISTS (SELECT 1 FROM sys_screen s WHERE s.screen_id = v.sid);

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, status, created_by, created_at)
SELECT g.rid, g.sid, 'TENANTSUPPORTAPP', 'VIEW', true, 'A', 'system', now()
FROM (VALUES
  ('ACCESSFITOUTADMIN', 'TSMASTERUNIT'), ('ACCESSFITOUT', 'TSMASTERUNIT'),
  ('ACCESSTR', 'TSMASTERTENANT'), ('ACCESSFITOUTADMIN', 'TSMASTERTENANT'), ('ACCESSFITOUT', 'TSMASTERTENANT'),
  ('ACCESSTR', 'TSUSERTENANT'), ('ACCESSFITOUTADMIN', 'TSUSERTENANT'), ('ACCESSFITOUT', 'TSUSERTENANT'),
  ('ACCESSTR', 'TSUSERTENANTFO'), ('ACCESSFITOUTADMIN', 'TSUSERTENANTFO'), ('ACCESSFITOUT', 'TSUSERTENANTFO'),
  ('ACCESSTR', 'TSWARNING'), ('ACCESSFINTS', 'TSWARNING'), ('ACCESSFITOUTADMIN', 'TSWARNING'), ('ACCESSFITOUT', 'TSWARNING')
) AS g(rid, sid)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right a WHERE a.role_id = g.rid AND a.screen_id = g.sid AND a.access_name = 'VIEW');
