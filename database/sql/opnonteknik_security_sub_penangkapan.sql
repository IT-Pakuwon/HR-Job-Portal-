-- Daily Security: sub category "Penangkapan" on every active category, all companies (db_opsys / pgsql7). Idempotent.
UPDATE ms_department_category
SET sub_categories = concat_ws(', ', nullif(trim(sub_categories), ''), 'Penangkapan'), updated_by = 'system', updated_at = now()
WHERE department_id = 'SECURITY' AND status = 'A' AND coalesce(sub_categories, '') NOT ILIKE '%Penangkapan%';
