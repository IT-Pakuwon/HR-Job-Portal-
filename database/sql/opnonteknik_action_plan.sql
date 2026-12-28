-- Operation Non Teknik > Action Plan (db_opsys_test / pgsql7). Idempotent: safe to run again.
-- A tree of any depth (Target > Sub target > Activity ...): parent_id points to the parent item, NULL = top level.
-- Only a LEAF (an item without children) has planned dates, kept in tr_action_plan_date; a parent's progress and range are rolled up from its leaves.
-- Leaf state is derived, never stored:  Done (date status D) | Outstanding (status O and plan_date < today) | Upcoming (status O and plan_date >= today).

CREATE SEQUENCE IF NOT EXISTS tr_action_plan_id_seq;
CREATE TABLE IF NOT EXISTS tr_action_plan (
    id bigint DEFAULT nextval('tr_action_plan_id_seq'::regclass) NOT NULL,
    cpny_id varchar(20) NOT NULL,
    department_id varchar(50) NOT NULL,
    plan_year smallint NOT NULL,
    parent_id bigint,                          -- NULL = top level item
    seq_no integer DEFAULT 0 NOT NULL,         -- order among its siblings
    name varchar(250) NOT NULL,
    pic varchar(100),                          -- person in charge (free text)
    status varchar(1) DEFAULT 'O' NOT NULL,    -- O Open, X Cancelled (done / dates live in tr_action_plan_date)
    created_by varchar(50),
    created_at timestamp without time zone,
    updated_by varchar(50),
    updated_at timestamp without time zone,
    CONSTRAINT tr_action_plan_pkey PRIMARY KEY (id),
    CONSTRAINT tr_action_plan_parent_fk FOREIGN KEY (parent_id) REFERENCES tr_action_plan (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_action_plan_scope ON tr_action_plan USING btree (cpny_id, department_id, plan_year);
CREATE INDEX IF NOT EXISTS ix_tr_action_plan_parent ON tr_action_plan USING btree (parent_id);

-- Every change of a leaf: CREATE, RESCHEDULE (old_date -> new_date + reason), DONE, REOPEN, CANCEL.
CREATE SEQUENCE IF NOT EXISTS tr_action_plan_log_id_seq;
CREATE TABLE IF NOT EXISTS tr_action_plan_log (
    id bigint DEFAULT nextval('tr_action_plan_log_id_seq'::regclass) NOT NULL,
    plan_id bigint NOT NULL,
    action varchar(12) NOT NULL,
    old_date date,
    new_date date,
    remark text,
    created_by varchar(50),
    created_at timestamp without time zone,
    CONSTRAINT tr_action_plan_log_pkey PRIMARY KEY (id),
    CONSTRAINT tr_action_plan_log_plan_fk FOREIGN KEY (plan_id) REFERENCES tr_action_plan (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_action_plan_log_plan ON tr_action_plan_log USING btree (plan_id);

-- Files of an Update / Done entry: jsonb list of {path, name, size}; path is the object in the GCS attachment bucket (folder att-action-plan/), 5 MB max per file.
ALTER TABLE tr_action_plan_log ADD COLUMN IF NOT EXISTS attachments jsonb;

-- An activity can have MORE THAN ONE planned date. Each date is its own occurrence: it is rescheduled, updated (description + files) and
-- marked done on its own, and its state is derived (Done / Outstanding when open and past / Upcoming). The activity shows "done/total" of its dates.
-- The single-date columns of tr_action_plan (plan_date, orig_date, reschedule_count, done_date, done_remark) were removed (see the end of this file); tr_action_plan.status is only O or X.
CREATE SEQUENCE IF NOT EXISTS tr_action_plan_date_id_seq;
CREATE TABLE IF NOT EXISTS tr_action_plan_date (
    id bigint DEFAULT nextval('tr_action_plan_date_id_seq'::regclass) NOT NULL,
    plan_id bigint NOT NULL,
    plan_date date NOT NULL,                   -- current planned date
    orig_date date NOT NULL,                   -- first planned date, kept when rescheduled
    reschedule_count integer DEFAULT 0 NOT NULL,
    status varchar(1) DEFAULT 'O' NOT NULL,    -- O Open, D Done, X Removed
    done_date date,
    done_remark text,
    created_by varchar(50),
    created_at timestamp without time zone,
    updated_by varchar(50),
    updated_at timestamp without time zone,
    CONSTRAINT tr_action_plan_date_pkey PRIMARY KEY (id),
    CONSTRAINT tr_action_plan_date_plan_fk FOREIGN KEY (plan_id) REFERENCES tr_action_plan (id)
);
CREATE INDEX IF NOT EXISTS ix_tr_action_plan_date_plan ON tr_action_plan_date USING btree (plan_id);
CREATE INDEX IF NOT EXISTS ix_tr_action_plan_date_open ON tr_action_plan_date USING btree (plan_date) WHERE status = 'O';
ALTER TABLE tr_action_plan_log ADD COLUMN IF NOT EXISTS date_id bigint;

-- Older servers: carry the single-date activities over to tr_action_plan_date, then drop the old columns (index ix_tr_action_plan_date goes with plan_date).
-- On a fresh server the columns do not exist and this block does nothing.
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name = 'tr_action_plan' AND column_name = 'plan_date' AND table_schema = current_schema()) THEN
        EXECUTE $q$
            INSERT INTO tr_action_plan_date (plan_id, plan_date, orig_date, reschedule_count, status, done_date, done_remark, created_by, created_at)
            SELECT p.id, p.plan_date, COALESCE(p.orig_date, p.plan_date), p.reschedule_count, CASE WHEN p.status = 'D' THEN 'D' ELSE 'O' END, p.done_date, p.done_remark, p.created_by, p.created_at
            FROM tr_action_plan p
            WHERE p.plan_date IS NOT NULL AND p.status IN ('O', 'D')
              AND NOT EXISTS (SELECT 1 FROM tr_action_plan_date d WHERE d.plan_id = p.id)
        $q$;
        UPDATE tr_action_plan SET status = 'O' WHERE status = 'D';
        ALTER TABLE tr_action_plan DROP COLUMN IF EXISTS plan_date, DROP COLUMN IF EXISTS orig_date, DROP COLUMN IF EXISTS reschedule_count,
            DROP COLUMN IF EXISTS done_date, DROP COLUMN IF EXISTS done_remark;
    END IF;
END $$;
