-- Give ACTIONPLANACCESS to GRACE KUSUMAWARDHANI L I and ADRIANUS RYAN ADITYA. IAM DB. Idempotent.
INSERT INTO sys_user_role (username, role_id, status, created_by, created_at)
SELECT u.username, 'ACTIONPLANACCESS', 'A', 'system', now()
FROM ms_user u WHERE u.username IN ('graceiskandar', 'adrianusaditya') AND u.status = 'A'
AND NOT EXISTS (SELECT 1 FROM sys_user_role r WHERE r.username = u.username AND r.role_id = 'ACTIONPLANACCESS' AND r.status = 'A' AND r.deleted_at IS NULL);
