-- Daily Parking > AW (Gandaria City) > Outsource: Valet group (db_opsys / pgsql7). Idempotent: safe to run again.
-- Sits inside Outsource, so it uses the Outsource shifts. The Group column on Master Setup > Position shows it as a sub-heading.
INSERT INTO ms_department_position (cpny_id, department_id, emp_type, group_name, position_name, sort_no, status, created_by, created_at)
SELECT 'AW', 'CARPARK', 'Outsource', v.g, v.n, v.s, 'A', 'system', now()
FROM (VALUES
    ('Valet', 'SPV', 7), ('Valet', 'Leader', 8), ('Valet', 'Driver', 9)
) AS v(g, n, s)
WHERE NOT EXISTS (SELECT 1 FROM ms_department_position p
                  WHERE p.cpny_id = 'AW' AND p.department_id = 'CARPARK' AND p.emp_type = 'Outsource' AND p.group_name = v.g AND p.position_name = v.n);
