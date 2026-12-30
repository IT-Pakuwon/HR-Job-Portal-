-- Daily Security > Master Setup, company GPS (db_opsys / pgsql7): man power, shift times and Building Access as on GPS's sheet.
-- Perlengkapan Ring Dalam / Luar and vendors already match the sheet. Idempotent.
BEGIN;

UPDATE ms_department_position SET position_name = 'Chief', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'GPS' AND department_id = 'SECURITY' AND emp_type = 'Inhouse' AND group_name = 'Security' AND position_name = 'Asst. Chief';

UPDATE ms_department_shift s SET time_from = v.time_from::time, time_to = v.time_to::time, status = 'A', updated_by = 'system', updated_at = now()
FROM (VALUES
    ('Inhouse',   'Shift 1',      '07:00', '15:00'),
    ('Inhouse',   'Shift 2',      '15:00', '23:00'),
    ('Inhouse',   'Shift 3',      '23:00', '07:00'),
    ('Inhouse',   'Middle',       '12:00', '20:00'),
    ('Inhouse',   'Office Hours', '09:00', '18:00'),
    ('Outsource', 'Shift 1',      '08:00', '20:00'),
    ('Outsource', 'Shift 2',      '20:00', '08:00'),
    ('Outsource', 'Middle/NS',    '10:00', '22:00'),
    ('Outsource', 'Office Hours', '09:00', '18:00')
) v(emp_type, shift_name, time_from, time_to)
WHERE s.cpny_id = 'GPS' AND s.department_id = 'SECURITY' AND s.emp_type = v.emp_type AND s.shift_name = v.shift_name;

-- the Outsource night shift is Shift 2; Shift 3 is not used
UPDATE ms_department_shift SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'GPS' AND department_id = 'SECURITY' AND emp_type = 'Outsource' AND shift_name = 'Shift 3' AND status = 'A';

-- "NFR" of the starter list is "NVR"
UPDATE ms_department_item SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'GPS' AND department_id = 'SECURITY' AND section = 'EQUIPMENT' AND item_name = 'NFR' AND status = 'A';

INSERT INTO ms_department_item (cpny_id, department_id, section, item_name, sort_no, status, created_by, created_at)
SELECT 'GPS', 'SECURITY', v.section, v.item_name, v.sort_no, 'A', 'system', now()
FROM (VALUES
    ('ACCESS',    'Access RAMP Parkir', 1),
    ('ACCESS',    'Connecting Parking', 2),
    ('ACCESS',    'Main Lobby',         3),
    ('ACCESS',    'Fashion Lobby',      4),
    ('ACCESS',    'Pintu Gerbang',      5),
    ('EQUIPMENT', 'NVR',                18)
) v(section, item_name, sort_no)
ON CONFLICT (cpny_id, department_id, section, item_name)
DO UPDATE SET sort_no = EXCLUDED.sort_no, status = 'A', updated_by = 'system', updated_at = now();

COMMIT;
