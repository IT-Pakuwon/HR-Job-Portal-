-- Action Plan: every "Done" makes a document (ACT + YY + MM + 5 digits, e.g. ACT261200001) that goes through an approval line (doctype ACT).
-- Idempotent: safe to run again.

-- ============================================================================
-- PART 1 - run on the OPERATION DB (db_opsys / pgsql7; test: db_opsys_test)
-- ============================================================================
CREATE SEQUENCE IF NOT EXISTS tr_action_plan_doc_id_seq;
CREATE TABLE IF NOT EXISTS tr_action_plan_doc (
    id bigint DEFAULT nextval('tr_action_plan_doc_id_seq'::regclass) NOT NULL,
    doc_no varchar(20) NOT NULL,               -- ACT + YY + MM + 5 digit running number per month
    status varchar(1) DEFAULT 'P' NOT NULL,    -- P On Progress (waiting approval), C Completed (approved), R Rejected, D Revise (sent back), X Cancelled
    cpny_id varchar(20) NOT NULL,
    department_id varchar(50) NOT NULL,
    plan_year smallint NOT NULL,
    plan_id bigint NOT NULL,                   -- the activity
    date_id bigint NOT NULL,                   -- the planned date that was marked done
    plan_date date,
    done_date date,
    remark text,                               -- description of the Done (simple html)
    attachments jsonb,                         -- [{path, name, size}] in the GCS attachment bucket (att-action-plan/)
    created_by varchar(50),
    created_at timestamp without time zone,
    updated_by varchar(50),
    updated_at timestamp without time zone,
    completed_by varchar(50),
    completed_at timestamp without time zone,
    CONSTRAINT tr_action_plan_doc_pkey PRIMARY KEY (id),
    CONSTRAINT tr_action_plan_doc_no_uq UNIQUE (doc_no)
);
CREATE INDEX IF NOT EXISTS ix_tr_action_plan_doc_plan ON tr_action_plan_doc USING btree (plan_id);
CREATE INDEX IF NOT EXISTS ix_tr_action_plan_doc_date ON tr_action_plan_doc USING btree (date_id);

ALTER TABLE tr_action_plan_date ADD COLUMN IF NOT EXISTS doc_no varchar(20);   -- the document of its latest Done (cleared again when the Done is rejected / sent back / reopened)

-- ============================================================================
-- PART 2 - run on the IAM DB (db_iamsystem / pgsql2)
-- ============================================================================
-- Name of the doctype for the dashboards ("Document" column and doctype dropdown); the numbers are made by the controller, the counter is not used.
INSERT INTO ms_autonbr (doctype, doctype_descr, year, month, number, status, created_by, created_at)
SELECT 'ACT', 'Action Plan', to_char(now(), 'YYYY'), to_char(now(), 'MM'), 0, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM ms_autonbr WHERE doctype = 'ACT');

-- Approval lines: the same people as the Daily reports (Parking DPKR, Housekeeping DHK, Security DSC), per company + department.
-- SAFETY is left out on purpose (later). A department that has no Daily approval line needs its ACT line in Manage Approval.
INSERT INTO ms_approval (aprv_leveling, aprv_doctype, aprv_cpnyid, aprv_departementid, aprv_username, aprv_name, aprv_type, aprv_condition, aprv_start_nominal, aprv_end_nominal, status, created_by, created_at)
SELECT s.aprv_leveling, 'ACT', s.aprv_cpnyid, s.aprv_departementid, s.aprv_username, s.aprv_name, s.aprv_type, s.aprv_condition, s.aprv_start_nominal, s.aprv_end_nominal, s.status, 'system', now()
FROM ms_approval s
WHERE s.aprv_doctype IN ('DPKR', 'DHK', 'DSC')
  AND s.status = 'A'
  AND upper(s.aprv_departementid) <> 'SAFETY'
  AND NOT EXISTS (SELECT 1 FROM ms_approval a WHERE a.aprv_doctype = 'ACT' AND a.aprv_cpnyid = s.aprv_cpnyid AND a.aprv_departementid = s.aprv_departementid AND a.aprv_leveling = s.aprv_leveling);
