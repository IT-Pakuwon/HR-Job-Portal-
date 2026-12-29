-- Action Plan (ACT) approval lines for SAFETY (pgsql2 / IAM). Idempotent.
INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_start_nominal, aprv_end_nominal, status, created_by, created_at, updated_at)
SELECT v.lvl, 'ACT', v.cpny, 'SAFETY', v.usr, v.nm, 'Normal', 0, 0, 'A', 'system', now(), now()
FROM (VALUES
    ('AW',  1, 'honsunahampun',        'HONSU NAHAMPUN'),
    ('AW',  2, 'molyvia',              'MOLYVIA'),
    ('EP',  1, 'lambangkuncoro',       'LAMBANG KUNCORO'),
    ('EP',  2, 'nanalerisca',          'NANA LERISCA'),
    ('GPS', 1, 'ahmadwahyudin',        'AHMAD WAHYUDIN'),
    ('GPS', 2, 'agusluminto',          'AGUS LUMINTO'),
    ('PSA', 1, 'teguhsetiyono',        'TEGUH SETIYONO'),
    ('PSA', 2, 'robinlidan,tyaswidya', 'ROBIN LIDAN,TYAS WIDYA NINGRUM')
) v(cpny, lvl, usr, nm)
WHERE NOT EXISTS (SELECT 1 FROM ms_approval x WHERE x.aprv_doctype = 'ACT' AND x.aprv_cpnyid = v.cpny AND x.aprv_departementid = 'SAFETY' AND x.aprv_leveling = v.lvl AND x.status = 'A');
