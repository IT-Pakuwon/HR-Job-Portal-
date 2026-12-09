-- AW (Gandaria City) Car Park: positions + shifts (db_das_test / pgsql5). Idempotent.
-- Anything else on AW Car Park is switched off, never deleted, so old reports keep their labels.

-- ===== Positions =====
UPDATE ms_department_position p
SET status = 'I', updated_by = 'system', updated_at = now()
WHERE p.cpny_id = 'AW' AND p.department_id = 'CARPARK' AND p.status <> 'I'
  AND NOT EXISTS (SELECT 1 FROM (VALUES
        ('Inhouse', 'SPV'), ('Inhouse', 'Chief'),
        ('Outsource', 'CPM'), ('Outsource', 'SPV'), ('Outsource', 'Admin'), ('Outsource', 'IT'), ('Outsource', 'Attendant'), ('Outsource', 'CRO/Kasir')
      ) v(e, n) WHERE v.e = p.emp_type AND v.n = p.position_name);

UPDATE ms_department_position p
SET status = 'A', sort_no = v.s, updated_by = 'system', updated_at = now()
FROM (VALUES
        ('Inhouse', 'SPV', 1), ('Inhouse', 'Chief', 2),
        ('Outsource', 'CPM', 1), ('Outsource', 'SPV', 2), ('Outsource', 'Admin', 3), ('Outsource', 'IT', 4), ('Outsource', 'Attendant', 5), ('Outsource', 'CRO/Kasir', 6)
     ) v(e, n, s)
WHERE p.cpny_id = 'AW' AND p.department_id = 'CARPARK' AND p.emp_type = v.e AND p.position_name = v.n;

INSERT INTO ms_department_position (cpny_id, department_id, emp_type, position_name, sort_no, status, created_by, created_at)
SELECT 'AW', 'CARPARK', v.e, v.n, v.s, 'A', 'system', now()
FROM (VALUES
        ('Inhouse', 'SPV', 1), ('Inhouse', 'Chief', 2),
        ('Outsource', 'CPM', 1), ('Outsource', 'SPV', 2), ('Outsource', 'Admin', 3), ('Outsource', 'IT', 4), ('Outsource', 'Attendant', 5), ('Outsource', 'CRO/Kasir', 6)
     ) v(e, n, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_position x WHERE x.cpny_id = 'AW' AND x.department_id = 'CARPARK' AND x.emp_type = v.e AND x.position_name = v.n);

-- ===== Shifts =====
UPDATE ms_department_shift p
SET status = 'I', updated_by = 'system', updated_at = now()
WHERE p.cpny_id = 'AW' AND p.department_id = 'CARPARK' AND p.status <> 'I'
  AND NOT EXISTS (SELECT 1 FROM (VALUES
        ('Inhouse', 'Md 1'), ('Inhouse', 'Md 2'), ('Inhouse', 'Md 3'),
        ('Outsource', 'Shift 1'), ('Outsource', 'Shift 2'), ('Outsource', 'Shift 3'), ('Outsource', 'Md 1'), ('Outsource', 'Md 2'), ('Outsource', 'Md 3')
      ) v(e, n) WHERE v.e = p.emp_type AND v.n = p.shift_name);

UPDATE ms_department_shift p
SET status = 'A', is_off = false, time_from = v.f::time, time_to = v.t::time, sort_no = v.s, updated_by = 'system', updated_at = now()
FROM (VALUES
        ('Inhouse', 'Md 1', '07:00', '15:00', 1), ('Inhouse', 'Md 2', '09:00', '18:00', 2), ('Inhouse', 'Md 3', '15:00', '23:00', 3),
        ('Outsource', 'Shift 1', '07:00', '15:00', 1), ('Outsource', 'Shift 2', '15:00', '23:00', 2), ('Outsource', 'Shift 3', '23:00', '07:00', 3),
        ('Outsource', 'Md 1', '10:00', '18:00', 4), ('Outsource', 'Md 2', '11:00', '19:00', 5), ('Outsource', 'Md 3', '12:00', '20:00', 6)
     ) v(e, n, f, t, s)
WHERE p.cpny_id = 'AW' AND p.department_id = 'CARPARK' AND p.emp_type = v.e AND p.shift_name = v.n;

INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, status, created_by, created_at)
SELECT 'AW', 'CARPARK', v.e, v.n, v.f::time, v.t::time, false, v.s, 'A', 'system', now()
FROM (VALUES
        ('Inhouse', 'Md 1', '07:00', '15:00', 1), ('Inhouse', 'Md 2', '09:00', '18:00', 2), ('Inhouse', 'Md 3', '15:00', '23:00', 3),
        ('Outsource', 'Shift 1', '07:00', '15:00', 1), ('Outsource', 'Shift 2', '15:00', '23:00', 2), ('Outsource', 'Shift 3', '23:00', '07:00', 3),
        ('Outsource', 'Md 1', '10:00', '18:00', 4), ('Outsource', 'Md 2', '11:00', '19:00', 5), ('Outsource', 'Md 3', '12:00', '20:00', 6)
     ) v(e, n, f, t, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_shift x WHERE x.cpny_id = 'AW' AND x.department_id = 'CARPARK' AND x.emp_type = v.e AND x.shift_name = v.n);
