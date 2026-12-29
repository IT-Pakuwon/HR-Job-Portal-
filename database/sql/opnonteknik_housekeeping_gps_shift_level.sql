-- Daily Housekeeping GPS: shifts + levels per Ghafur (HK) 2026-12-28. Idempotent. Old rows are switched off (status I), never deleted, so saved reports keep working.
-- Shift names carry no time (the form prints the time range under the name). Shifts have no group column, so Outsource lists every time slot used by Cleaning Mall / Parkir / Landscape / Pest Control.
-- Garbage Collection group is dropped (PMB is counted under Cleaning Mall staff). Cleaning Parkir is a new group.

UPDATE ms_department_shift SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'GPS' AND department_id = 'HOUSEKEEPING' AND is_off = false AND status <> 'I';
UPDATE ms_department_position SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'GPS' AND department_id = 'HOUSEKEEPING' AND status <> 'I';

CREATE TEMP TABLE _s (emp_type varchar, shift_name varchar, t_from time, t_to time, sort_no int) ON COMMIT DROP;
INSERT INTO _s VALUES
 ('Inhouse','Pagi 1','07:00','15:00',1),('Inhouse','Pagi 2','07:00','16:00',2),('Inhouse','Pagi 3','09:00','18:00',3),
 ('Inhouse','Middle 1','10:00','18:00',4),('Inhouse','Middle 2','11:00','20:00',5),('Inhouse','Middle 3','12:00','21:00',6),
 ('Inhouse','Siang 1','13:00','22:00',7),('Inhouse','Siang 2','14:00','23:00',8),
 ('Inhouse','Malam 1','16:00','01:00',9),('Inhouse','Malam 2','23:00','08:00',10),
 ('Outsource','Pagi 1','07:00','15:00',1),('Outsource','Middle 1','09:00','17:00',2),('Outsource','Middle 2','12:00','20:00',3),
 ('Outsource','Siang 1','15:00','23:00',4),('Outsource','Malam 1','23:00','07:00',5);

UPDATE ms_department_shift d SET status = 'A', time_from = s.t_from, time_to = s.t_to, sort_no = s.sort_no, updated_by = 'system', updated_at = now()
FROM _s s WHERE d.cpny_id = 'GPS' AND d.department_id = 'HOUSEKEEPING' AND d.emp_type = s.emp_type AND d.shift_name = s.shift_name;
INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, status, created_by, created_at)
SELECT 'GPS','HOUSEKEEPING', s.emp_type, s.shift_name, s.t_from, s.t_to, false, s.sort_no, 'A', 'system', now() FROM _s s
WHERE NOT EXISTS (SELECT 1 FROM ms_department_shift x WHERE x.cpny_id='GPS' AND x.department_id='HOUSEKEEPING' AND x.emp_type=s.emp_type AND x.shift_name=s.shift_name);
UPDATE ms_department_shift SET sort_no = 99 WHERE cpny_id='GPS' AND department_id='HOUSEKEEPING' AND is_off = true;

CREATE TEMP TABLE _p (emp_type varchar, group_name varchar, position_name varchar, sort_no int) ON COMMIT DROP;
INSERT INTO _p VALUES
 ('Inhouse','Housekeeping','Asst Chief',1),('Inhouse','Housekeeping','Supervisor',2),('Inhouse','Housekeeping','Staff',3),
 ('Outsource','Cleaning Mall','Chief',4),('Outsource','Cleaning Mall','Supervisor',5),('Outsource','Cleaning Mall','Team Leader',6),('Outsource','Cleaning Mall','Gondola',7),
 ('Outsource','Cleaning Mall','Administrasi',8),('Outsource','Cleaning Mall','Logistik',9),('Outsource','Cleaning Mall','CSO/Staff',10),
 ('Outsource','Cleaning Parkir','Team Leader',11),('Outsource','Cleaning Parkir','CSO/Staff',12),
 ('Outsource','Landscape','Supervisor',13),('Outsource','Landscape','Gardener',14),
 ('Outsource','Pest Control','Teknisi',15);

UPDATE ms_department_position d SET status = 'A', sort_no = p.sort_no, updated_by = 'system', updated_at = now()
FROM _p p WHERE d.cpny_id='GPS' AND d.department_id='HOUSEKEEPING' AND d.emp_type=p.emp_type AND COALESCE(d.group_name,'')=p.group_name AND d.position_name=p.position_name;
INSERT INTO ms_department_position (cpny_id, department_id, emp_type, group_name, position_name, sort_no, status, created_by, created_at)
SELECT 'GPS','HOUSEKEEPING', p.emp_type, p.group_name, p.position_name, p.sort_no, 'A', 'system', now() FROM _p p
WHERE NOT EXISTS (SELECT 1 FROM ms_department_position x WHERE x.cpny_id='GPS' AND x.department_id='HOUSEKEEPING' AND x.emp_type=p.emp_type AND COALESCE(x.group_name,'')=p.group_name AND x.position_name=p.position_name);
