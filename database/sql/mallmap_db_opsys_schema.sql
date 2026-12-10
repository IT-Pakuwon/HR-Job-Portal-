-- Tenancy Support > Mall Map tables (db_opsys / PGSQL7). Structure only. Safe to re-run.
-- site_id = ms_site.id (db_purchasing_app, sites with site_fitout = true); cpny_id = its company, kept for reference; floor_id = msfloor.id and tenant_id = mstenant.id (dbtenancy, no cross-DB FK).

CREATE SEQUENCE IF NOT EXISTS ms_mall_map_id_seq;
CREATE TABLE IF NOT EXISTS ms_mall_map (
    id bigint DEFAULT nextval('ms_mall_map_id_seq'::regclass) NOT NULL,
    site_id bigint,
    cpny_id character varying(20),
    floor_id bigint NOT NULL,
    floor_name character varying(100),
    image_path character varying(500) NOT NULL,
    image_name character varying(255),
    image_width integer,
    image_height integer,
    status character varying(1) DEFAULT 'A'::character varying NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    updated_by character varying(50),
    updated_at timestamp without time zone,
    deleted_by character varying(50),
    deleted_at timestamp without time zone,
    CONSTRAINT ms_mall_map_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_mall_map_floor ON public.ms_mall_map USING btree (site_id, floor_id) WHERE status = 'A';

CREATE SEQUENCE IF NOT EXISTS ms_mall_map_pin_id_seq;
CREATE TABLE IF NOT EXISTS ms_mall_map_pin (
    id bigint DEFAULT nextval('ms_mall_map_pin_id_seq'::regclass) NOT NULL,
    map_id bigint NOT NULL,
    tenant_id bigint NOT NULL,
    pos_x numeric(8,5) NOT NULL,  -- percent of the picture width (0-100)
    pos_y numeric(8,5) NOT NULL,  -- percent of the picture height (0-100)
    color character varying(20) DEFAULT 'VACANT'::character varying NOT NULL, -- VACANT, FITOUT, OPERATIONAL, PULLOUT, RENOVASI
    status character varying(1) DEFAULT 'A'::character varying NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    updated_by character varying(50),
    updated_at timestamp without time zone,
    deleted_by character varying(50),
    deleted_at timestamp without time zone,
    CONSTRAINT ms_mall_map_pin_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_mall_map_pin_tenant ON public.ms_mall_map_pin USING btree (map_id, tenant_id) WHERE status = 'A';
CREATE INDEX IF NOT EXISTS ix_ms_mall_map_pin_map ON public.ms_mall_map_pin USING btree (map_id);

-- Upgrade of a table made by the first version (map per company): keyed by site now.
ALTER TABLE ms_mall_map ADD COLUMN IF NOT EXISTS site_id bigint;
ALTER TABLE ms_mall_map ALTER COLUMN cpny_id DROP NOT NULL;
DROP INDEX IF EXISTS ux_ms_mall_map_floor;
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_mall_map_floor ON public.ms_mall_map USING btree (site_id, floor_id) WHERE status = 'A';

-- OPERATIONAL does not fit the first version's varchar(10).
ALTER TABLE ms_mall_map_pin ALTER COLUMN color TYPE character varying(20);

-- ms_mall_site was replaced by ms_site.tenancy_site_id in the Purchasing DB (see ms_site_tenancy_site_purchasing.sql).
DROP TABLE IF EXISTS ms_mall_site;
DROP SEQUENCE IF EXISTS ms_mall_site_id_seq;
