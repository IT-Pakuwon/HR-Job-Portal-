-- Daily Housekeeping > PSA (Plaza Blok M): shifts and positions from the HK team (2026-12-23). db_opsys / pgsql7. Idempotent.
-- Rows that are not in the new list are switched off (status I), never deleted. PSA has no Housekeeping reports yet.
-- Shifts are per type (Inhouse / Outsource), not per group: the Outsource shifts below are the union of all groups
-- (Landscape works Pagi only, Pest Control has no Malam, Garbage Collection has none: those cells are typed as 0).

-- ---- Shifts ----------------------------------------------------------------------------------------
UPDATE ms_department_shift SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'PSA' AND department_id = 'HOUSEKEEPING' AND status = 'A'
  AND (emp_type, shift_name) NOT IN (('Inhouse','Pagi'),('Inhouse','Pagi 2'),('Inhouse','Middle'),('Inhouse','Siang'),
                                     ('Outsource','Pagi'),('Outsource','Siang'),('Outsource','Malam'),('Outsource','Middle'));

WITH s(emp_type, shift_name, time_from, time_to, sort_no) AS (VALUES
    ('Inhouse',  'Pagi',   '07:00'::time, '15:00'::time, 1),
    ('Inhouse',  'Pagi 2', '09:00'::time, '18:00'::time, 2),
    ('Inhouse',  'Middle', '12:00'::time, '20:00'::time, 3),
    ('Inhouse',  'Siang',  '15:00'::time, '23:00'::time, 4),
    ('Outsource','Pagi',   '07:00'::time, '15:00'::time, 1),
    ('Outsource','Siang',  '15:00'::time, '23:00'::time, 2),
    ('Outsource','Malam',  '23:00'::time, '07:00'::time, 3),
    ('Outsource','Middle', '12:00'::time, '20:00'::time, 4))
UPDATE ms_department_shift t SET time_from = s.time_from, time_to = s.time_to, sort_no = s.sort_no, is_off = false, status = 'A', updated_by = 'system', updated_at = now()
FROM s WHERE t.cpny_id = 'PSA' AND t.department_id = 'HOUSEKEEPING' AND t.emp_type = s.emp_type AND t.shift_name = s.shift_name;

WITH s(emp_type, shift_name, time_from, time_to, sort_no) AS (VALUES
    ('Inhouse',  'Pagi',   '07:00'::time, '15:00'::time, 1),
    ('Inhouse',  'Pagi 2', '09:00'::time, '18:00'::time, 2),
    ('Inhouse',  'Middle', '12:00'::time, '20:00'::time, 3),
    ('Inhouse',  'Siang',  '15:00'::time, '23:00'::time, 4),
    ('Outsource','Pagi',   '07:00'::time, '15:00'::time, 1),
    ('Outsource','Siang',  '15:00'::time, '23:00'::time, 2),
    ('Outsource','Malam',  '23:00'::time, '07:00'::time, 3),
    ('Outsource','Middle', '12:00'::time, '20:00'::time, 4))
INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, status, created_by, created_at)
SELECT 'PSA', 'HOUSEKEEPING', s.emp_type, s.shift_name, s.time_from, s.time_to, false, s.sort_no, 'A', 'system', now() FROM s
WHERE NOT EXISTS (SELECT 1 FROM ms_department_shift t WHERE t.cpny_id = 'PSA' AND t.department_id = 'HOUSEKEEPING' AND t.emp_type = s.emp_type AND t.shift_name = s.shift_name);

-- ---- Positions -------------------------------------------------------------------------------------
CREATE TEMP TABLE _psa_pos (emp_type varchar, group_name varchar, position_name varchar, sort_no int) ON COMMIT DROP;
INSERT INTO _psa_pos VALUES
    ('Inhouse',  'Housekeeping',  'Chief', 1), ('Inhouse', 'Housekeeping', 'Supervisor', 2), ('Inhouse', 'Housekeeping', 'Admin/Staff', 3),
    ('Outsource','Cleaning Mall', 'Chief', 4), ('Outsource','Cleaning Mall', 'Team Leader', 5), ('Outsource','Cleaning Mall', 'CSO/Staff', 6),
    ('Outsource','Cleaning Parkir','Team Leader', 7), ('Outsource','Cleaning Parkir','Gondola', 8), ('Outsource','Cleaning Parkir','Administrasi', 9), ('Outsource','Cleaning Parkir','CSO/Staff', 10),
    ('Outsource','Landscape',     'Supervisor', 11), ('Outsource','Landscape','Gardener', 12),
    ('Outsource','Pest Control',  'Teknisi', 13);

UPDATE ms_department_position t SET status = 'I', updated_by = 'system', updated_at = now()
WHERE t.cpny_id = 'PSA' AND t.department_id = 'HOUSEKEEPING' AND t.status = 'A'
  AND NOT EXISTS (SELECT 1 FROM _psa_pos p WHERE p.emp_type = t.emp_type AND p.group_name = COALESCE(t.group_name, '') AND p.position_name = t.position_name);

UPDATE ms_department_position t SET sort_no = p.sort_no, status = 'A', updated_by = 'system', updated_at = now()
FROM _psa_pos p WHERE t.cpny_id = 'PSA' AND t.department_id = 'HOUSEKEEPING' AND t.emp_type = p.emp_type AND COALESCE(t.group_name, '') = p.group_name AND t.position_name = p.position_name;

INSERT INTO ms_department_position (cpny_id, department_id, emp_type, group_name, position_name, sort_no, status, created_by, created_at)
SELECT 'PSA', 'HOUSEKEEPING', p.emp_type, p.group_name, p.position_name, p.sort_no, 'A', 'system', now() FROM _psa_pos p
WHERE NOT EXISTS (SELECT 1 FROM ms_department_position t WHERE t.cpny_id = 'PSA' AND t.department_id = 'HOUSEKEEPING' AND t.emp_type = p.emp_type AND COALESCE(t.group_name, '') = p.group_name AND t.position_name = p.position_name);
