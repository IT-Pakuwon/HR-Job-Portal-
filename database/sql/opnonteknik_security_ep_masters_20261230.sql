-- Daily Security > Master Setup, company EP = Kota Kasablanka (db_opsys / pgsql7): KK's revised sheet.
-- Run after opnonteknik_security_ep_masters.sql. Idempotent.
-- Perlengkapan items are names only (the quantities on the sheet are not stored).
-- Items no longer on the sheet are set inactive, not renamed, so older reports keep their names.
BEGIN;

-- Man power: "Chief / Asst. Chief" on all three groups
UPDATE ms_department_position SET position_name = 'Chief / Asst. Chief', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'EP' AND department_id = 'SECURITY' AND (
       (emp_type = 'Inhouse'   AND group_name = 'Security'            AND position_name = 'Asst. Chief')
    OR (emp_type = 'Outsource' AND group_name = 'Security Ring Dalam' AND position_name = 'Chief / Waka')
    OR (emp_type = 'Outsource' AND group_name = 'Security Ring Luar'  AND position_name = 'Chief'));

UPDATE ms_department_item SET item_name = 'Food Society Lobby', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'EP' AND department_id = 'SECURITY' AND section = 'ACCESS' AND item_name = 'Food society Lobby';

-- Perlengkapan Ring Dalam (EQ_IN) and Ring Luar (EQ_OUT)
CREATE TEMP TABLE tmp_ep_items ON COMMIT DROP AS
SELECT s.section, t.item_name, t.sort_no
FROM (VALUES
    ('EQ_IN',  ARRAY['HT Weircom WR 88 Plus', 'Battery Cadangan', 'Handsfree', 'Stick Guard Tour + Kancing', 'Kancing Guard Tour',
                     'Komputer', 'Printer', 'Senter Charger', 'Baterai Senter Cadangan', 'Sepatu Boots', 'Payung', 'Jas Hujan',
                     'Kotak P3K', 'HP Inventaris', 'Borgol', 'Dispenser Include Galon', 'Meja', 'Kursi', 'Peralatan Kantor',
                     'Finger print', 'Toa (Include Baterai)', 'Cadangan Baterai Toa', 'Metal Detector', 'Baterai Metal Detector']),
    ('EQ_OUT', ARRAY['HT Weircom WR 88 Plus', 'Hand Held Metal Detector', 'Baterai Metal Detector', 'Look Under Mirror', 'Komputer',
                     'Printer', 'Dispenser', 'Senter Charger', 'Baterai Cadangan Senter', 'Sepatu Boot', 'Payung', 'Jas Hujan',
                     'Borgol', 'Kotak P3K', 'Toa (Include Baterai)', 'Cadangan Baterai Toa', 'Lampu Lalin (Krisbow)', 'Pantry',
                     'Air Minum', 'ATK'])
) s(section, names)
CROSS JOIN LATERAL unnest(s.names) WITH ORDINALITY t(item_name, sort_no);

UPDATE ms_department_item i SET status = 'I', updated_by = 'system', updated_at = now()
WHERE i.cpny_id = 'EP' AND i.department_id = 'SECURITY' AND i.section IN ('EQ_IN', 'EQ_OUT') AND i.status = 'A'
  AND NOT EXISTS (SELECT 1 FROM tmp_ep_items t WHERE t.section = i.section AND t.item_name = i.item_name);

INSERT INTO ms_department_item (cpny_id, department_id, section, item_name, sort_no, status, created_by, created_at)
SELECT 'EP', 'SECURITY', section, item_name, sort_no, 'A', 'system', now() FROM tmp_ep_items
ON CONFLICT (cpny_id, department_id, section, item_name)
DO UPDATE SET item_name = EXCLUDED.item_name, sort_no = EXCLUDED.sort_no, status = 'A', updated_by = 'system', updated_at = now();

COMMIT;
