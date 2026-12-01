-- =====================================================================
-- 9 : LIVE IAM database  (PostgreSQL, database: db_iamsystem)
-- Approval rules for vendor evaluation (doctype VE), copied from
-- db_iamsystem_test2. CHECK THE APPROVERS BEFORE RUNNING.
-- Safe to re-run. Generated 2026-11-30; it has NOT been run.
-- =====================================================================
BEGIN;

-- 19 rules
INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_condition, aprv_start_nominal, aprv_end_nominal, status, created_by, created_at)
SELECT v.aprv_leveling, v.aprv_doctype, v.aprv_cpnyid, v.aprv_departementid, v.aprv_username, v.aprv_name, v.aprv_type, v.aprv_condition, v.aprv_start_nominal, v.aprv_end_nominal, v.status, 'system', now()
FROM (VALUES
    (1.00, 'VE', 'AW', 'BUILDING SERVICE', 'ardisolaiman', 'ARDI PRATAMA SOLAIMAN', 'Normal', NULL, 0.000, 0.000, 'A'),
    (2.00, 'VE', 'AW', 'BUILDING SERVICE', 'agustius', 'AGUSTIUS', 'Normal', NULL, 0.000, 0.000, 'A'),
    (3.00, 'VE', 'AW', 'BUILDING SERVICE', 'molyvia', 'MOLYVIA', 'Normal', NULL, 0.000, 0.000, 'A'),
    (4.00, 'VE', 'AW', 'BUILDING SERVICE', 'agunggunawan', 'AGUNG GUNAWAN', 'Normal', NULL, 0.000, 0.000, 'A'),
    (1.00, 'VE', 'AW', 'ENGINEERING HVAC', 'djoharitatang', 'DJOHARI TATANG', 'Normal', NULL, 0.000, 0.000, 'A'),
    (2.00, 'VE', 'AW', 'ENGINEERING HVAC', 'agustius', 'AGUSTIUS', 'Normal', NULL, 0.000, 0.000, 'A'),
    (3.00, 'VE', 'AW', 'ENGINEERING HVAC', 'molyvia', 'MOLYVIA', 'Normal', NULL, 0.000, 0.000, 'A'),
    (4.00, 'VE', 'AW', 'ENGINEERING HVAC', 'agunggunawan', 'AGUNG GUNAWAN', 'Normal', NULL, 0.000, 0.000, 'A'),
    (1.00, 'VE', 'AW', 'ENGINEERING MEP', 'djoharitatang', 'DJOHARI TATANG', 'Normal', NULL, 0.000, 0.000, 'A'),
    (2.00, 'VE', 'AW', 'ENGINEERING MEP', 'agustius', 'AGUSTIUS', 'Normal', NULL, 0.000, 0.000, 'A'),
    (3.00, 'VE', 'AW', 'ENGINEERING MEP', 'molyvia', 'MOLYVIA', 'Normal', NULL, 0.000, 0.000, 'A'),
    (4.00, 'VE', 'AW', 'ENGINEERING MEP', 'agunggunawan', 'AGUNG GUNAWAN', 'Normal', NULL, 0.000, 0.000, 'A'),
    (1.00, 'VE', 'AW', 'FIT OUT', 'ardisolaiman', 'ARDI PRATAMA SOLAIMAN', 'Normal', NULL, 0.000, 0.000, 'A'),
    (2.00, 'VE', 'AW', 'FIT OUT', 'agustius', 'AGUSTIUS', 'Normal', NULL, 0.000, 0.000, 'A'),
    (3.00, 'VE', 'AW', 'FIT OUT', 'molyvia', 'MOLYVIA', 'Normal', NULL, 0.000, 0.000, 'A'),
    (4.00, 'VE', 'AW', 'FIT OUT', 'agunggunawan', 'AGUNG GUNAWAN', 'Normal', NULL, 0.000, 0.000, 'A'),
    (1.00, 'VE', 'EP', 'ENGINEERING HVAC', 'djoharitatang', 'DJOHARI TATANG', 'Normal', NULL, 0.000, 0.000, 'A'),
    (2.00, 'VE', 'EP', 'ENGINEERING HVAC', 'agustius', 'AGUSTIUS', 'Normal', NULL, 0.000, 0.000, 'A'),
    (3.00, 'VE', 'EP', 'ENGINEERING HVAC', 'nanalerisca', 'NANA LERISCA', 'Normal', NULL, 0.000, 0.000, 'A')
) AS v(aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_condition, aprv_start_nominal, aprv_end_nominal, status)
WHERE NOT EXISTS (SELECT 1 FROM ms_approval x WHERE x.aprv_doctype = v.aprv_doctype AND x.aprv_cpnyid = v.aprv_cpnyid AND x.aprv_departementid = v.aprv_departementid AND x.aprv_leveling = v.aprv_leveling AND x.aprv_username = v.aprv_username);

COMMIT;

-- Left out: 3 rules whose only approver is rikiparahat. They look like
-- trial entries; remove the leading "-- " if they are real.
-- INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_condition, aprv_start_nominal, aprv_end_nominal, status, created_by, created_at)
-- SELECT v.aprv_leveling, v.aprv_doctype, v.aprv_cpnyid, v.aprv_departementid, v.aprv_username, v.aprv_name, v.aprv_type, v.aprv_condition, v.aprv_start_nominal, v.aprv_end_nominal, v.status, 'system', now()
-- FROM (VALUES
--     (1.00, 'VE', 'EP', 'BUILDING SERVICE', 'rikiparahat', 'RIKI PARAHAT', 'Normal', NULL, 0.000, 0.000, 'A'),
--     (1.00, 'VE', 'EP', 'PROMOTION', 'rikiparahat', 'RIKI PARAHAT', 'Normal', NULL, 0.000, 0.000, 'A'),
--     (1.00, 'VE', 'O8', 'BM G8', 'rikiparahat', 'RIKI PARAHAT', 'Normal', NULL, 0.000, 0.000, 'A')
-- ) AS v(aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_condition, aprv_start_nominal, aprv_end_nominal, status)
-- WHERE NOT EXISTS (SELECT 1 FROM ms_approval x WHERE x.aprv_doctype = v.aprv_doctype AND x.aprv_cpnyid = v.aprv_cpnyid AND x.aprv_departementid = v.aprv_departementid AND x.aprv_leveling = v.aprv_leveling AND x.aprv_username = v.aprv_username);
