-- Daily Security > Master Setup, company AW (db_opsys_test / pgsql7). Man power positions, shift times and items as on AW's sheet.
-- Run after opnonteknik_security.sql. Idempotent. Do not run the starter script again afterwards: it would add the old names back.
BEGIN;

UPDATE ms_department_shift s SET time_from = v.time_from::time, time_to = v.time_to::time, updated_by = 'system', updated_at = now()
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
WHERE s.cpny_id = 'AW' AND s.department_id = 'SECURITY' AND s.emp_type = v.emp_type AND s.shift_name = v.shift_name;

-- Inhouse "Asst. Chief" and Outsource "Chief / Waka" are called "Chief" on AW's sheet
UPDATE ms_department_position SET position_name = 'Chief', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'AW' AND department_id = 'SECURITY'
  AND ((emp_type = 'Inhouse' AND position_name = 'Asst. Chief') OR (emp_type = 'Outsource' AND position_name = 'Chief / Waka'));

-- not on AW's sheet: set inactive (kept, so it can be switched on again)
UPDATE ms_department_position SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'AW' AND department_id = 'SECURITY' AND emp_type = 'Outsource'
  AND ((group_name = 'Security Ring Dalam' AND position_name IN ('Posko', 'Undercover'))
       OR (group_name = 'Security Ring Luar' AND position_name = 'Asst. Chief'));


-- ---- Items (Master Setup > Item): the list and order on AW's sheet. The sheet's "Jumlah" column has no field in the master.
INSERT INTO ms_department_item (cpny_id, department_id, section, item_name, sort_no, status, created_by, created_at)
SELECT 'AW', 'SECURITY', s.section, t.item_name, t.sort_no, 'A', 'system', now()
FROM (VALUES
    ('ACCESS', ARRAY['Connecting Parking', 'LG Entrance', 'North Entrance', 'North Mainstreet', 'North Mainstreet UG', 'West Entrance',
                     'South Mainstreet', 'East Entrance', 'Pintu Gerbang']),
    ('EQ_IN',  ARRAY['Guard-Tour', 'Kancing / Barcode Guard Tour', 'Handy Talkie', 'Earphone HT', 'Battery Cadangan HT', 'Metal Detector', 'PHH',
                     'Komputer', 'Printer', 'Loker', 'Dispenser Air Minum']),
    ('EQ_OUT', ARRAY['Guard-Tour', 'Kancing /Barcode Guard Tour', 'Handy Talkie', 'Earphone HT', 'Battery Cadangan HT', 'Metal Detector', 'PHH',
                     'Komputer', 'Printer', 'Loker', 'Lampu Lalin', 'Mirror Car Check', 'Motor Patroli', 'Rain Coat', 'Sepatu Boot',
                     'Dispenser Air Minum', 'Senter Rechargable']),
    ('EQUIPMENT', ARRAY['CCTV Camera', 'Camera People Counting', 'Monitor CCTV', 'NVR CCTV', 'Gateway', 'Beacon', 'Walkthrough', 'Countainer Box',
                        'Motor Patroli', 'Handy Talkie', 'Meja Pengecekan', 'Lampu Lalin', 'Jas Hujan', 'Sepatu Booth', 'Rompi Orange',
                        'Rompi Hijau', 'Loker'])
) s(section, names)
CROSS JOIN LATERAL unnest(s.names) WITH ORDINALITY t(item_name, sort_no)
ON CONFLICT (cpny_id, department_id, section, item_name)
DO UPDATE SET sort_no = EXCLUDED.sort_no, status = 'A', updated_by = 'system', updated_at = now();

-- starter items that are not on AW's sheet
UPDATE ms_department_item SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'AW' AND department_id = 'SECURITY'
  AND ((section = 'ACCESS' AND item_name = 'Access RAMP Parkir')
       OR (section = 'EQ_IN' AND item_name IN ('Lamp Stick', 'Mirror Car Check', 'Motor Patroli', 'Rain Coat', 'Sepatu Boot', 'Papan Stop', 'Senter Rechargable'))
       OR (section = 'EQ_OUT' AND item_name IN ('Lamp Stick', 'Papan Stop'))
       OR (section = 'EQUIPMENT' AND item_name IN ('Senter', 'Access Card', 'NFR')));

COMMIT;
