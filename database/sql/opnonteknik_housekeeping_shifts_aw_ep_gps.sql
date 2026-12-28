-- Daily Housekeeping > AW, EP, GPS: real shift names and times (same as the tested data). db_opsys / pgsql7. Idempotent.
-- The starter rows "Shift 1 / Shift 2 / Shift 3" (no times) are switched off, never deleted; "Middle" is reused and gets its times.
UPDATE ms_department_shift SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id IN ('AW','EP','GPS') AND department_id = 'HOUSEKEEPING' AND status = 'A'
  AND shift_name NOT IN ('Pagi','Middle','Siang','Malam');

CREATE TEMP TABLE _hk_shift (emp_type varchar, shift_name varchar, time_from time, time_to time, sort_no int) ON COMMIT DROP;
INSERT INTO _hk_shift VALUES
    ('Inhouse',  'Pagi',   '07:00', '16:00', 1), ('Inhouse',  'Middle', '12:00', '20:00', 2), ('Inhouse',  'Siang', '15:00', '00:00', 3), ('Inhouse',  'Malam', '23:00', '08:00', 4),
    ('Outsource','Pagi',   '07:00', '15:00', 1), ('Outsource','Middle', '09:00', '17:00', 2), ('Outsource','Siang', '15:00', '23:00', 3), ('Outsource','Malam', '23:00', '07:00', 4);

UPDATE ms_department_shift t SET time_from = s.time_from, time_to = s.time_to, sort_no = s.sort_no, is_off = false, status = 'A', updated_by = 'system', updated_at = now()
FROM _hk_shift s WHERE t.cpny_id IN ('AW','EP','GPS') AND t.department_id = 'HOUSEKEEPING' AND t.emp_type = s.emp_type AND t.shift_name = s.shift_name;

INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, status, created_by, created_at)
SELECT c.cpny_id, 'HOUSEKEEPING', s.emp_type, s.shift_name, s.time_from, s.time_to, false, s.sort_no, 'A', 'system', now()
FROM _hk_shift s CROSS JOIN (VALUES ('AW'),('EP'),('GPS')) AS c(cpny_id)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_shift t WHERE t.cpny_id = c.cpny_id AND t.department_id = 'HOUSEKEEPING' AND t.emp_type = s.emp_type AND t.shift_name = s.shift_name);
