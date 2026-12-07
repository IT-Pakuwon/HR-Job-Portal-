-- =====================================================================
-- How each participant will attend a training date.
-- OFFLINE schedule -> OFFLINE, ONLINE schedule -> ONLINE (set by the server).
-- HYBRID schedule  -> the registrant picks OFFLINE or ONLINE per participant
--                     so HR knows who joins in the room vs. over Zoom.
-- Existing rows stay NULL (registered before this existed).
-- Run on pgsql5 (db_das_test first, then db_das before deploy).
-- =====================================================================

ALTER TABLE tr_lnd_training_registration
    ADD COLUMN IF NOT EXISTS attendance_mode varchar(10);
