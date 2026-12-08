-- PSA (Plaza Blok M, Car Park): Man Power levels (db_das_test / pgsql5). Idempotent.
--   Inhouse   : SPV, Chief
--   Outsource : CPM, SPV, Admin, IT, Attendant, CRO/Kasir
-- The standard PSA positions not in this list are switched off, never deleted, so old reports keep their labels.

UPDATE ms_department_position p
SET status = 'I', updated_by = 'system', updated_at = now()
WHERE p.cpny_id = 'PSA' AND p.department_id = 'CARPARK' AND p.status <> 'I'
  AND NOT EXISTS (SELECT 1 FROM (VALUES
        ('Inhouse', 'SPV'), ('Inhouse', 'Chief'),
        ('Outsource', 'CPM'), ('Outsource', 'SPV'), ('Outsource', 'Admin'), ('Outsource', 'IT'), ('Outsource', 'Attendant'), ('Outsource', 'CRO/Kasir')
      ) v(e, n) WHERE v.e = p.emp_type AND v.n = p.position_name);

-- positions that already exist (e.g. Outsource Admin / IT / Supervisor) are renamed or re-activated, the rest are inserted
UPDATE ms_department_position p
SET status = 'A', sort_no = v.s, updated_by = 'system', updated_at = now()
FROM (VALUES
        ('Inhouse', 'SPV', 1), ('Inhouse', 'Chief', 2),
        ('Outsource', 'CPM', 1), ('Outsource', 'SPV', 2), ('Outsource', 'Admin', 3), ('Outsource', 'IT', 4), ('Outsource', 'Attendant', 5), ('Outsource', 'CRO/Kasir', 6)
     ) v(e, n, s)
WHERE p.cpny_id = 'PSA' AND p.department_id = 'CARPARK' AND p.emp_type = v.e AND p.position_name = v.n;

INSERT INTO ms_department_position (cpny_id, department_id, emp_type, position_name, sort_no, status, created_by, created_at)
SELECT 'PSA', 'CARPARK', v.e, v.n, v.s, 'A', 'system', now()
FROM (VALUES
        ('Inhouse', 'SPV', 1), ('Inhouse', 'Chief', 2),
        ('Outsource', 'CPM', 1), ('Outsource', 'SPV', 2), ('Outsource', 'Admin', 3), ('Outsource', 'IT', 4), ('Outsource', 'Attendant', 5), ('Outsource', 'CRO/Kasir', 6)
     ) v(e, n, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_position x WHERE x.cpny_id = 'PSA' AND x.department_id = 'CARPARK' AND x.emp_type = v.e AND x.position_name = v.n);
