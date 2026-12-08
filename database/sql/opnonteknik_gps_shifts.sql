-- GPS (Car Park): shifts (db_das_test / pgsql5). Idempotent.
-- Any other GPS shift (e.g. the standard Off) is switched off, never deleted, so old reports keep their labels.

UPDATE ms_department_shift p
SET status = 'I', updated_by = 'system', updated_at = now()
WHERE p.cpny_id = 'GPS' AND p.department_id = 'CARPARK' AND p.status <> 'I'
  AND NOT EXISTS (SELECT 1 FROM (VALUES
        ('Inhouse', 'Shift 1'), ('Inhouse', 'Shift 2'), ('Inhouse', 'Md 1'), ('Inhouse', 'Md 2'),
        ('Outsource', 'Shift 1'), ('Outsource', 'Shift 2'), ('Outsource', 'Shift 3'), ('Outsource', 'Md 1'), ('Outsource', 'Md 2'),
        ('Outsource', 'Md (Admin)'), ('Outsource', 'Md (CPM)'), ('Outsource', 'SPV'), ('Outsource', 'IT 1'), ('Outsource', 'IT 2')
      ) v(e, n) WHERE v.e = p.emp_type AND v.n = p.shift_name);

-- existing shifts are re-activated with the new hours and order, the rest are inserted
UPDATE ms_department_shift p
SET status = 'A', is_off = false, time_from = v.f::time, time_to = v.t::time, sort_no = v.s, updated_by = 'system', updated_at = now()
FROM (VALUES
        ('Inhouse', 'Shift 1', '07:00', '15:00', 1), ('Inhouse', 'Shift 2', '15:00', '23:00', 2), ('Inhouse', 'Md 1', '09:00', '18:00', 3), ('Inhouse', 'Md 2', '12:00', '18:00', 4),
        ('Outsource', 'Shift 1', '07:00', '15:00', 1), ('Outsource', 'Shift 2', '15:00', '23:00', 2), ('Outsource', 'Shift 3', '23:00', '07:00', 3),
        ('Outsource', 'Md 1', '10:00', '18:00', 4), ('Outsource', 'Md 2', '12:00', '20:00', 5),
        ('Outsource', 'Md (Admin)', '07:00', '15:00', 6), ('Outsource', 'Md (CPM)', '10:00', '18:00', 7), ('Outsource', 'SPV', '15:00', '23:00', 8),
        ('Outsource', 'IT 1', '10:00', '18:00', 9), ('Outsource', 'IT 2', '15:00', '23:00', 10)
     ) v(e, n, f, t, s)
WHERE p.cpny_id = 'GPS' AND p.department_id = 'CARPARK' AND p.emp_type = v.e AND p.shift_name = v.n;

INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, status, created_by, created_at)
SELECT 'GPS', 'CARPARK', v.e, v.n, v.f::time, v.t::time, false, v.s, 'A', 'system', now()
FROM (VALUES
        ('Inhouse', 'Shift 1', '07:00', '15:00', 1), ('Inhouse', 'Shift 2', '15:00', '23:00', 2), ('Inhouse', 'Md 1', '09:00', '18:00', 3), ('Inhouse', 'Md 2', '12:00', '18:00', 4),
        ('Outsource', 'Shift 1', '07:00', '15:00', 1), ('Outsource', 'Shift 2', '15:00', '23:00', 2), ('Outsource', 'Shift 3', '23:00', '07:00', 3),
        ('Outsource', 'Md 1', '10:00', '18:00', 4), ('Outsource', 'Md 2', '12:00', '20:00', 5),
        ('Outsource', 'Md (Admin)', '07:00', '15:00', 6), ('Outsource', 'Md (CPM)', '10:00', '18:00', 7), ('Outsource', 'SPV', '15:00', '23:00', 8),
        ('Outsource', 'IT 1', '10:00', '18:00', 9), ('Outsource', 'IT 2', '15:00', '23:00', 10)
     ) v(e, n, f, t, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_shift x WHERE x.cpny_id = 'GPS' AND x.department_id = 'CARPARK' AND x.emp_type = v.e AND x.shift_name = v.n);
