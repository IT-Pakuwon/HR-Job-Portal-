-- =====================================================================
-- Project Management -> user's own Google Calendar (one-way, app -> Google).
-- A user picks Task, Subtask or both on the By Calendar tab; the items
-- ASSIGNED to them (directly or via an assigned Team) that have a date
-- are pushed as all-day events. See App\Services\PmGoogleCalendarSync.
--
-- Run against the PGSQL5 connection (db_das). Done on db_das_test only.
-- =====================================================================

CREATE TABLE IF NOT EXISTS ms_user_pm_google_sync (
    username        varchar(50) PRIMARY KEY,
    sync_task       boolean   NOT NULL DEFAULT false,
    sync_subtask    boolean   NOT NULL DEFAULT false,
    last_synced_at  timestamp,
    last_error      text,
    created_at      timestamp NOT NULL DEFAULT now(),
    updated_at      timestamp NOT NULL DEFAULT now()
);

-- One row per (user, task) that currently has a Google event, so an edit
-- updates the same event and an un-assign / un-check removes it.
-- source: 'TSK' = tr_project_task, 'TTK' = tr_team_task (task_id can overlap).
CREATE TABLE IF NOT EXISTS tr_pm_google_event (
    id               bigserial PRIMARY KEY,
    username         varchar(50)  NOT NULL,
    source           varchar(3)   NOT NULL,
    task_id          varchar(20)  NOT NULL,
    google_event_id  varchar(255) NOT NULL,
    fingerprint      varchar(32),
    synced_at        timestamp    NOT NULL DEFAULT now(),
    CONSTRAINT uq_pm_google_event UNIQUE (username, source, task_id)
);
