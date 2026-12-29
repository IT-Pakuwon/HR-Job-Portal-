-- Daily Housekeeping > Garbage Handling for GPS only (db_opsys_test / pgsql7). Idempotent.
-- GPS reports Sampah in rit: add "SAMPAH RIT" and switch off the kg "SAMPAH" row. Other companies keep SAMPAH (kg).
-- Old reports keep their saved values; only the form rows change.

INSERT INTO ms_department_item (cpny_id, department_id, section, item_name, category, unit, sort_no, status, created_by, created_at)
SELECT 'GPS', 'HOUSEKEEPING', 'GARBAGE', 'SAMPAH RIT', NULL, 'rit', 1, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM ms_department_item x WHERE x.cpny_id = 'GPS' AND x.department_id = 'HOUSEKEEPING' AND x.section = 'GARBAGE' AND x.item_name = 'SAMPAH RIT');

UPDATE ms_department_item SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'GPS' AND department_id = 'HOUSEKEEPING' AND section = 'GARBAGE' AND item_name = 'SAMPAH' AND status <> 'I';
