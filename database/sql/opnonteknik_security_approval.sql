-- Daily Security (DSC) approval lines, department SECURITY (pgsql2 / IAM). Idempotent.
-- Level 2 = the same approver as Daily Parking / Housekeeping of that company.
INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_start_nominal, aprv_end_nominal, status, created_by, created_at, updated_at)
SELECT v.lvl, 'DSC', v.cpny, 'SECURITY', v.usr, v.nm, 'Normal', 0, 0, 'A', 'system', now(), now()
FROM (VALUES
    ('AW',  1, 'muhamadkhabihi',        'MUHAMAD KHABIHI'),
    ('AW',  2, 'molyvia',               'MOLYVIA'),
    ('EP',  1, 'suyatnonano',           'SUYATNO'),
    ('EP',  2, 'nanalerisca',           'NANA LERISCA'),
    ('GPS', 1, 'hermanto',              'HERMANTO'),
    ('GPS', 2, 'agusluminto',           'AGUS LUMINTO'),
    ('PSA', 1, 'fahrudin',              'FAHRUDIN H'),
    ('PSA', 2, 'robinlidan,tyaswidya',  'ROBIN LIDAN,TYAS WIDYA NINGRUM')
) v(cpny, lvl, usr, nm)
WHERE NOT EXISTS (SELECT 1 FROM ms_approval x WHERE x.aprv_doctype = 'DSC' AND x.aprv_cpnyid = v.cpny AND x.aprv_departementid = 'SECURITY' AND x.aprv_leveling = v.lvl AND x.status = 'A');
