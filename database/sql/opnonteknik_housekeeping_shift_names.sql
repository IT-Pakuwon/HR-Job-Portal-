-- Housekeeping shift names for EP, GPS and AW (renamed in place, ids kept): Shift Pagi / Middle / Siang / Malam.
-- Time ranges differ per group, so From/To are left empty.
UPDATE ms_department_shift SET
  shift_name = CASE shift_name WHEN 'Shift 1' THEN 'Shift Pagi' WHEN 'Middle' THEN 'Shift Middle' WHEN 'Shift 2' THEN 'Shift Siang' WHEN 'Shift 3' THEN 'Shift Malam' END,
  sort_no    = CASE shift_name WHEN 'Shift 1' THEN 1 WHEN 'Middle' THEN 2 WHEN 'Shift 2' THEN 3 WHEN 'Shift 3' THEN 4 END,
  time_from = NULL, time_to = NULL
WHERE department_id = 'HOUSEKEEPING' AND cpny_id IN ('EP','GPS','AW') AND shift_name IN ('Shift 1','Shift 2','Shift 3','Middle');

-- Main time range per shift (shown under the shift name; other ranges of the same shift are not stored).
UPDATE ms_department_shift s SET time_from = t.f::time, time_to = t.t::time
FROM (VALUES
  ('Inhouse',   'Shift Pagi',   '07:00', '16:00'),
  ('Inhouse',   'Shift Middle', '12:00', '20:00'),
  ('Inhouse',   'Shift Siang',  '15:00', '00:00'),
  ('Inhouse',   'Shift Malam',  '23:00', '08:00'),
  ('Outsource', 'Shift Pagi',   '07:00', '15:00'),
  ('Outsource', 'Shift Middle', '09:00', '17:00'),
  ('Outsource', 'Shift Siang',  '15:00', '23:00'),
  ('Outsource', 'Shift Malam',  '23:00', '07:00')
) t(emp_type, shift_name, f, t)
WHERE s.department_id = 'HOUSEKEEPING' AND s.cpny_id IN ('EP','GPS','AW') AND s.emp_type = t.emp_type AND s.shift_name = t.shift_name;
