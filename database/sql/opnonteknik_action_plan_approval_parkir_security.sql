-- Action Plan (ACT) approval lines for PARKIR and SECURITY = the same approvers as the daily department (pgsql2 / IAM). Idempotent.
-- Action Plan looks the department up as PARKIR (Daily Parking uses CARPARK).
INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_start_nominal, aprv_end_nominal, status, created_by, created_at, updated_at)
SELECT d.aprv_leveling, 'ACT', d.aprv_cpnyid, m.act_dept, d.aprv_username, d.aprv_name, d.aprv_type, d.aprv_start_nominal, d.aprv_end_nominal, 'A', 'system', now(), now()
FROM ms_approval d
JOIN (VALUES ('DPKR', 'CARPARK', 'PARKIR'), ('DSC', 'SECURITY', 'SECURITY')) m(doctype, daily_dept, act_dept)
  ON d.aprv_doctype = m.doctype AND d.aprv_departementid = m.daily_dept
WHERE d.status = 'A' AND d.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM ms_approval x WHERE x.aprv_doctype = 'ACT' AND x.aprv_cpnyid = d.aprv_cpnyid AND x.aprv_departementid = m.act_dept AND x.aprv_leveling = d.aprv_leveling AND x.status = 'A');
