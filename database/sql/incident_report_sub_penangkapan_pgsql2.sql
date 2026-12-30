-- Incident Report (TIR): sub category "Penangkapan" on every active Security category. Run on PGSQL2. Idempotent.
INSERT INTO ms_category (doctype, categoryid, category_name, groups, type, status, created_by, created_at)
SELECT 'TIR', 'TIRSUB' || lpad((m.last_no + row_number() OVER (ORDER BY c.categoryid))::text, 4, '0'), 'Penangkapan', c.categoryid,
       'Incident_subreport', 'A', 'system', now()
FROM ms_category c
CROSS JOIN (SELECT coalesce(max(substr(categoryid, 7)::int), 0) AS last_no FROM ms_category
            WHERE type = 'Incident_subreport' AND categoryid ~ '^TIRSUB[0-9]+$') m
WHERE c.type = 'Incident_report' AND c.groups = 'SECURITY' AND c.status = 'A' AND c.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM ms_category s WHERE s.type = 'Incident_subreport' AND s.groups = c.categoryid
                  AND lower(s.category_name) = 'penangkapan' AND s.deleted_at IS NULL);
