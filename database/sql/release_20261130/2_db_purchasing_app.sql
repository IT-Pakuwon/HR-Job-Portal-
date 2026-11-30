-- =====================================================================
-- 2 of 3 : LIVE purchasing database  (PostgreSQL: db_purchasing_app)
-- One transaction. Safe to re-run. Run as userdw (the app user) or a superuser.
-- Generated 2026-11-30. NOT test-run.
-- NOT included: sp_process_budget, see folder sp_process_budget_REVIEW.
-- =====================================================================
BEGIN;
SET LOCAL search_path TO public;
DO $$
BEGIN
    IF current_database() <> 'db_purchasing_app' THEN
        RAISE EXCEPTION 'Connected to %, expected db_purchasing_app', current_database();
    END IF;
END $$;

-- ---------------------------------------------------------------------
-- Tenant to Sub Location links
-- ---------------------------------------------------------------------
-- from database/sql/ms_tenant_sub_location.sql
-- PostgreSQL, connection "pgsql" (same database as ms_sub_location).
-- Remembers "this tenant IS that Sub Location" when the names differ (Setup > Locations > From Tenant).
-- tenant_key = store name in lower case without spaces / punctuation; floor_code = LG, GF, 1, ... ('' = no floor).
CREATE TABLE IF NOT EXISTS ms_tenant_sub_location (
    id              bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    siteid          varchar(10)  NOT NULL,
    tenant_key      varchar(255) NOT NULL,
    floor_code      varchar(50)  NOT NULL DEFAULT '',
    sub_location_id varchar(20)  NOT NULL,
    created_by      varchar(50),
    created_at      timestamp without time zone,
    CONSTRAINT uq_ms_tenant_sub_location UNIQUE (siteid, tenant_key, floor_code)
);
ALTER TABLE ms_tenant_sub_location OWNER TO userdw;

-- ---------------------------------------------------------------------
-- IM Budget: Issue over budget view (copied from test)
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW public.v_issue_overbudget AS
 WITH issue_budget AS (
         SELECT tb.refnbr,
            tb.issueid,
            tb.spbid,
            tb.perpost_year,
            tb.perpost_month,
            tb.cpny_id,
            tb.business_unit_id,
            tb.department_fin_id,
            tb.account_id,
            tb.activity_id,
            tb.activity_descr,
            abs(sum(
                CASE
                    WHEN tb.budget_flow::text = 'Book'::text AND tb.transaction_source::text = 'Submit'::text AND tb.budget_direction::text = 'Decrease'::text THEN COALESCE(tb.budget_amount, 0::numeric)
                    ELSE 0::numeric
                END)) AS book_released,
            sum(
                CASE
                    WHEN tb.budget_flow::text = 'Used'::text AND tb.transaction_source::text = 'Submit'::text AND tb.budget_direction::text = 'Increase'::text THEN COALESCE(tb.budget_amount, 0::numeric)
                    ELSE 0::numeric
                END) AS amount_expense
           FROM tr_budget tb
          WHERE tb.doctype::text = 'IS'::text AND tb.transaction_source::text = 'Submit'::text AND COALESCE(tb.status, 'A'::character varying)::text = 'A'::text
          GROUP BY tb.refnbr, tb.issueid, tb.spbid, tb.perpost_year, tb.perpost_month, tb.cpny_id, tb.business_unit_id, tb.department_fin_id, tb.account_id, tb.activity_id, tb.activity_descr
        )
 SELECT ib.refnbr,
    ib.issueid,
    ib.spbid,
    ib.perpost_year,
    ib.perpost_month,
    ib.cpny_id,
    ib.business_unit_id,
    ib.department_fin_id,
    ib.account_id,
    ib.activity_id,
    ib.activity_descr,
    ib.amount_expense,
    ib.book_released AS budget_spb,
    ib.amount_expense - ib.book_released AS budget_needed,
    COALESCE(mb.totalbudget, 0::numeric) + COALESCE(mb.totalbudget_add, 0::numeric) - COALESCE(mb.total_reserve, 0::numeric) - COALESCE(mb.total_used, 0::numeric) + (ib.amount_expense - ib.book_released) AS remaining_budget
   FROM issue_budget ib
     LEFT JOIN ms_budget mb ON NOT mb.perpost IS DISTINCT FROM ib.perpost_year AND NOT mb.cpny_id::text IS DISTINCT FROM ib.cpny_id::text AND NOT mb.business_unit_id::text IS DISTINCT FROM ib.business_unit_id::text AND NOT mb.department_fin_id::text IS DISTINCT FROM ib.department_fin_id::text AND NOT mb.account_id::text IS DISTINCT FROM ib.account_id::text AND NOT mb.activity_id::text IS DISTINCT FROM ib.activity_id::text AND NOT mb.activity_descr::text IS DISTINCT FROM ib.activity_descr::text AND mb.status::text = 'C'::text
  WHERE (ib.amount_expense - ib.book_released) > 0::numeric;
ALTER VIEW public.v_issue_overbudget OWNER TO userdw;

COMMIT;
