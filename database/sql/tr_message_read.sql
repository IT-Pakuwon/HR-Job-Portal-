-- =====================================================================
-- Comments a user has already read in My Activity > Messages > From Others
-- (comments other people wrote on documents the user created).
-- Only unread ones are listed; clicking one (or "Mark all read") adds a row.
--
-- Run against the PGSQL2 connection (same DB as tr_message).
-- Until it exists the list simply shows every comment, as before.
-- =====================================================================

CREATE TABLE IF NOT EXISTS tr_message_read (
    id          BIGSERIAL PRIMARY KEY,
    username    VARCHAR(50) NOT NULL,
    message_id  BIGINT      NOT NULL,
    read_at     TIMESTAMP WITHOUT TIME ZONE DEFAULT now(),
    CONSTRAINT uq_tr_message_read UNIQUE (username, message_id)
);
