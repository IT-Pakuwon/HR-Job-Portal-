-- Daily Report PIC Fit Out, round 2 (db_opsys / PGSQL7). Safe to re-run.
--  1. a new tenant of a unit may report on a day the old tenant already has a report (unique per unit + tenant + day)
--  2. cancel with audit trail: status 'X' keeps the row; reason / who / when
--  3. mall admin comments (Seen / Revise this / Note) on a report
--  4. audit log of everything done to a report
--  5. backup PIC for leave cover (a user who may write the unit's reports between two dates)

DROP INDEX IF EXISTS ux_tr_daily_report_unit_date;
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_daily_report_unit_tenant_date
    ON public.tr_daily_report USING btree (unit_id, (COALESCE(tenant_id, '')), report_date) WHERE status = 'A';

ALTER TABLE tr_daily_report ADD COLUMN IF NOT EXISTS cancel_reason text;
ALTER TABLE tr_daily_report ADD COLUMN IF NOT EXISTS cancelled_by character varying(50);
ALTER TABLE tr_daily_report ADD COLUMN IF NOT EXISTS cancelled_at timestamp without time zone;

CREATE SEQUENCE IF NOT EXISTS tr_daily_report_comment_id_seq;
CREATE TABLE IF NOT EXISTS tr_daily_report_comment (
    id bigint DEFAULT nextval('tr_daily_report_comment_id_seq'::regclass) NOT NULL,
    report_id bigint NOT NULL,
    kind character varying(1) NOT NULL,          -- S = Seen, R = Revise this, N = Note
    body text,
    created_by character varying(50),
    created_at timestamp without time zone,
    CONSTRAINT tr_daily_report_comment_pkey PRIMARY KEY (id),
    CONSTRAINT fk_tr_daily_report_comment_report FOREIGN KEY (report_id) REFERENCES tr_daily_report (id) ON DELETE CASCADE,
    CONSTRAINT ck_tr_daily_report_comment_kind CHECK (kind IN ('S', 'R', 'N'))
);
CREATE INDEX IF NOT EXISTS ix_tr_daily_report_comment_report ON public.tr_daily_report_comment USING btree (report_id);

CREATE SEQUENCE IF NOT EXISTS tr_daily_report_log_id_seq;
CREATE TABLE IF NOT EXISTS tr_daily_report_log (
    id bigint DEFAULT nextval('tr_daily_report_log_id_seq'::regclass) NOT NULL,
    report_id bigint,                              -- no FK: the trail outlives the report
    unit_id character varying(50),
    action character varying(20) NOT NULL,         -- CREATE, EDIT, CANCEL, COMMENT, STATUS, BACKUP
    note text,
    created_by character varying(50),
    created_at timestamp without time zone,
    CONSTRAINT tr_daily_report_log_pkey PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_daily_report_log_unit ON public.tr_daily_report_log USING btree (unit_id, created_at);

CREATE SEQUENCE IF NOT EXISTS tr_fitout_backup_pic_id_seq;
CREATE TABLE IF NOT EXISTS tr_fitout_backup_pic (
    id bigint DEFAULT nextval('tr_fitout_backup_pic_id_seq'::regclass) NOT NULL,
    unit_id character varying(50) NOT NULL,
    username character varying(50) NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    status character varying(1) DEFAULT 'A'::character varying NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    CONSTRAINT tr_fitout_backup_pic_pkey PRIMARY KEY (id),
    CONSTRAINT ck_tr_fitout_backup_pic_dates CHECK (end_date >= start_date)
);
CREATE INDEX IF NOT EXISTS ix_tr_fitout_backup_pic_user ON public.tr_fitout_backup_pic USING btree (username) WHERE status = 'A';
