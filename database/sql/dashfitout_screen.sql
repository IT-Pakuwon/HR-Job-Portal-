-- =====================================================================
-- DASHFITOUT — "Fit Out Dashboard" multidashboard homepage option
-- (Waiting Approval, Approval History, Reminder Report; Waiting Evaluation
-- Vendor and My Activity are added to every dashboard for users who may).
-- Run against the PGSQL2 connection (sys_* tables). Idempotent.
-- Appears in Users > "Homepage Dashboard".
-- =====================================================================
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'DASHFITOUT', 'Fit Out Dashboard', 'DASHBOARD', 'A', 'system', now()
WHERE NOT EXISTS (
    SELECT 1 FROM sys_screen WHERE screen_id = 'DASHFITOUT' AND application_id = 'DASHBOARD'
);
