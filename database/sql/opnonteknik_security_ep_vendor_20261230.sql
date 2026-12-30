-- Daily Security > Master Setup > Vendor, company EP = Kota Kasablanka (db_opsys / pgsql7). Idempotent.
-- EQ_IN = Perlengkapan Ring Dalam, EQ_OUT = Perlengkapan Ring Luar
INSERT INTO ms_department_vendor (cpny_id, department_id, section, vendor_name, sort_no, status, created_by, created_at)
SELECT 'EP', 'SECURITY', v.section, v.vendor_name, v.sort_no, 'A', 'system', now()
FROM (VALUES
    ('EQ_IN',  'PT. Certisindo Jasa Prima',     1),
    ('EQ_OUT', 'PT. Jaya Sakti Mandiri Unggul', 2)
) v(section, vendor_name, sort_no)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_vendor x WHERE x.cpny_id = 'EP' AND x.department_id = 'SECURITY' AND x.section = v.section AND x.vendor_name = v.vendor_name);
