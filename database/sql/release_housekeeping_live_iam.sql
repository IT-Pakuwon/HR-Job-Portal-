-- Daily Housekeeping go-live: IAM DB (db_iamsystem / pgsql2). Idempotent: safe to run again.
-- Run AFTER the code is deployed (the sidebar fails on a menu whose route does not exist).
-- The PSA shifts / positions for db_opsys are in opnonteknik_housekeeping_psa_masters.sql.

-- 1) Approval lines: doctype DHK, department HOUSEKEEPING, 2 levels per company (Normal type).
WITH l(cpny, lvl, usernames) AS (VALUES
    ('AW',  '1.00', 'rasihudin'),            ('AW',  '2.00', 'molyvia'),
    ('EP',  '1.00', 'hendriafriansyah'),     ('EP',  '2.00', 'nanalerisca'),
    ('GPS', '1.00', 'ghafuranabduh'),        ('GPS', '2.00', 'agusluminto'),
    ('PSA', '1.00', 'ahmadhardiansyah'),     ('PSA', '2.00', 'robinlidan,tyaswidya'))
INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_condition, aprv_start_nominal, aprv_end_nominal, status, created_by, created_at)
SELECT l.lvl, 'DHK', l.cpny, 'HOUSEKEEPING', l.usernames,
       (SELECT string_agg(upper(u.name), ',' ORDER BY ord) FROM unnest(string_to_array(l.usernames, ',')) WITH ORDINALITY AS x(un, ord) JOIN ms_user u ON u.username = x.un),
       'Normal', NULL, 0, 0, 'A', 'system', now()
FROM l
WHERE NOT EXISTS (SELECT 1 FROM ms_approval a WHERE a.aprv_doctype = 'DHK' AND a.aprv_cpnyid = l.cpny AND a.aprv_departementid = 'HOUSEKEEPING' AND a.aprv_leveling = l.lvl);

-- 2) Document name for the dashboards.
INSERT INTO ms_autonbr (doctype, doctype_descr, year, month, number, status, created_by, created_at)
SELECT 'DHK', 'Daily Housekeeping', to_char(now(), 'YYYY'), to_char(now(), 'MM'), 0, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM ms_autonbr WHERE doctype = 'DHK');

-- 3) Menu: switch Daily Housekeeping on (it exists, status X).
UPDATE sys_menu SET status = 'A', updated_by = 'system', updated_at = now()
WHERE menu_id = 'OPNTDAILYHK' AND application_id = 'OPNONTEKAPP' AND status = 'X';
