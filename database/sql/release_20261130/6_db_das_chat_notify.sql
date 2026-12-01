-- =====================================================================
-- 6 : LIVE Project database  (PostgreSQL, database: db_das)
-- Chat notification setting. Safe to re-run. It has NOT been run.
-- =====================================================================
CREATE TABLE IF NOT EXISTS tr_project_message_notify (
    id               BIGSERIAL PRIMARY KEY,
    username         VARCHAR(50)  NOT NULL,
    doctype          VARCHAR(10)  NOT NULL,
    refnbr           VARCHAR(20)  NOT NULL,
    level            VARCHAR(10)  NOT NULL DEFAULT 'all',
    notify_after_id  BIGINT       NOT NULL DEFAULT 0,
    updated_at       TIMESTAMP WITHOUT TIME ZONE,
    CONSTRAINT uq_tr_project_message_notify UNIQUE (username, doctype, refnbr),
    CONSTRAINT ck_tr_project_message_notify_level CHECK (level IN ('all', 'mentions', 'mute'))
);
