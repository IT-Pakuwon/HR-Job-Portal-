-- Daily Security: Vendor master (Master Setup > Vendor) and the vendor of Perlengkapan Ring Dalam / Ring Luar on each report
-- (db_opsys / pgsql7). Run BEFORE deploying the code. Idempotent.
CREATE SEQUENCE IF NOT EXISTS ms_department_vendor_id_seq;
CREATE TABLE IF NOT EXISTS ms_department_vendor (
    id bigint DEFAULT nextval('ms_department_vendor_id_seq'::regclass) NOT NULL,
    cpny_id varchar(20) NOT NULL,
    department_id varchar(50) NOT NULL,
    vendor_name varchar(150) NOT NULL,
    sort_no integer DEFAULT 0 NOT NULL,
    status varchar(1) DEFAULT 'A' NOT NULL,
    created_by varchar(50),
    created_at timestamp without time zone,
    updated_by varchar(50),
    updated_at timestamp without time zone,
    CONSTRAINT ms_department_vendor_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_vendor ON ms_department_vendor USING btree (cpny_id, department_id, vendor_name);

-- the name is kept on the report, so renaming a vendor does not change old reports
ALTER TABLE tr_sc_daily ADD COLUMN IF NOT EXISTS vendor_in varchar(150);
ALTER TABLE tr_sc_daily ADD COLUMN IF NOT EXISTS vendor_out varchar(150);

-- a vendor belongs to one Ring: EQ_IN = Perlengkapan Ring Dalam, EQ_OUT = Perlengkapan Ring Luar
ALTER TABLE ms_department_vendor ADD COLUMN IF NOT EXISTS section varchar(12);
DROP INDEX IF EXISTS ux_ms_department_vendor;
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_vendor ON ms_department_vendor USING btree (cpny_id, department_id, section, vendor_name);

INSERT INTO ms_department_vendor (cpny_id, department_id, section, vendor_name, sort_no, status, created_by, created_at)
SELECT v.cpny_id, 'SECURITY', v.section, v.vendor_name, v.sort_no, 'A', 'system', now()
FROM (VALUES
    ('AW', 'EQ_IN',  'PT. Royal Kelola Propertindo', 1),
    ('AW',  'EQ_OUT', 'PT. Trisa Surya Mandiri',     2),
    ('GPS', 'EQ_IN',  'PT. Trisa Surya Mandiri',     1),
    ('GPS', 'EQ_OUT', 'PT. Gana Sakti Indonesia',    2),
    ('PSA', 'EQ_IN',  'PT. Agung Rahardja Manunggal Yudha', 1),
    ('PSA', 'EQ_OUT', 'PT. Agung Rahardja Manunggal Yudha', 2)
) v(cpny_id, section, vendor_name, sort_no)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_vendor x WHERE x.cpny_id = v.cpny_id AND x.department_id = 'SECURITY' AND x.section = v.section AND x.vendor_name = v.vendor_name);
