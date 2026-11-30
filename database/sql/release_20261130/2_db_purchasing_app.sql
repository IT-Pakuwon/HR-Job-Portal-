-- =====================================================================
-- 2 of 3 : LIVE purchasing database  (PostgreSQL: db_purchasing_app)
-- One transaction. Safe to re-run. Run as userdw (the app user) or a superuser.
-- Generated 2026-11-30. NOT test-run.
-- SPB / IM Budget items are not part of this release.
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

COMMIT;
