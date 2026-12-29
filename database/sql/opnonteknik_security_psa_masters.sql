-- Daily Security > Master Setup, company PSA (db_opsys / pgsql7). Man power positions, shift times and items as on PSA's sheet.
-- Run after opnonteknik_security.sql (tables). Works with or without the starter rows. Idempotent.
-- Do not run the starter script again afterwards: it would add the old names back.
BEGIN;

-- ---- Positions. "Asst. Chief" / "Admin" (Inhouse) are "Chief" / "SPV/Admin" on PSA's sheet: rename so no duplicate is made
UPDATE ms_department_position p SET position_name = v.new_name, updated_by = 'system', updated_at = now()
FROM (VALUES ('Asst. Chief', 'Chief'), ('Admin', 'SPV/Admin')) v(old_name, new_name)
WHERE p.cpny_id = 'PSA' AND p.department_id = 'SECURITY' AND p.emp_type = 'Inhouse' AND p.position_name = v.old_name
  AND NOT EXISTS (SELECT 1 FROM ms_department_position x WHERE x.cpny_id = p.cpny_id AND x.department_id = p.department_id
                    AND x.emp_type = p.emp_type AND COALESCE(x.group_name, '') = COALESCE(p.group_name, '') AND x.position_name = v.new_name);

INSERT INTO ms_department_position (cpny_id, department_id, emp_type, group_name, position_name, sort_no, status, created_by, created_at)
SELECT 'PSA', 'SECURITY', v.emp_type, v.group_name, v.position_name, v.sort_no, 'A', 'system', now()
FROM (VALUES
    ('Inhouse',   'Security',            'Chief',             1),
    ('Inhouse',   'Security',            'SPV/Admin',         2),
    ('Inhouse',   'Security',            'Supervisor',        3),
    ('Inhouse',   'Security',            'Staff CCTV',        4),
    ('Outsource', 'Security Ring Dalam', 'Chief / Waka',      6),
    ('Outsource', 'Security Ring Dalam', 'Panwas',            7),
    ('Outsource', 'Security Ring Dalam', 'Admin',             8),
    ('Outsource', 'Security Ring Dalam', 'Posko',             9),
    ('Outsource', 'Security Ring Dalam', 'Danru Shopping',   10),
    ('Outsource', 'Security Ring Dalam', 'Undercover',       11),
    ('Outsource', 'Security Ring Dalam', 'Anggota Shopping', 12),
    ('Outsource', 'Security Ring Luar',  'Chief / Waka',     13),
    ('Outsource', 'Security Ring Luar',  'Asst. Chief',      14),
    ('Outsource', 'Security Ring Luar',  'Panwas',           15),
    ('Outsource', 'Security Ring Luar',  'Admin',            16),
    ('Outsource', 'Security Ring Luar',  'Danru Traffic',    17),
    ('Outsource', 'Security Ring Luar',  'Anggota Traffic',  18)
) v(emp_type, group_name, position_name, sort_no)
ON CONFLICT (cpny_id, department_id, emp_type, (COALESCE(group_name, ''::varchar)), position_name)
DO UPDATE SET sort_no = EXCLUDED.sort_no, status = 'A', updated_by = 'system', updated_at = now();

-- not on PSA's sheet: set inactive (kept, so it can be switched on again)
UPDATE ms_department_position SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'PSA' AND department_id = 'SECURITY' AND emp_type = 'Inhouse' AND position_name = 'Staff Posko';

-- ---- Shifts (the sheet's order), "Off" last
INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, status, created_by, created_at)
SELECT 'PSA', 'SECURITY', v.emp_type, v.shift_name, v.time_from::time, v.time_to::time, v.is_off, v.sort_no, 'A', 'system', now()
FROM (VALUES
    ('Inhouse',   'Shift 1',      '07:00', '15:00', false, 1),
    ('Inhouse',   'Shift 2',      '15:00', '23:00', false, 2),
    ('Inhouse',   'Shift 3',      '23:00', '07:00', false, 3),
    ('Inhouse',   'Office Hours', '09:00', '18:00', false, 5),
    ('Inhouse',   'Off',          NULL,    NULL,    true,  6),
    ('Outsource', 'Shift 1',      '08:00', '20:00', false, 1),
    ('Outsource', 'Middle/NS',    '10:00', '22:00', false, 2),
    ('Outsource', 'Shift 2',      '20:00', '08:00', false, 3),
    ('Outsource', 'Office Hours', '09:00', '18:00', false, 5),
    ('Outsource', 'Off',          NULL,    NULL,    true,  6)
) v(emp_type, shift_name, time_from, time_to, is_off, sort_no)
ON CONFLICT (cpny_id, department_id, emp_type, shift_name)
DO UPDATE SET time_from = EXCLUDED.time_from, time_to = EXCLUDED.time_to, is_off = EXCLUDED.is_off, sort_no = EXCLUDED.sort_no,
              status = 'A', updated_by = 'system', updated_at = now();

UPDATE ms_department_shift SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'PSA' AND department_id = 'SECURITY'
  AND ((emp_type = 'Inhouse' AND shift_name = 'Middle') OR (emp_type = 'Outsource' AND shift_name = 'Shift 3'));

-- ---- Items. "Access RAMP Parkir" is not added: the sheet marks it "Selain PSA". The sheet's "Ok" counts have no field in the master.
INSERT INTO ms_department_item (cpny_id, department_id, section, item_name, sort_no, status, created_by, created_at)
SELECT 'PSA', 'SECURITY', s.section, t.item_name, t.sort_no, 'A', 'system', now()
FROM (VALUES
    ('ACCESS', ARRAY['Connecting Parking', 'LG Entrance', 'North Entrance (Lobby Utara)', 'North Mainstreet', 'North Mainstreet UG',
                     'West Entrance (Lobby Barat - LG)', 'South Mainstreet (Lobby Selatan)', 'East Entrance (Lobby Timur)',
                     'Connecting MRT (Lt.1)', 'Pintu Gerbang']),
    ('EQ_IN',  ARRAY['Guard-Tour', 'Kancing / Barcode Guard Tour', 'Handy Talkie', 'Earphone HT', 'Battery Cadangan HT', 'Metal Detector', 'PHH',
                     'Komputer', 'Printer', 'Loker', 'Lamp Stick', 'Mirror Car Check', 'Motor Patroli', 'Rain Coat', 'Sepatu Boot', 'Papan Stop',
                     'Senter Rechargable']),
    ('EQ_OUT', ARRAY['Guard-Tour', 'Kancing /Barcode Guard Tour', 'Handy Talkie', 'Earphone HT', 'Battery Cadangan HT', 'Metal Detector', 'PHH',
                     'Komputer', 'Printer', 'Loker', 'Lamp Stick', 'Mirror Car Check', 'Motor Patroli', 'Rain Coat', 'Sepatu Boot', 'Papan Stop',
                     'Senter Rechargable']),
    ('EQUIPMENT', ARRAY['CCTV Camera', 'Walkthrough', 'Countainer Box', 'Motor Patroli', 'Handy Talkie', 'Meja Pengecekan', 'Lampu Lalin', 'Senter',
                        'Jas Hujan', 'Sepatu Booth', 'Gateway', 'Beacon', 'Camera People Counting', 'Access Card', 'Monitor CCTV', 'Loker', 'NFR'])
) s(section, names)
CROSS JOIN LATERAL unnest(s.names) WITH ORDINALITY t(item_name, sort_no)
ON CONFLICT (cpny_id, department_id, section, item_name)
DO UPDATE SET sort_no = EXCLUDED.sort_no, status = 'A', updated_by = 'system', updated_at = now();

COMMIT;
