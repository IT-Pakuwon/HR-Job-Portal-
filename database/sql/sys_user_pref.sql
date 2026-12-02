-- =====================================================================
-- Per-user display preferences (Profile page)
-- Run against the PGSQL2 connection (the database that holds ms_user).
-- One row per setting; no row = the default. Safe to run more than once.
--   theme_color : sky (default), teal, indigo, purple, rose, slate
--   font_size   : default, large, xlarge
--   notif_panel : default, right
-- =====================================================================
CREATE TABLE IF NOT EXISTS sys_user_pref (
    username    VARCHAR(100) NOT NULL,
    pref_key    VARCHAR(50)  NOT NULL,
    pref_value  VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP    NULL,
    updated_at  TIMESTAMP    NULL,
    PRIMARY KEY (username, pref_key)
);

-- Carry over notification panel choices saved in the old ms_user.notif_panel column.
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM information_schema.columns
               WHERE table_schema = current_schema() AND table_name = 'ms_user' AND column_name = 'notif_panel') THEN
        INSERT INTO sys_user_pref (username, pref_key, pref_value, created_at, updated_at)
        SELECT username, 'notif_panel', notif_panel, now(), now()
        FROM ms_user
        WHERE notif_panel = 'right' AND username IS NOT NULL
        ON CONFLICT (username, pref_key) DO NOTHING;
    END IF;
END $$;
