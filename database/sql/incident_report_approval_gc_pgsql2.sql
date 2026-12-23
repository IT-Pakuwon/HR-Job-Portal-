-- Incident Report (TIR) approval chain for Gandaria City (company AW), every Type Incident.
-- Level 1 = M. Khabihi, level 2 = Molyvia. Run on pgsql2 (test first, live before deploy). Idempotent.
INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_start_nominal, aprv_end_nominal, status, created_by, created_at, updated_at)
SELECT a.lvl, 'TIR', 'AW', d.dept, a.usr, a.nm, 'Normal', 0, 0, 'A', 'system', now(), now()
FROM (VALUES (1, 'muhamadkhabihi', 'M. KHABIHI'), (2, 'molyvia', 'MOLYVIA')) AS a(lvl, usr, nm)
CROSS JOIN (VALUES ('SECURITY'), ('SAFETY'), ('PARKIR'), ('HOUSEKEEPING')) AS d(dept)
WHERE NOT EXISTS (
    SELECT 1 FROM ms_approval x
    WHERE x.aprv_doctype = 'TIR' AND x.aprv_cpnyid = 'AW' AND x.aprv_departementid = d.dept
      AND x.aprv_username = a.usr AND x.status = 'A'
);
