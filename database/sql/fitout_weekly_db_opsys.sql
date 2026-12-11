-- Report Detail FO: saved versions of the weekly reports (db_opsys / PGSQL7). Safe to re-run.
-- report_type: G = General (all tenants of a mall), T = Tenant (scope = unit id), P = PIC FO (scope = username).
-- Each save adds a version (v1, v2, ...) for the same type + mall + week + scope; payload is the report as it was shown.
CREATE SEQUENCE IF NOT EXISTS tr_fitout_weekly_report_id_seq;
CREATE TABLE IF NOT EXISTS tr_fitout_weekly_report (
    id bigint DEFAULT nextval('tr_fitout_weekly_report_id_seq'::regclass) NOT NULL,
    report_type character varying(1) NOT NULL,
    site_id character varying(20) NOT NULL,
    week_start date NOT NULL,
    scope character varying(50) DEFAULT ''::character varying NOT NULL,
    version integer NOT NULL,
    payload jsonb NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    CONSTRAINT tr_fitout_weekly_report_pkey PRIMARY KEY (id),
    CONSTRAINT ck_tr_fitout_weekly_type CHECK (report_type IN ('G', 'T', 'P'))
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tr_fitout_weekly_version ON public.tr_fitout_weekly_report USING btree (report_type, site_id, week_start, scope, version);
