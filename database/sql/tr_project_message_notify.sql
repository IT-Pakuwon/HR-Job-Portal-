-- =====================================================================
-- Each user's notification setting per Project module chat thread, set
-- from the bell button on the chat (Task Management).
--
-- doctype / refnbr: same as tr_project_message (PRJ, TEAM, TSK, TTK).
-- level: 'all' (default, same as having no row), 'mentions', 'mute'.
-- notify_after_id: messages up to this id don't notify. Set when a chat
-- is turned back up, so what arrived while it was quiet isn't replayed.
--
-- Run against the PGSQL5 connection (db_das). Until it exists every chat
-- stays on 'all' and saving a setting reports that it isn't available.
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
