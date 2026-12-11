-- Daily Parking (CARPARK) GPS = Pakuwon Mall Bekasi: positions + shift hours as given by the department.
-- Existing rows are renamed/updated in place (same id) so saved reports keep their figures; unused ones are set to 'I'.
-- Run on db_opsys_test now; run on the live db_opsys before deploy (live master data must exist first). Safe to re-run.
BEGIN;

-- ===== Positions =====
-- Inhouse: Chief, SPV  (Staff no longer used)
UPDATE ms_department_position SET position_name='SPV', sort_no=2, status='A', updated_at=now(), updated_by='system'
 WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Inhouse' AND position_name IN ('Supervisor','SPV');
UPDATE ms_department_position SET status='I', updated_at=now(), updated_by='system'
 WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Inhouse' AND position_name='Staff';

-- Outsource: CPM, SPV, Admin, IT, Attendant, CRO/Kasir  (Staff no longer used)
UPDATE ms_department_position SET position_name='CPM', sort_no=1, status='A', updated_at=now(), updated_by='system'
 WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND position_name IN ('Carpark Manager','CPM');
UPDATE ms_department_position SET position_name='SPV', sort_no=2, status='A', updated_at=now(), updated_by='system'
 WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND position_name IN ('Supervisor','SPV');
UPDATE ms_department_position SET sort_no=3, status='A', updated_at=now(), updated_by='system'
 WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND position_name='Admin';
UPDATE ms_department_position SET sort_no=4, status='A', updated_at=now(), updated_by='system'
 WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND position_name='IT';
UPDATE ms_department_position SET status='I', updated_at=now(), updated_by='system'
 WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND position_name='Staff';
INSERT INTO ms_department_position (cpny_id, department_id, emp_type, position_name, sort_no, status, created_by, created_at)
SELECT 'GPS','CARPARK','Outsource', v.n, v.s, 'A', 'system', now()
FROM (VALUES ('Attendant',5), ('CRO/Kasir',6)) v(n,s)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_position p WHERE p.cpny_id='GPS' AND p.department_id='CARPARK' AND p.emp_type='Outsource' AND p.position_name=v.n);

-- ===== Shifts =====
-- Inhouse: Md 2 = 12.00 - 20.00 (Shift 1, Shift 2, Md 1 already match)
UPDATE ms_department_shift SET time_from='12:00', time_to='20:00', updated_at=now(), updated_by='system'
 WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Inhouse' AND shift_name='Md 2';

-- Outsource: names Shift 1/2/3, Md 1, Md 2 (hours already match)
UPDATE ms_department_shift SET shift_name='Shift 1', updated_at=now(), updated_by='system' WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND shift_name='SHIFT 1';
UPDATE ms_department_shift SET shift_name='Shift 2', updated_at=now(), updated_by='system' WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND shift_name='SHIFT 2';
UPDATE ms_department_shift SET shift_name='Shift 3', updated_at=now(), updated_by='system' WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND shift_name='SHIFT 3';
UPDATE ms_department_shift SET shift_name='Md 1', time_from='10:00', time_to='18:00', updated_at=now(), updated_by='system' WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND shift_name='SHIFT MD 1';
UPDATE ms_department_shift SET shift_name='Md 2', time_from='12:00', time_to='20:00', updated_at=now(), updated_by='system' WHERE cpny_id='GPS' AND department_id='CARPARK' AND emp_type='Outsource' AND shift_name='SHIFT MD 2';

COMMIT;
