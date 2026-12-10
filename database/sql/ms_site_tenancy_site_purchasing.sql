-- Purchasing DB (db_purchasing_app / PGSQL): ms_site gets the tenancy site it stands for, replacing ms_mall_site (db_opsys). Idempotent.
-- tenancy_site_id = dbtenancy mssite.siteid (GC, KK, PMB, PBM). One ms_site row per tenancy site.
ALTER TABLE ms_site ADD COLUMN IF NOT EXISTS tenancy_site_id character varying(5);
CREATE UNIQUE INDEX IF NOT EXISTS ux_ms_site_tenancy_site ON public.ms_site USING btree (tenancy_site_id) WHERE tenancy_site_id IS NOT NULL AND status = 'A';

-- Plaza Blok M had no site row
INSERT INTO ms_site (cpny_id, cpny_name, siteid, site_default, site_parking, site_name, status, created_by, created_at)
SELECT 'PSA', 'PT. PAKUWON SENTOSA ABADI', 'PSA', true, true, 'Plaza Blok M', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM ms_site x WHERE x.cpny_id = 'PSA' AND x.siteid = 'PSA');

UPDATE ms_site s SET tenancy_site_id = v.tenancy, updated_by = 'system', updated_at = now()
FROM (VALUES ('AW', 'AW', 'GC'), ('EP', 'EP', 'KK'), ('GPS', 'GPS', 'PMB'), ('PSA', 'PSA', 'PBM')) AS v(cpny, site, tenancy)
WHERE s.cpny_id = v.cpny AND s.siteid = v.site AND s.tenancy_site_id IS DISTINCT FROM v.tenancy;
