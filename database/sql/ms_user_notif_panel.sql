-- =====================================================================
-- Notification panel choice (Profile page)
-- Run against the PGSQL2 connection (the database that holds ms_user).
-- 'default' = list under the bell, 'right' = drawer from the right.
-- =====================================================================
ALTER TABLE ms_user
    ADD COLUMN IF NOT EXISTS notif_panel VARCHAR(10) NOT NULL DEFAULT 'default';
