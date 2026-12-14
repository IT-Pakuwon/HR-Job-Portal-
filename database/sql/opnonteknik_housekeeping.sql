-- Operation Non Teknik > Daily Housekeeping (db_opsys_test / pgsql7). Idempotent: safe to run again.
-- 1) Master Setup: positions get a group (Housekeeping / Cleaning Mall / Landscape ...) and a new Item master (Consumable / Garbage / Pest).
-- 2) Report tables tr_hk_daily*.
-- 3) Starter master data for HOUSEKEEPING in every company that already has Car Park masters (edit it in Master Setup).

-- ---- Master Setup -------------------------------------------------------------------------------
ALTER TABLE ms_department_position ADD COLUMN IF NOT EXISTS group_name varchar(100);
DROP INDEX IF EXISTS ux_ms_department_position;
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_position ON ms_department_position USING btree (cpny_id, department_id, emp_type, COALESCE(group_name, ''::varchar), position_name);

CREATE SEQUENCE IF NOT EXISTS ms_department_item_id_seq;
CREATE TABLE IF NOT EXISTS ms_department_item (
    id bigint DEFAULT nextval('ms_department_item_id_seq'::regclass) NOT NULL,
    cpny_id varchar(20) NOT NULL,
    department_id varchar(50) NOT NULL,
    section varchar(12) NOT NULL,              -- CONSUMABLE | GARBAGE | PEST
    item_name varchar(150) NOT NULL,
    category varchar(100),                     -- Consumable: Equipment / Chemical / Machinery ...
    unit varchar(20),                          -- Garbage Handling: kg, rit ...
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
CREATE SEQUENCE IF NOT EXISTS tr_hk_daily_id_seq;
CREATE TABLE IF NOT EXISTS tr_hk_daily (
    id bigint DEFAULT nextval('tr_hk_daily_id_seq'::regclass) NOT NULL,
    doc_no varchar(20),                        -- DHK + YY + MM + 5 digit running number, e.g. DHK261200001
    cpny_id varchar(20) NOT NULL,
    department_id varchar(50) NOT NULL,
    report_date date NOT NULL,
    status varchar(1) DEFAULT 'D' NOT NULL,    -- D Draft, P On Progress, C Completed, R Rejected, X Cancelled
    created_by varchar(50),
    created_at timestamp without time zone,
    updated_by varchar(50),
    updated_at timestamp without time zone,
    completed_by varchar(50),
    completed_at timestamp without time zone,
    CONSTRAINT tr_hk_daily_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_hk_daily_docno ON tr_hk_daily USING btree (doc_no);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_hk_daily_live ON tr_hk_daily USING btree (cpny_id, department_id, report_date) WHERE (status NOT IN ('X', 'R'));

CREATE SEQUENCE IF NOT EXISTS tr_hk_daily_manpower_id_seq;
CREATE TABLE IF NOT EXISTS tr_hk_daily_manpower (
    id bigint DEFAULT nextval('tr_hk_daily_manpower_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    position_id bigint NOT NULL,
    shift_id bigint NOT NULL,
    qty integer DEFAULT 0 NOT NULL,
    CONSTRAINT tr_hk_daily_manpower_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_hk_daily_manpower ON tr_hk_daily_manpower USING btree (report_id, position_id, shift_id);

CREATE SEQUENCE IF NOT EXISTS tr_hk_daily_manpower_note_id_seq;
CREATE TABLE IF NOT EXISTS tr_hk_daily_manpower_note (
    id bigint DEFAULT nextval('tr_hk_daily_manpower_note_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    position_id bigint NOT NULL,
    remark varchar(500),
    CONSTRAINT tr_hk_daily_manpower_note_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_hk_daily_manpower_note ON tr_hk_daily_manpower_note USING btree (report_id, position_id);

-- one row per Item of the Item master: Consumable uses balance / delivery / daily / ending, Garbage + Pest use qty
CREATE SEQUENCE IF NOT EXISTS tr_hk_daily_item_id_seq;
CREATE TABLE IF NOT EXISTS tr_hk_daily_item (
    id bigint DEFAULT nextval('tr_hk_daily_item_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    item_id bigint NOT NULL,
    balance_stock numeric(18,2),
    delivery numeric(18,2),
    daily_use numeric(18,2),
    ending_stock numeric(18,2),                -- balance + delivery - daily (stored so history does not move when the master changes)
    qty numeric(18,2),
    remark varchar(500),
    CONSTRAINT tr_hk_daily_item_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_hk_daily_item ON tr_hk_daily_item USING btree (report_id, item_id);

-- free rows: RKB (Pengalihan Pekerjaan), GLITCH, BRIEFING (Shift 1-3), TRAINING (Shift 1-3); photos = [{"path":..,"name":..}]
CREATE SEQUENCE IF NOT EXISTS tr_hk_daily_line_id_seq;
CREATE TABLE IF NOT EXISTS tr_hk_daily_line (
    id bigint DEFAULT nextval('tr_hk_daily_line_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    section varchar(10) NOT NULL,
    line_no integer DEFAULT 1 NOT NULL,
    label varchar(100),
    description text,
    remark text,
    photos jsonb DEFAULT '[]'::jsonb NOT NULL,
    CONSTRAINT tr_hk_daily_line_pkey PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_hk_daily_line ON tr_hk_daily_line USING btree (report_id, section, line_no);

-- ---- Starter master data (every company that has Car Park masters) -----------------------------
INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, is_off, sort_no, status, created_by, created_at)
SELECT c.cpny_id, 'HOUSEKEEPING', e.emp_type, s.shift_name, false, s.sort_no, 'A', 'system', now()
FROM (SELECT DISTINCT cpny_id FROM ms_department_position WHERE department_id = 'CARPARK') c
CROSS JOIN (VALUES ('Inhouse'), ('Outsource')) e(emp_type)
CROSS JOIN (VALUES ('Shift 1', 1), ('Shift 2', 2), ('Shift 3', 3), ('Middle', 4)) s(shift_name, sort_no)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_shift x WHERE x.cpny_id = c.cpny_id AND x.department_id = 'HOUSEKEEPING' AND x.emp_type = e.emp_type AND x.shift_name = s.shift_name);

INSERT INTO ms_department_position (cpny_id, department_id, emp_type, group_name, position_name, sort_no, status, created_by, created_at)
SELECT c.cpny_id, 'HOUSEKEEPING', p.emp_type, p.group_name, p.position_name, p.sort_no, 'A', 'system', now()
FROM (SELECT DISTINCT cpny_id FROM ms_department_position WHERE department_id = 'CARPARK') c
CROSS JOIN (VALUES
    ('Inhouse',   'Housekeeping',       'Chief',         1),
    ('Inhouse',   'Housekeeping',       'Supervisor',    2),
    ('Inhouse',   'Housekeeping',       'Staff',         3),
    ('Inhouse',   'Housekeeping',       'Administrasi',  4),
    ('Outsource', 'Cleaning Mall',      'Chief',         5),
    ('Outsource', 'Cleaning Mall',      'Supervisor',    6),
    ('Outsource', 'Cleaning Mall',      'Leader',        7),
    ('Outsource', 'Cleaning Mall',      'Admin',         8),
    ('Outsource', 'Cleaning Mall',      'Gondola',       9),
    ('Outsource', 'Cleaning Mall',      'Toilet Staff', 10),
    ('Outsource', 'Cleaning Mall',      'Cleaner Staff',11),
    ('Outsource', 'Landscape',          'Leader',       12),
    ('Outsource', 'Landscape',          'Gardener',     13),
    ('Outsource', 'Pest Control',       'Leader',       14),
    ('Outsource', 'Pest Control',       'Technician',   15),
    ('Outsource', 'Garbage Collection', 'Leader',       16),
    ('Outsource', 'Garbage Collection', 'Operator',     17)
) p(emp_type, group_name, position_name, sort_no)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_position x WHERE x.cpny_id = c.cpny_id AND x.department_id = 'HOUSEKEEPING' AND x.emp_type = p.emp_type
                    AND COALESCE(x.group_name, '') = p.group_name AND x.position_name = p.position_name);

INSERT INTO ms_department_item (cpny_id, department_id, section, item_name, category, unit, sort_no, status, created_by, created_at)
SELECT c.cpny_id, 'HOUSEKEEPING', i.section, i.item_name, i.category, i.unit, i.sort_no, 'A', 'system', now()
FROM (SELECT DISTINCT cpny_id FROM ms_department_position WHERE department_id = 'CARPARK') c
CROSS JOIN (VALUES
    ('CONSUMABLE', 'Tissue Roll',         'Consumable', NULL,  1, true),
    ('CONSUMABLE', 'Tissue Towel',        'Consumable', NULL,  2, false),   -- the sheet says "exclude PSA"
    ('CONSUMABLE', 'Handsoap',            'Consumable', NULL,  3, true),
    ('CONSUMABLE', 'Toilet Seat Cleaner', 'Consumable', NULL,  4, false),   -- the sheet says "exclude PSA"
    ('GARBAGE',    'SAMPAH',              NULL,         'kg',  1, true),
    ('GARBAGE',    'PUING',               NULL,         'rit', 2, true),
    ('PEST',       'Rats',                NULL,         NULL,  1, true),
    ('PEST',       'Mosquitoes',          NULL,         NULL,  2, true),
    ('PEST',       'Flies',               NULL,         NULL,  3, true),
    ('PEST',       'Cockroaches',         NULL,         NULL,  4, true),
    ('PEST',       'Ants',                NULL,         NULL,  5, true),
    ('PEST',       'Cats',                NULL,         NULL,  6, true),
    ('PEST',       'Others',              NULL,         NULL,  7, true)
) i(section, item_name, category, unit, sort_no, all_companies)
WHERE (i.all_companies OR c.cpny_id <> 'PSA')
  AND NOT EXISTS (SELECT 1 FROM ms_department_item x WHERE x.cpny_id = c.cpny_id AND x.department_id = 'HOUSEKEEPING' AND x.section = i.section AND x.item_name = i.item_name);
