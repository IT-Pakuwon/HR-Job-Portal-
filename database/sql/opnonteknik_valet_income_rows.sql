-- Income > Valet rows: Regular (VPS service amount), Casual Regular Valet (VPS parking amount), Lost Ticket Valet (VPS lost ticket amount).
-- Valet exists for AW, EP and GPS only (PSA has none).
-- Run on db_opsys_test now; run on the live db_opsys before deploy. Safe to re-run.
-- auto_source: VPS_VALET (Quantity = vehicles in, Income = service_amount), VPS_VALET_PARKING (parking_amount), VPS_VALET_LOST (lost_ticket_amount); AW / EP / GPS only.

BEGIN;

-- 1. "Reguler" -> "Regular" (same row id, so saved reports keep their figures)
UPDATE ms_parking_type c SET type_name = 'Regular', updated_at = now(), updated_by = 'system'
FROM ms_parking_type p
WHERE c.parent_id = p.id AND p.section = 'INC' AND p.type_name = 'Valet' AND c.section = 'INC' AND c.type_name = 'Reguler' AND c.cpny_id IN ('AW', 'EP', 'GPS')
  AND NOT EXISTS (SELECT 1 FROM ms_parking_type x WHERE x.cpny_id = c.cpny_id AND x.section = 'INC' AND x.parent_id = c.parent_id AND x.type_name = 'Regular');

-- 2. make room: Selfvalet / VIP-Premium move after the two new rows
UPDATE ms_parking_type c SET sort_no = CASE c.type_name WHEN 'Selfvalet' THEN 4 ELSE 5 END
FROM ms_parking_type p
WHERE c.parent_id = p.id AND p.section = 'INC' AND p.type_name = 'Valet' AND c.type_name IN ('Selfvalet', 'VIP/Premium') AND c.sort_no < 4;

-- 3. the two new rows under Income > Valet of the companies that have VPS
INSERT INTO ms_parking_type (cpny_id, section, parent_id, type_name, is_auto, auto_source, sort_no, status, created_by, created_at)
SELECT p.cpny_id, 'INC', p.id, n.name, true,
       CASE WHEN p.cpny_id IN ('AW', 'EP', 'GPS') THEN n.src END, n.sort_no, 'A', 'system', now()
FROM ms_parking_type p
CROSS JOIN (VALUES ('Casual Regular Valet', 'VPS_VALET_PARKING', 2), ('Lost Ticket Valet', 'VPS_VALET_LOST', 3)) AS n(name, src, sort_no)
WHERE p.section = 'INC' AND p.type_name = 'Valet' AND p.parent_id IS NULL AND p.cpny_id IN ('AW', 'EP', 'GPS')
  AND NOT EXISTS (SELECT 1 FROM ms_parking_type x WHERE x.cpny_id = p.cpny_id AND x.section = 'INC' AND x.parent_id = p.id AND x.type_name = n.name);

-- 4. PSA has no Valet (no VPS, not offered): hide its Valet rows (kept, not deleted, so saved reports still show their figures)
DELETE FROM ms_parking_type WHERE cpny_id = 'PSA' AND type_name IN ('Casual Regular Valet', 'Lost Ticket Valet') AND NOT EXISTS (SELECT 1 FROM tr_pkr_daily_value v WHERE v.type_id = ms_parking_type.id);
UPDATE ms_parking_type SET status = 'I', updated_at = now(), updated_by = 'system'
WHERE cpny_id = 'PSA' AND status = 'A' AND (type_name = 'Valet' OR parent_id IN (SELECT id FROM ms_parking_type WHERE cpny_id = 'PSA' AND type_name = 'Valet'));

COMMIT;
