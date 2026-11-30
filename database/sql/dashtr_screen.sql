-- =====================================================================
-- DASHTR — "Dashboard Tenant Relation" multidashboard homepage option
-- (Waiting Approval, Approval History, Complaint Log, Upcoming Event,
-- Request On Progress).
-- Run against the PGSQL2 connection (sys_* tables). Idempotent.
-- Appears in Users > "Homepage Dashboard" (screens of application DASHBOARD
-- that MultiDashboardController::DASHBOARD_COMPONENTS knows about).
-- =====================================================================
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'DASHTR', 'Dashboard Tenant Relation', 'DASHBOARD', 'A', 'system', now()
WHERE NOT EXISTS (
    SELECT 1 FROM sys_screen WHERE screen_id = 'DASHTR' AND application_id = 'DASHBOARD'
);
