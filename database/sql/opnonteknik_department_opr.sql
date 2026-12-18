-- Operation departments (IAM DB, pgsql2): ms_department_opr is the list, ms_department.department_opr_id links each IAM department to one of them.
-- The Action Plan is planned per ms_department_opr row; a user belongs to the operation department that his IAM department (users.department_id) is linked to. Idempotent.
--   PARKIR       <- CARPARK
--   SECURITY     <- SECURITY
--   SAFETY       <- SAFETY
--   HOUSEKEEPING <- HOUSEKEEPING, TS-HOUSEKEEPING

INSERT INTO ms_department_opr (department_opr_id, cpny_id, department_name, status, created_by, created_at)
SELECT v.id, NULL, v.name, 'A', 'system', now()
FROM (VALUES ('PARKIR', 'PARKIR'), ('SECURITY', 'SECURITY'), ('SAFETY', 'SAFETY'), ('HOUSEKEEPING', 'HOUSEKEEPING')) AS v(id, name)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_opr o WHERE o.department_opr_id = v.id);

UPDATE ms_department SET department_opr_id = 'PARKIR' WHERE department_id = 'CARPARK' AND department_opr_id IS DISTINCT FROM 'PARKIR';
UPDATE ms_department SET department_opr_id = 'SECURITY' WHERE department_id = 'SECURITY' AND department_opr_id IS DISTINCT FROM 'SECURITY';
UPDATE ms_department SET department_opr_id = 'SAFETY' WHERE department_id = 'SAFETY' AND department_opr_id IS DISTINCT FROM 'SAFETY';
UPDATE ms_department SET department_opr_id = 'HOUSEKEEPING' WHERE department_id IN ('HOUSEKEEPING', 'TS-HOUSEKEEPING') AND department_opr_id IS DISTINCT FROM 'HOUSEKEEPING';
