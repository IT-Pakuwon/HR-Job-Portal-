-- Tenancy Support > Master Data > Unit Checklist (db_opsys / PGSQL7). Safe to re-run.
-- ms_unit_checklist_item = the checklist items; ms_unit_checklist_type = which Type Unit has which item (a row = applies, no row = does not).
-- unittype_categoryid = dbtenancy mscategory.categoryid of type master_unit (no cross-DB FK).

CREATE SEQUENCE IF NOT EXISTS ms_unit_checklist_item_id_seq;
CREATE TABLE IF NOT EXISTS ms_unit_checklist_item (
    id bigint DEFAULT nextval('ms_unit_checklist_item_id_seq'::regclass) NOT NULL,
    name character varying(100) NOT NULL,
    sort_no integer DEFAULT 0 NOT NULL,
    status character varying(1) DEFAULT 'A'::character varying NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    updated_by character varying(50),
    updated_at timestamp without time zone,
    CONSTRAINT ms_unit_checklist_item_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_unit_checklist_item_name ON public.ms_unit_checklist_item USING btree (upper(name)) WHERE status = 'A';

CREATE SEQUENCE IF NOT EXISTS ms_unit_checklist_type_id_seq;
CREATE TABLE IF NOT EXISTS ms_unit_checklist_type (
    id bigint DEFAULT nextval('ms_unit_checklist_type_id_seq'::regclass) NOT NULL,
    item_id bigint NOT NULL,
    unittype_categoryid character varying(100) NOT NULL,
    created_by character varying(50),
    created_at timestamp without time zone,
    CONSTRAINT ms_unit_checklist_type_pkey PRIMARY KEY (id),
    CONSTRAINT fk_ms_unit_checklist_type_item FOREIGN KEY (item_id) REFERENCES ms_unit_checklist_item (id) ON DELETE CASCADE
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_unit_checklist_type ON public.ms_unit_checklist_type USING btree (item_id, unittype_categoryid);

-- Starting data (only when empty): the 15 items and the matrix of the Fit Out team.
-- Columns: fb = unit_f_b, rt = unit_retail, hb = unit_health_beauty, ifb = island_unit_f_b, irt = island_unit_retail. Storage / Pushcart / Anchor: no checklist.
INSERT INTO ms_unit_checklist_item (name, sort_no, status, created_by, created_at)
SELECT v.name, v.sort_no, 'A', 'system', now()
FROM (VALUES
  ('SHOPFRONT', 1), ('LANTAI', 2), ('DINDING', 3), ('CEILING', 4), ('FIXTURE', 5), ('ELECTRICAL', 6), ('AIR CONDITIONING', 7), ('EXHAUST', 8),
  ('FRESH AIR', 9), ('CLEAN WATER', 10), ('WASTE WATER', 11), ('GAS', 12), ('FIRE SUPPRESSION', 13), ('SPRINKLER', 14), ('FIRE ALARM', 15)
) AS v(name, sort_no)
WHERE NOT EXISTS (SELECT 1 FROM ms_unit_checklist_item);

INSERT INTO ms_unit_checklist_type (item_id, unittype_categoryid, created_by, created_at)
SELECT i.id, m.t, 'system', now()
FROM (VALUES
  ('SHOPFRONT','fb'),('SHOPFRONT','rt'),('SHOPFRONT','hb'),('SHOPFRONT','ifb'),('SHOPFRONT','irt'),
  ('LANTAI','fb'),('LANTAI','rt'),('LANTAI','hb'),('LANTAI','ifb'),('LANTAI','irt'),
  ('DINDING','fb'),('DINDING','rt'),('DINDING','hb'),('DINDING','ifb'),('DINDING','irt'),
  ('CEILING','fb'),('CEILING','rt'),('CEILING','hb'),('CEILING','ifb'),('CEILING','irt'),
  ('FIXTURE','fb'),('FIXTURE','rt'),('FIXTURE','hb'),('FIXTURE','ifb'),('FIXTURE','irt'),
  ('ELECTRICAL','fb'),('ELECTRICAL','rt'),('ELECTRICAL','hb'),('ELECTRICAL','ifb'),('ELECTRICAL','irt'),
  ('AIR CONDITIONING','fb'),('AIR CONDITIONING','rt'),('AIR CONDITIONING','hb'),
  ('EXHAUST','fb'),('EXHAUST','ifb'),
  ('FRESH AIR','fb'),('FRESH AIR','ifb'),
  ('CLEAN WATER','fb'),('CLEAN WATER','hb'),('CLEAN WATER','ifb'),
  ('WASTE WATER','fb'),('WASTE WATER','hb'),('WASTE WATER','ifb'),
  ('GAS','fb'),('GAS','ifb'),
  ('FIRE SUPPRESSION','fb'),('FIRE SUPPRESSION','ifb'),
  ('SPRINKLER','fb'),('SPRINKLER','rt'),('SPRINKLER','hb'),
  ('FIRE ALARM','fb'),('FIRE ALARM','rt'),('FIRE ALARM','hb')
) AS x(item, code)
JOIN (VALUES ('fb','unit_f_b'),('rt','unit_retail'),('hb','unit_health_beauty'),('ifb','island_unit_f_b'),('irt','island_unit_retail')) AS m(code, t) ON m.code = x.code
JOIN ms_unit_checklist_item i ON i.name = x.item AND i.status = 'A'
WHERE NOT EXISTS (SELECT 1 FROM ms_unit_checklist_type);
