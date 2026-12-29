-- Incident Report (TIR) approval lines for EP, GPS and PSA, every Type Incident (pgsql2 / IAM). Idempotent.
-- Same approvers as the Action Plan (ACT) line of that company + department. AW has its own file (incident_report_approval_gc_pgsql2.sql).
INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_start_nominal, aprv_end_nominal, status, created_by, created_at, updated_at)
SELECT a.aprv_leveling, 'TIR', a.aprv_cpnyid, a.aprv_departementid, a.aprv_username, a.aprv_name, a.aprv_type, a.aprv_start_nominal, a.aprv_end_nominal, 'A', 'system', now(), now()
FROM ms_approval a
WHERE a.aprv_doctype = 'ACT' AND a.status = 'A' AND a.deleted_at IS NULL
  AND a.aprv_cpnyid IN ('EP', 'GPS', 'PSA') AND a.aprv_departementid IN ('SECURITY', 'SAFETY', 'PARKIR', 'HOUSEKEEPING')
  AND NOT EXISTS (SELECT 1 FROM ms_approval x WHERE x.aprv_doctype = 'TIR' AND x.aprv_cpnyid = a.aprv_cpnyid AND x.aprv_departementid = a.aprv_departementid AND x.aprv_leveling = a.aprv_leveling AND x.status = 'A');
