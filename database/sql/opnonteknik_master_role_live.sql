-- Live IAM (db_iamsystem): give bedriamaail the Master Setup role (OPRNONTEKACCESS). Idempotent.
INSERT INTO sys_user_role (username, role_id, status, created_by, created_at)
SELECT 'bedriamaail', 'OPRNONTEKACCESS', 'A', 'system', now()
WHERE EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'OPRNONTEKACCESS')
  AND NOT EXISTS (SELECT 1 FROM sys_user_role WHERE username = 'bedriamaail' AND role_id = 'OPRNONTEKACCESS');
