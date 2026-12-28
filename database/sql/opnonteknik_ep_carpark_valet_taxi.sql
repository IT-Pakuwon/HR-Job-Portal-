-- Daily Parking > EP > Outsource: Valet and Taxi groups (db_opsys / pgsql7). Idempotent: safe to run again.
-- They sit inside Outsource, so they use the Outsource shifts. The Group column on Master Setup > Position shows them as a sub-heading.
INSERT INTO ms_department_position (cpny_id, department_id, emp_type, group_name, position_name, sort_no, status, created_by, created_at)
SELECT 'EP', 'CARPARK', 'Outsource', v.g, v.n, v.s, 'A', 'system', now()
FROM (VALUES
    ('Valet', 'SPV', 6), ('Valet', 'Leader', 7), ('Valet', 'Driver', 8), ('Valet', 'Kasir', 9), ('Valet', 'Attendant', 10),
    ('Taxi',  'Staff', 11)
) AS v(g, n, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_position p
                  WHERE p.cpny_id = 'EP' AND p.department_id = 'CARPARK' AND p.emp_type = 'Outsource' AND p.group_name = v.g AND p.position_name = v.n);
