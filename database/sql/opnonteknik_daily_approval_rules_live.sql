-- Daily Parking (doctype DPKR) approval line, IAM db (pgsql2): db_iamsystem (live). Copied from db_iamsystem_test2.
-- Department CARPARK, Normal type, 2 levels per company. Idempotent: a row that already exists is skipped.
-- Also run opnonteknik_daily_autonbr.sql (DPKR doctype name) on the same database.
-- id is an identity column (GENERATED ALWAYS), so it is left out and the database assigns it.
INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_condition, aprv_start_nominal, aprv_end_nominal, status, created_by, created_at)
SELECT v.lvl, 'DPKR', v.cpny, 'CARPARK', v.usr, v.nm, 'Normal', NULL, 0, 0, 'A', 'system', now()
FROM (VALUES
  ('AW',  1, 'lutfisandjaja',  'LUTFI SANDJAYA'),
  ('AW',  2, 'molyvia',        'MOLYVIA'),
  ('EP',  1, 'winanto',        'WINANTO'),
  ('EP',  2, 'nanalerisca',    'NANA LERISCA'),
  ('GPS', 1, 'fifinhermanto',  'FIFIN HERMANTO'),
  ('GPS', 2, 'agusluminto',    'AGUS LUMINTO'),
  ('PSA', 1, 'relaseptiani',   'RELA SEPTIANI'),
  ('PSA', 2, 'triyono',        'TRIYONO')
) AS v(cpny, lvl, usr, nm)
WHERE NOT EXISTS (SELECT 1 FROM ms_approval a WHERE a.aprv_doctype = 'DPKR' AND a.aprv_cpnyid = v.cpny AND a.aprv_departementid = 'CARPARK' AND a.aprv_leveling = v.lvl);
