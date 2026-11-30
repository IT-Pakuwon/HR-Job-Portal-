-- =====================================================================
-- Per-user screen preferences (Profile page)
-- Run against the PGSQL2 connection (same database as ms_user).
-- No row = defaults.
-- =====================================================================
CREATE TABLE IF NOT EXISTS sys_user_ui_pref (
    username    VARCHAR(100) PRIMARY KEY,
    notif_panel VARCHAR(10)  NOT NULL DEFAULT 'default', -- 'default' (under the bell) | 'right' (drawer from the right)
    created_at  TIMESTAMP    NULL,
    updated_at  TIMESTAMP    NULL
);
