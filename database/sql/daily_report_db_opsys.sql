-- Tenancy Support > Daily Report PIC Fit Out (db_opsys / PGSQL7). Safe to re-run.
-- unit_id = dbtenancy msunit.unitid, tenant_id = mstenant.tenantid, site_id = tenancy siteid (no cross-DB FK).
-- One active report per unit per day. item_id = ms_unit_checklist_item.id; item_name is copied so old reports keep their wording.
-- status of an item: N = Belum Mulai, P = On Progress, D = Selesai.

CREATE SEQUENCE IF NOT EXISTS tr_daily_report_id_seq;
CREATE TABLE IF NOT EXISTS tr_daily_report (
    id bigint DEFAULT nextval('tr_daily_report_id_seq'::regclass) NOT NULL,
    site_id character varying(20),
    unit_id character varying(50) NOT NULL,
    unit_code character varying(50),
    tenant_id character varying(20),
    unittype_categoryid character varying(100),
    report_date date NOT NULL,
    progress smallint DEFAULT 0 NOT NULL,
    notes text,
    status character varying(1) DEFAULT 'A'::character varying NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    updated_by character varying(50),
    updated_at timestamp without time zone,
    CONSTRAINT tr_daily_report_pkey PRIMARY KEY (id),
    CONSTRAINT ck_tr_daily_report_progress CHECK (progress BETWEEN 0 AND 100)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_daily_report_unit_date ON public.tr_daily_report USING btree (unit_id, report_date) WHERE status = 'A';
CREATE INDEX IF NOT EXISTS ix_tr_daily_report_date ON public.tr_daily_report USING btree (report_date);

CREATE SEQUENCE IF NOT EXISTS tr_daily_report_item_id_seq;
CREATE TABLE IF NOT EXISTS tr_daily_report_item (
    id bigint DEFAULT nextval('tr_daily_report_item_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    item_id bigint NOT NULL,
    item_name character varying(100) NOT NULL,
    sort_no integer DEFAULT 0 NOT NULL,
    item_status character varying(1) DEFAULT 'N'::character varying NOT NULL,
    notes text,
    CONSTRAINT tr_daily_report_item_pkey PRIMARY KEY (id),
    CONSTRAINT fk_tr_daily_report_item_report FOREIGN KEY (report_id) REFERENCES tr_daily_report (id) ON DELETE CASCADE,
    CONSTRAINT ck_tr_daily_report_item_status CHECK (item_status IN ('N', 'P', 'D'))
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_daily_report_item ON public.tr_daily_report_item USING btree (report_id, item_id);

CREATE SEQUENCE IF NOT EXISTS tr_daily_report_photo_id_seq;
CREATE TABLE IF NOT EXISTS tr_daily_report_photo (
    id bigint DEFAULT nextval('tr_daily_report_photo_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    item_id bigint,                 -- NULL = general progress photo, else the checklist item
    filepath character varying(500) NOT NULL,
    filename character varying(255),
    filesize bigint,
    status character varying(1) DEFAULT 'A'::character varying NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    CONSTRAINT tr_daily_report_photo_pkey PRIMARY KEY (id),
    CONSTRAINT fk_tr_daily_report_photo_report FOREIGN KEY (report_id) REFERENCES tr_daily_report (id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS ix_tr_daily_report_photo_report ON public.tr_daily_report_photo USING btree (report_id) WHERE status = 'A';
