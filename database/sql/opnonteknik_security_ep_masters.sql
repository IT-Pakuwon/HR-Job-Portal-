-- Daily Security > Master Setup, company EP = Kota Kasablanka (db_opsys / pgsql7). Man power, shift times and items as on KK's sheet.
-- Run after opnonteknik_security.sql. Idempotent. Do not run the starter script again afterwards: it would add the old names back.
BEGIN;

UPDATE ms_department_shift SET shift_name = 'Middle', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'EP' AND department_id = 'SECURITY' AND emp_type = 'Outsource' AND shift_name = 'Middle/NS';

UPDATE ms_department_shift s SET time_from = v.time_from::time, time_to = v.time_to::time, updated_by = 'system', updated_at = now()
FROM (VALUES
    ('Inhouse',   'Shift 1',      '07:00', '15:00'),
    ('Inhouse',   'Shift 2',      '15:00', '23:00'),
    ('Inhouse',   'Shift 3',      '23:00', '07:00'),
    ('Inhouse',   'Middle',       '11:00', '20:00'),
    ('Inhouse',   'Office Hours', '09:00', '18:00'),
    ('Outsource', 'Shift 1',      '08:00', '20:00'),
    ('Outsource', 'Shift 2',      '20:00', '08:00'),
    ('Outsource', 'Middle',       '10:00', '22:00'),
    ('Outsource', 'Office Hours', '09:00', '18:00')
) v(emp_type, shift_name, time_from, time_to)
WHERE s.cpny_id = 'EP' AND s.department_id = 'SECURITY' AND s.emp_type = v.emp_type AND s.shift_name = v.shift_name;

-- Ring Luar "Chief / Waka" is "Chief" on the sheet (Ring Dalam keeps "Chief / Waka")
UPDATE ms_department_position SET position_name = 'Chief', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'EP' AND department_id = 'SECURITY' AND emp_type = 'Outsource' AND group_name = 'Security Ring Luar' AND position_name = 'Chief / Waka';

-- Items. Pintu Gerbang is not added: the sheet marks it for PSA and GC only.
INSERT INTO ms_department_item (cpny_id, department_id, section, item_name, sort_no, status, created_by, created_at)
SELECT 'EP', 'SECURITY', s.section, t.item_name, t.sort_no, 'A', 'system', now()
FROM (VALUES
    ('ACCESS', ARRAY['Access RAMP Parkir', 'Connecting Parking', 'Food society Lobby', 'Central Lobby', 'Main Lobby', 'East Lobby GF',
                     'East Lobby LG', 'West Lobby', 'Staff Entrance']),
    ('EQ_IN',  ARRAY['Guard-Tour', 'Kancing / Barcode Guard Tour', 'Handy Talkie', 'Earphone HT', 'Battery Cadangan HT', 'Metal Detector', 'PHH',
                     'Komputer', 'Printer', 'Loker', 'Lamp Stick', 'Mirror Car Check', 'Motor Patroli', 'Rain Coat', 'Sepatu Boot', 'Papan Stop',
                     'Senter Rechargable', 'Borgol', 'Dispenser Include Galon', 'Payung', 'Jas Hujan', 'HP Inventaris', 'Meja', 'Kursi',
                     'Kotak P3K', 'Finger print', 'Toa (Include Batre)', 'Cadangan Batre Toa', 'Peralatan Kantor', 'Baterai Senter Cadangan',
                     'Baterai Metal Detector']),
    ('EQ_OUT', ARRAY['Guard-Tour', 'Kancing /Barcode Guard Tour', 'Handy Talkie', 'Earphone HT', 'Battery Cadangan HT', 'Metal Detector', 'PHH',
                     'Komputer', 'Printer', 'Loker', 'Lamp Stick', 'Mirror Car Check', 'Motor Patroli', 'Rain Coat', 'Sepatu Boot', 'Papan Stop',
                     'Senter Rechargable', 'Borgol', 'Jas Hujan', 'Payung', 'Toa (Include Batre)', 'Cadangan Batre Toa', 'Dispenser', 'Pantry',
                     'ATK', 'Air Minum', 'Baterai Cadangan Senter', 'Baterai Metal Detector']),
    ('EQUIPMENT', ARRAY['CCTV Camera', 'Walkthrough', 'Countainer Box', 'Motor Patroli', 'Handy Talkie', 'Meja Pengecekan', 'Lampu Lalin', 'Senter',
                        'Jas Hujan', 'Sepatu Booth', 'Gateway', 'Beacon', 'Camera People Counting', 'Access Card', 'Monitor CCTV', 'Loker', 'PHH', 'NVR'])
) s(section, names)
CROSS JOIN LATERAL unnest(s.names) WITH ORDINALITY t(item_name, sort_no)
ON CONFLICT (cpny_id, department_id, section, item_name)
DO UPDATE SET sort_no = EXCLUDED.sort_no, status = 'A', updated_by = 'system', updated_at = now();

-- "NFR" of the starter list is "NVR"
UPDATE ms_department_item SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'EP' AND department_id = 'SECURITY' AND section = 'EQUIPMENT' AND item_name = 'NFR';

COMMIT;
