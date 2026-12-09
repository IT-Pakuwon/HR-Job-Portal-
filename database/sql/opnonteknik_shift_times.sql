-- Daily Parking (CARPARK): shift hours + shift structure per company (AW = Gandaria City, GPS = Pakuwon Mall Bekasi).
-- EP and PSA already match; nothing to do there.
-- Shifts that no longer exist are set to status 'I' (not deleted) so saved reports keep their rows.
BEGIN;

-- ===== GPS =====
-- Inhouse: Shift 1, Shift 2, Md 1, Md 2 (Shift 3 not used)
UPDATE ms_department_shift SET time_from='07:00', time_to='15:00' WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Inhouse' AND shift_name='Shift 1';
UPDATE ms_department_shift SET time_from='15:00', time_to='23:00' WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Inhouse' AND shift_name='Shift 2';
UPDATE ms_department_shift SET status='I' WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Inhouse' AND shift_name='Shift 3';
UPDATE ms_department_shift SET shift_name='Md 1', time_from='09:00', time_to='18:00', sort_no=3 WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Inhouse' AND shift_name='MD';
INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, status, created_by, created_at)
VALUES ('GPS', 'CARPARK', 'Inhouse', 'Md 2', '12:00', '18:00', false, 4, 'A', 'SYSTEM', now());
-- Outsource: MD 1 and MD 2 hours were swapped
UPDATE ms_department_shift SET time_from='10:00', time_to='18:00' WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND shift_name='SHIFT MD 1';
UPDATE ms_department_shift SET time_from='12:00', time_to='20:00' WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND shift_name='SHIFT MD 2';

-- ===== AW =====
-- Inhouse: Md 1, Md 2, Md 3 (the old Shift 1/2/3 rows are renamed, the old MD is not used)
UPDATE ms_department_shift SET shift_name='Md 1', time_from='07:00', time_to='15:00' WHERE cpny_id='AW' AND department_id='CARPARK' AND emp_type='Inhouse' AND shift_name='Shift 1';
UPDATE ms_department_shift SET shift_name='Md 2', time_from='09:00', time_to='18:00' WHERE cpny_id='AW' AND department_id='CARPARK' AND emp_type='Inhouse' AND shift_name='Shift 2';
UPDATE ms_department_shift SET shift_name='Md 3', time_from='15:00', time_to='23:00' WHERE cpny_id='AW' AND department_id='CARPARK' AND emp_type='Inhouse' AND shift_name='Shift 3';
UPDATE ms_department_shift SET status='I' WHERE cpny_id='AW' AND department_id='CARPARK' AND emp_type='Inhouse' AND shift_name='MD';
-- Outsource: Md 1, Md 2, Md 3 (Md 3 is new, Off moves to the end)
UPDATE ms_department_shift SET time_from='10:00', time_to='18:00' WHERE cpny_id='AW' AND department_id='CARPARK' AND emp_type='Outsource' AND shift_name='SHIFT MD 1';
UPDATE ms_department_shift SET time_from='11:00', time_to='19:00' WHERE cpny_id='AW' AND department_id='CARPARK' AND emp_type='Outsource' AND shift_name='SHIFT MD 2';
UPDATE ms_department_shift SET sort_no=7 WHERE cpny_id='AW' AND department_id='CARPARK' AND emp_type='Outsource' AND shift_name='Off';
INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, status, created_by, created_at)
VALUES ('AW', 'CARPARK', 'Outsource', 'SHIFT MD 3', '12:00', '20:00', false, 6, 'A', 'SYSTEM', now());

COMMIT;
