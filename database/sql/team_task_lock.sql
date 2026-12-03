-- =====================================================================
-- Private Team Tasks — same as project_task_lock.sql, for tr_team_task:
-- a locked Team Task (and its whole subtree) can only be opened by the
-- people assigned to it. See App\Models\Concerns\LocksSubtree and
-- TeamTaskController::toggleLock().
--
-- Run against the PGSQL5 connection (db_das) BEFORE deploying the code
-- that reads it.
-- =====================================================================

ALTER TABLE tr_team_task ADD COLUMN IF NOT EXISTS is_locked boolean NOT NULL DEFAULT false;
ALTER TABLE tr_team_task ADD COLUMN IF NOT EXISTS locked_by varchar(50);
ALTER TABLE tr_team_task ADD COLUMN IF NOT EXISTS locked_at timestamp;
