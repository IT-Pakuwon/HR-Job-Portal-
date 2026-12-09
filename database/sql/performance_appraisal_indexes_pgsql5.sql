-- Performance Appraisal: database for Laravel connection pgsql5 (HR).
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
-- ('ms_hr_targetappraisal_hdr','ms_hr_targetappraisal_det','tr_hr_appraisal',
--  'tr_hr_performance','tr_hr_competency','tr_hr_development',
--  'ms_hr_competency','ms_hr_competency_joblevel',
--  'ms_hr_legend_competency_joblevel','ms_hr_periode') ORDER BY tablename,indexname;

-- Planning header, detail, and period lookup.
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_planning_template
    ON public.ms_hr_targetappraisal_hdr (template_id);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_planning_period_status_id
    ON public.ms_hr_targetappraisal_hdr (periode, status, id DESC);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_planning_detail_template_no_id
    ON public.ms_hr_targetappraisal_det (template_id, no, id);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_period_status_period
    ON public.ms_hr_periode (status, periode DESC);

-- Monitoring and Year-End detail, history, and candidate lists.
-- tr_hr_appraisal.docid already has a B-tree index in the inspected environment.
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_appraisal_period_id
    ON public.tr_hr_appraisal (periode, id DESC);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_appraisal_stage_name
    ON public.tr_hr_appraisal (status_yearendreview, status_monitoring, first_name);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_performance_docid_id
    ON public.tr_hr_performance (docid, id);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_competency_docid_id
    ON public.tr_hr_competency (docid, id);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_development_docid_revision_id
    ON public.tr_hr_development (docid, revisi, id);

-- Competency lookup by job level and join to competency legend.
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_competency_joblevel_lookup
    ON public.ms_hr_competency_joblevel (job_level, competency_id, "group", competency_level);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_competency_lookup
    ON public.ms_hr_competency (competency_id, "group", status, type);
CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_perf_legend_joblevel_lookup
    ON public.ms_hr_legend_competency_joblevel (competency_id, "group", competency_level);

-- The application's employee filter uses ? = ANY(regexp_split_to_array(...)).
-- A normal employee_id B-tree or a GIN array index does not directly accelerate
-- that predicate. Do not add a GIN expression index without first changing and
-- testing the query to use a supported GIN array operator such as @>.

ANALYZE public.ms_hr_targetappraisal_hdr;
ANALYZE public.ms_hr_targetappraisal_det;
ANALYZE public.ms_hr_periode;
ANALYZE public.tr_hr_appraisal;
ANALYZE public.tr_hr_performance;
ANALYZE public.tr_hr_competency;
ANALYZE public.tr_hr_development;
ANALYZE public.ms_hr_competency;
ANALYZE public.ms_hr_competency_joblevel;
ANALYZE public.ms_hr_legend_competency_joblevel;
