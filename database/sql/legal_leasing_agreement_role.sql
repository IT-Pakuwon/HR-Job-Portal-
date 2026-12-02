-- Assign LEGALAGREEMENT ("Access Legal Agreement") to every active user in department "LEGAL LEASING" (PGSQL2). Idempotent.
-- A user counts when ms_user.department_id (primary) OR an active ms_user_dept row is 'LEGAL LEASING'.
INSERT INTO sys_user_role (username, role_id, status, created_by, created_at)
SELECT u.username, 'LEGALAGREEMENT', 'A', 'system', now()
FROM ms_user u
WHERE u.status = 'A'
  AND (u.department_id = 'LEGAL LEASING'
       OR EXISTS (SELECT 1 FROM ms_user_dept d WHERE d.username = u.username AND d.department_id = 'LEGAL LEASING' AND d.status = 'A' AND d.deleted_at IS NULL))
  AND NOT EXISTS (SELECT 1 FROM sys_user_role x WHERE x.username = u.username AND x.role_id = 'LEGALAGREEMENT');
