-- Operation Non Teknik > Daily Security (db_opsys_test / pgsql7). Idempotent: safe to run again.
-- 1) Master Setup pieces shared with Daily Housekeeping (position group, Item master) - created here too in case that script was not run.
-- 2) Report tables tr_sc_daily*.
-- 3) Starter master data for SECURITY in every company that already has Car Park masters (edit it in Master Setup).

-- ---- Master Setup (shared) ----------------------------------------------------------------------
ALTER TABLE ms_department_position ADD COLUMN IF NOT EXISTS group_name varchar(100);
DROP INDEX IF EXISTS ux_ms_department_position;
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_position ON ms_department_position USING btree (cpny_id, department_id, emp_type, COALESCE(group_name, ''::varchar), position_name);

CREATE SEQUENCE IF NOT EXISTS ms_department_item_id_seq;
CREATE TABLE IF NOT EXISTS ms_department_item (
    id bigint DEFAULT nextval('ms_department_item_id_seq'::regclass) NOT NULL,
    cpny_id varchar(20) NOT NULL,
    department_id varchar(50) NOT NULL,
    section varchar(12) NOT NULL,              -- Housekeeping: CONSUMABLE | GARBAGE | PEST. Security: ACCESS | EQ_IN | EQ_OUT | EQUIPMENT
    item_name varchar(150) NOT NULL,
    category varchar(100),
    unit varchar(20),
    sort_no integer DEFAULT 0 NOT NULL,
    status varchar(1) DEFAULT 'A' NOT NULL,
    created_by varchar(50),
    created_at timestamp without time zone,
    updated_by varchar(50),
    updated_at timestamp without time zone,
    CONSTRAINT ms_department_item_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_item ON ms_department_item USING btree (cpny_id, department_id, section, item_name);

-- ---- Report tables ------------------------------------------------------------------------------
CREATE SEQUENCE IF NOT EXISTS tr_sc_daily_id_seq;
CREATE TABLE IF NOT EXISTS tr_sc_daily (
    id bigint DEFAULT nextval('tr_sc_daily_id_seq'::regclass) NOT NULL,
    doc_no varchar(20),                        -- DSC + YY + MM + 5 digit running number, e.g. DSC261200001
    cpny_id varchar(20) NOT NULL,
    department_id varchar(50) NOT NULL,
    report_date date NOT NULL,
    status varchar(1) DEFAULT 'D' NOT NULL,    -- D Draft, P On Progress, C Completed, R Rejected, X Cancelled
    created_by varchar(50),
    created_at timestamp without time zone,
    created_department varchar(100),
    updated_by varchar(50),
    updated_at timestamp without time zone,
    completed_by varchar(50),
    completed_at timestamp without time zone,
    CONSTRAINT tr_sc_daily_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_sc_daily_docno ON tr_sc_daily USING btree (doc_no);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_sc_daily_live ON tr_sc_daily USING btree (cpny_id, department_id, report_date) WHERE (status NOT IN ('X', 'R'));

CREATE SEQUENCE IF NOT EXISTS tr_sc_daily_manpower_id_seq;
CREATE TABLE IF NOT EXISTS tr_sc_daily_manpower (
    id bigint DEFAULT nextval('tr_sc_daily_manpower_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    position_id bigint NOT NULL,
    shift_id bigint NOT NULL,
    qty integer DEFAULT 0 NOT NULL,
    CONSTRAINT tr_sc_daily_manpower_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_sc_daily_manpower ON tr_sc_daily_manpower USING btree (report_id, position_id, shift_id);

CREATE SEQUENCE IF NOT EXISTS tr_sc_daily_manpower_note_id_seq;
CREATE TABLE IF NOT EXISTS tr_sc_daily_manpower_note (
    id bigint DEFAULT nextval('tr_sc_daily_manpower_note_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    position_id bigint NOT NULL,
    remark varchar(500),
    CONSTRAINT tr_sc_daily_manpower_note_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_sc_daily_manpower_note ON tr_sc_daily_manpower_note USING btree (report_id, position_id);

-- one row per Item of the Item master: how many are Ok / Tidak Ok (Building Access, Perlengkapan Ring Dalam / Luar, Equipment)
CREATE SEQUENCE IF NOT EXISTS tr_sc_daily_item_id_seq;
CREATE TABLE IF NOT EXISTS tr_sc_daily_item (
    id bigint DEFAULT nextval('tr_sc_daily_item_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    item_id bigint NOT NULL,
    ok_qty numeric(18,2),
    notok_qty numeric(18,2),
    remark varchar(500),
    CONSTRAINT tr_sc_daily_item_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_sc_daily_item ON tr_sc_daily_item USING btree (report_id, item_id);

-- free rows: GLITCH, INCIDENT (label = Category), BRIEFING (label = Shift 1-3); photos = [{"path":..,"name":..}]
CREATE SEQUENCE IF NOT EXISTS tr_sc_daily_line_id_seq;
CREATE TABLE IF NOT EXISTS tr_sc_daily_line (
    id bigint DEFAULT nextval('tr_sc_daily_line_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    section varchar(10) NOT NULL,
    line_no integer DEFAULT 1 NOT NULL,
    label varchar(100),
    description text,
    remark text,
    photos jsonb DEFAULT '[]'::jsonb NOT NULL,
    CONSTRAINT tr_sc_daily_line_pkey PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_sc_daily_line ON tr_sc_daily_line USING btree (report_id, section, line_no);

-- ---- Starter master data (every company that has Car Park masters) ------------------------------
INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, is_off, sort_no, status, created_by, created_at)
SELECT c.cpny_id, 'SECURITY', s.emp_type, s.shift_name, false, s.sort_no, 'A', 'system', now()
FROM (SELECT DISTINCT cpny_id FROM ms_department_position WHERE department_id = 'CARPARK') c
CROSS JOIN (VALUES
    ('Inhouse',   'Shift 1',       1), ('Inhouse',   'Shift 2', 2), ('Inhouse',   'Shift 3', 3), ('Inhouse',   'Middle',    4), ('Inhouse',   'Office Hours', 5),
    ('Outsource', 'Shift 1',       1), ('Outsource', 'Shift 2', 2), ('Outsource', 'Shift 3', 3), ('Outsource', 'Middle/NS', 4), ('Outsource', 'Office Hours', 5)
) s(emp_type, shift_name, sort_no)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_shift x WHERE x.cpny_id = c.cpny_id AND x.department_id = 'SECURITY' AND x.emp_type = s.emp_type AND x.shift_name = s.shift_name);

INSERT INTO ms_department_position (cpny_id, department_id, emp_type, group_name, position_name, sort_no, status, created_by, created_at)
SELECT c.cpny_id, 'SECURITY', p.emp_type, p.group_name, p.position_name, p.sort_no, 'A', 'system', now()
FROM (SELECT DISTINCT cpny_id FROM ms_department_position WHERE department_id = 'CARPARK') c
CROSS JOIN (VALUES
    ('Inhouse',   'Security',             'Asst. Chief',       1),
    ('Inhouse',   'Security',             'Admin',             2),
    ('Inhouse',   'Security',             'Supervisor',        3),
    ('Inhouse',   'Security',             'Staff Posko',       4),
    ('Inhouse',   'Security',             'Staff CCTV',        5),
    ('Outsource', 'Security Ring Dalam',  'Chief / Waka',      6),
    ('Outsource', 'Security Ring Dalam',  'Panwas',            7),
    ('Outsource', 'Security Ring Dalam',  'Admin',             8),
    ('Outsource', 'Security Ring Dalam',  'Posko',             9),
    ('Outsource', 'Security Ring Dalam',  'Danru Shopping',   10),
    ('Outsource', 'Security Ring Dalam',  'Undercover',       11),
    ('Outsource', 'Security Ring Dalam',  'Anggota Shopping', 12),
    ('Outsource', 'Security Ring Luar',   'Chief / Waka',     13),
    ('Outsource', 'Security Ring Luar',   'Asst. Chief',      14),
    ('Outsource', 'Security Ring Luar',   'Panwas',           15),
    ('Outsource', 'Security Ring Luar',   'Admin',            16),
    ('Outsource', 'Security Ring Luar',   'Danru Traffic',    17),
    ('Outsource', 'Security Ring Luar',   'Anggota Traffic',  18)
) p(emp_type, group_name, position_name, sort_no)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_position x WHERE x.cpny_id = c.cpny_id AND x.department_id = 'SECURITY' AND x.emp_type = p.emp_type
                    AND COALESCE(x.group_name, '') = p.group_name AND x.position_name = p.position_name);

-- Building Access differs per mall ("Disesuaikan per mall" on the sheet): only the rows every mall shares are seeded.
--   Access RAMP Parkir: all except PSA. Pintu Gerbang: PSA and GC only. Add the entrances of each mall (LG Entrance, North Entrance, ...) in Master Setup > Item.
-- Perlengkapan Ring Dalam / Ring Luar / Equipment are the same list for every mall.
INSERT INTO ms_department_item (cpny_id, department_id, section, item_name, sort_no, status, created_by, created_at)
SELECT c.cpny_id, 'SECURITY', i.section, i.item_name, i.sort_no, 'A', 'system', now()
FROM (SELECT DISTINCT cpny_id FROM ms_department_position WHERE department_id = 'CARPARK') c
CROSS JOIN (VALUES
    ('ACCESS', 'Access RAMP Parkir',  1, 'NOT_PSA'),
    ('ACCESS', 'Connecting Parking',  2, 'ALL'),
    ('ACCESS', 'Pintu Gerbang',       3, 'PSA_GC'),
    ('EQ_IN',  'Guard-Tour', 1, 'ALL'), ('EQ_IN', 'Kancing / Barcode Guard Tour', 2, 'ALL'), ('EQ_IN', 'Handy Talkie', 3, 'ALL'), ('EQ_IN', 'Earphone HT', 4, 'ALL'),
    ('EQ_IN',  'Battery Cadangan HT', 5, 'ALL'), ('EQ_IN', 'Metal Detector', 6, 'ALL'), ('EQ_IN', 'PHH', 7, 'ALL'), ('EQ_IN', 'Komputer', 8, 'ALL'), ('EQ_IN', 'Printer', 9, 'ALL'),
    ('EQ_IN',  'Loker', 10, 'ALL'), ('EQ_IN', 'Lamp Stick', 11, 'ALL'), ('EQ_IN', 'Mirror Car Check', 12, 'ALL'), ('EQ_IN', 'Motor Patroli', 13, 'ALL'), ('EQ_IN', 'Rain Coat', 14, 'ALL'),
    ('EQ_IN',  'Sepatu Boot', 15, 'ALL'), ('EQ_IN', 'Papan Stop', 16, 'ALL'), ('EQ_IN', 'Senter Rechargable', 17, 'ALL'),
    ('EQ_OUT', 'Guard-Tour', 1, 'ALL'), ('EQ_OUT', 'Kancing /Barcode Guard Tour', 2, 'ALL'), ('EQ_OUT', 'Handy Talkie', 3, 'ALL'), ('EQ_OUT', 'Earphone HT', 4, 'ALL'),
    ('EQ_OUT', 'Battery Cadangan HT', 5, 'ALL'), ('EQ_OUT', 'Metal Detector', 6, 'ALL'), ('EQ_OUT', 'PHH', 7, 'ALL'), ('EQ_OUT', 'Komputer', 8, 'ALL'), ('EQ_OUT', 'Printer', 9, 'ALL'),
    ('EQ_OUT', 'Loker', 10, 'ALL'), ('EQ_OUT', 'Lamp Stick', 11, 'ALL'), ('EQ_OUT', 'Mirror Car Check', 12, 'ALL'), ('EQ_OUT', 'Motor Patroli', 13, 'ALL'), ('EQ_OUT', 'Rain Coat', 14, 'ALL'),
    ('EQ_OUT', 'Sepatu Boot', 15, 'ALL'), ('EQ_OUT', 'Papan Stop', 16, 'ALL'), ('EQ_OUT', 'Senter Rechargable', 17, 'ALL'),
    ('EQUIPMENT', 'CCTV Camera', 1, 'ALL'), ('EQUIPMENT', 'Walkthrough', 2, 'ALL'), ('EQUIPMENT', 'Countainer Box', 3, 'ALL'), ('EQUIPMENT', 'Motor Patroli', 4, 'ALL'),
    ('EQUIPMENT', 'Handy Talkie', 5, 'ALL'), ('EQUIPMENT', 'Meja Pengecekan', 6, 'ALL'), ('EQUIPMENT', 'Lampu Lalin', 7, 'ALL'), ('EQUIPMENT', 'Senter', 8, 'ALL'),
    ('EQUIPMENT', 'Jas Hujan', 9, 'ALL'), ('EQUIPMENT', 'Sepatu Booth', 10, 'ALL'), ('EQUIPMENT', 'Gateway', 11, 'ALL'), ('EQUIPMENT', 'Beacon', 12, 'ALL'),
    ('EQUIPMENT', 'Camera People Counting', 13, 'ALL'), ('EQUIPMENT', 'Access Card', 14, 'ALL'), ('EQUIPMENT', 'Monitor CCTV', 15, 'ALL'), ('EQUIPMENT', 'Loker', 16, 'ALL'), ('EQUIPMENT', 'NFR', 17, 'ALL')
) i(section, item_name, sort_no, scope)
WHERE (i.scope = 'ALL' OR (i.scope = 'NOT_PSA' AND c.cpny_id <> 'PSA') OR (i.scope = 'PSA_GC' AND c.cpny_id IN ('PSA', 'GC')))
  AND NOT EXISTS (SELECT 1 FROM ms_department_item x WHERE x.cpny_id = c.cpny_id AND x.department_id = 'SECURITY' AND x.section = i.section AND x.item_name = i.item_name);

-- ---- Incident Category master (Daily Security > B. Incident) ------------------------------------
-- Master Setup > Category. A new report starts with one Incident row per active category; the row's Category is a dropdown of this list.
CREATE SEQUENCE IF NOT EXISTS ms_department_category_id_seq;
CREATE TABLE IF NOT EXISTS ms_department_category (
    id bigint DEFAULT nextval('ms_department_category_id_seq'::regclass) NOT NULL,
    cpny_id varchar(20) NOT NULL,
    department_id varchar(50) NOT NULL,
    category_name varchar(100) NOT NULL,
    sort_no integer DEFAULT 0 NOT NULL,
    status varchar(1) DEFAULT 'A' NOT NULL,
    created_by varchar(50),
    created_at timestamp without time zone,
    updated_by varchar(50),
    updated_at timestamp without time zone,
    CONSTRAINT ms_department_category_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_category ON ms_department_category USING btree (cpny_id, department_id, category_name);

INSERT INTO ms_department_category (cpny_id, department_id, category_name, sort_no, status, created_by, created_at)
SELECT c.cpny_id, 'SECURITY', k.category_name, k.sort_no, 'A', 'system', now()
FROM (SELECT DISTINCT cpny_id FROM ms_department_position WHERE department_id = 'CARPARK') c
CROSS JOIN (VALUES ('Kriminalitas', 1), ('Kecelakaan', 2)) k(category_name, sort_no)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_category x WHERE x.cpny_id = c.cpny_id AND x.department_id = 'SECURITY' AND x.category_name = k.category_name);
