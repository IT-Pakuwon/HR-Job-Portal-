-- Operation Non Teknik > Master Setup > Daily Rule (db_opsys_test / pgsql7). Idempotent: safe to run again.
-- One row per daily department: which date the report is for, and how long a Draft can still be edited.
CREATE SEQUENCE IF NOT EXISTS ms_department_daily_rule_id_seq;
CREATE TABLE IF NOT EXISTS ms_department_daily_rule (
    id bigint DEFAULT nextval('ms_department_daily_rule_id_seq'::regclass) NOT NULL,
    department_id varchar(50) NOT NULL,        -- CARPARK | HOUSEKEEPING | SECURITY
    days_back integer DEFAULT 1 NOT NULL,      -- report date = today - days_back (0 = the day itself, 1 = H-1)
    edit_days integer,                         -- a Draft is editable until report date + edit_days; after that submit only. NULL = no limit
    sort_no integer DEFAULT 0 NOT NULL,
    status varchar(1) DEFAULT 'A' NOT NULL,
    created_by varchar(50),
    created_at timestamp without time zone,
    updated_by varchar(50),
    updated_at timestamp without time zone,
    CONSTRAINT ms_department_daily_rule_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_department_daily_rule ON ms_department_daily_rule USING btree (department_id);

INSERT INTO ms_department_daily_rule (department_id, days_back, edit_days, sort_no, status, created_by, created_at) VALUES
    ('CARPARK', 1, NULL, 1, 'A', 'system', now()),
    ('HOUSEKEEPING', 0, 1, 2, 'A', 'system', now()),
    ('SECURITY', 1, NULL, 3, 'A', 'system', now())
ON CONFLICT (department_id) DO NOTHING;
