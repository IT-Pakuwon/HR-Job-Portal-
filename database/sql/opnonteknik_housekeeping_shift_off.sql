-- Daily Housekeeping: add the "Off" shift (like Daily Parking) for every company and type (db_opsys / pgsql7). Idempotent.
-- Off = no hours, is_off = true, placed after the last active shift.
INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, status, created_by, created_at)
SELECT c.cpny_id, 'HOUSEKEEPING', c.emp_type, 'Off', NULL, NULL, true,
       COALESCE((SELECT max(s.sort_no) FROM ms_department_shift s WHERE s.cpny_id = c.cpny_id AND s.department_id = 'HOUSEKEEPING' AND s.emp_type = c.emp_type AND s.status = 'A'), 0) + 1,
       'A', 'system', now()
FROM (SELECT DISTINCT cpny_id, emp_type FROM ms_department_shift WHERE department_id = 'HOUSEKEEPING') c
WHERE NOT EXISTS (SELECT 1 FROM ms_department_shift t WHERE t.cpny_id = c.cpny_id AND t.department_id = 'HOUSEKEEPING' AND t.emp_type = c.emp_type AND t.is_off = true AND t.status = 'A');
