-- Performance Appraisal: database for Laravel connection pgsql2 (IAM).
-- Run each statement in autocommit mode, outside BEGIN/COMMIT and without
-- a SQL client option that wraps the entire script in one transaction.
-- CONCURRENTLY avoids blocking ordinary writes but takes longer and still
-- needs brief locks. IF NOT EXISTS checks the index NAME, not its definition.
-- An interrupted concurrent build can leave an INVALID index with the same
-- name; IF NOT EXISTS will not repair it. Check validity after running:
-- SELECT c.relname AS index_name, i.indisvalid, i.indisready
-- FROM pg_index i JOIN pg_class c ON c.oid = i.indexrelid
-- JOIN pg_namespace n ON n.oid = c.relnamespace
-- WHERE n.nspname = 'public' AND c.relname LIKE 'idx_perf_%'
-- ORDER BY c.relname;
-- Review existing indexes with the query below before applying to production.
-- SELECT tablename, indexname, indexdef FROM pg_indexes
-- WHERE schemaname = 'public' AND tablename IN
-- ('ms_user','ms_hr_approval','ms_autonbr','tr_approval','tr_attachment',
--  'tr_message','mekari_employee_employment_stagings') ORDER BY tablename,indexname;

-- Username already has a unique index in the inspected environment.
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_ms_user_npk
    ON public.ms_user (npk);

-- Lookup employee approvals and find employees managed by the logged-in user.
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_hr_approval_employee_status
    ON public.ms_hr_approval (employee_id, status);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_hr_approval_line1
    ON public.ms_hr_approval (approval_line1);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_hr_approval_line2
    ON public.ms_hr_approval (approval_line2);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_hr_approval_line3
    ON public.ms_hr_approval (approval_line3);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_hr_approval_line4
    ON public.ms_hr_approval (approval_line4);

-- Annual PLN and PM counter lookup and document approval timeline.
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_autonbr_doctype_year_status
    ON public.ms_autonbr (doctype, year, status);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_approval_ref_type_level
    ON public.tr_approval (refnbr, aprv_doctype, aprv_leveling, id);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_attachment_ref_type_status_id
    ON public.tr_attachment (refnbr, doctype, status, id);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_message_ref_type_status_id
    ON public.tr_message (refnbr, doctype, status, id);

-- view_users_talenta is a view: index its employment staging table, not the view.
-- This follows the view's PARTITION BY employee_id, company_id and ordering.
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_mekari_employment_latest
    ON public.mekari_employee_employment_stagings (employee_id, company_id, updated_at DESC, id DESC);

-- Run individually after indexes are built, to refresh planner statistics.
ANALYZE public.ms_user;
ANALYZE public.ms_hr_approval;
ANALYZE public.ms_autonbr;
ANALYZE public.tr_approval;
ANALYZE public.tr_attachment;
ANALYZE public.tr_message;
ANALYZE public.mekari_employee_employment_stagings;
