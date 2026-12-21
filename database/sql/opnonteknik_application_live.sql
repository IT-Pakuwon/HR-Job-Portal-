-- Operation Non Teknik application row for live IAM (db_iamsystem), added INACTIVE (status X).
-- The menus / screens / USERACCESS rights of OPNONTEKAPP already exist on live and are inactive too; set both to 'A' when going live.
-- Idempotent.
INSERT INTO sys_application (application_id, application_name, status, created_by, created_at)
SELECT 'OPNONTEKAPP', 'Operation Non Teknik APP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_application WHERE application_id = 'OPNONTEKAPP');
