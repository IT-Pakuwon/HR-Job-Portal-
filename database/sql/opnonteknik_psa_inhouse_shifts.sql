-- PSA (Car Park, Inhouse): the only shifts are the four middle shifts below (db_das_test / pgsql5). Idempotent.
-- The standard Inhouse shifts (Shift 1/2/3, Middle, Off) of PSA are switched off, never deleted, so old reports keep their labels.

UPDATE ms_department_shift
SET status = 'I', updated_by = 'system', updated_at = now()
WHERE cpny_id = 'PSA' AND department_id = 'CARPARK' AND emp_type = 'Inhouse' AND status <> 'I'
  AND shift_name NOT IN ('Middle 1', 'Middle 2', 'Middle 3', 'Middle 4');

INSERT INTO ms_department_shift (cpny_id, department_id, emp_type, shift_name, time_from, time_to, is_off, sort_no, status, created_by, created_at)
SELECT 'PSA', 'CARPARK', 'Inhouse', v.n, v.f::time, v.t::time, false, v.s, 'A', 'system', now()
FROM (VALUES ('Middle 1', '09:00', '18:00', 1), ('Middle 2', '10:00', '19:00', 2), ('Middle 3', '11:00', '20:00', 3), ('Middle 4', '13:00', '21:00', 4)) v(n, f, t, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_shift x WHERE x.cpny_id = 'PSA' AND x.department_id = 'CARPARK' AND x.emp_type = 'Inhouse' AND x.shift_name = v.n);
