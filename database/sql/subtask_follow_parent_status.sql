-- Subtasks must sit in their parent's status column.
-- Run on LIVE db_das (not yet run anywhere). Preview first, then update.

-- 1) Preview: subtasks whose status differs from their parent (Team tasks)
SELECT c.task_id, c.task_name, c.status_id AS sub_status, p.task_id AS parent_id, p.status_id AS parent_status
FROM tr_team_task c JOIN tr_team_task p ON p.task_id = c.parent_task_id
WHERE c.status = 'A' AND c.status_id <> p.status_id;

-- 2) Preview: same for Project tasks
SELECT c.task_id, c.task_name, c.status_id AS sub_status, p.task_id AS parent_id, p.status_id AS parent_status
FROM tr_project_task c JOIN tr_project_task p ON p.task_id = c.parent_task_id
WHERE c.status = 'A' AND c.status_id <> p.status_id;

-- 3) Fix just "Survey Lapangan" (Team task)
UPDATE tr_team_task c SET status_id = p.status_id
FROM tr_team_task p
WHERE p.task_id = c.parent_task_id AND c.task_name = 'Survey Lapangan' AND c.status = 'A';

-- 4) Fix every Team subtask (parents first: level 2, then checklist items)
UPDATE tr_team_task c SET status_id = p.status_id
FROM tr_team_task p
WHERE c.parent_task_id = p.task_id AND c.status = 'A' AND c.status_id <> p.status_id;
UPDATE tr_team_task c SET status_id = p.status_id
FROM tr_team_task p
WHERE c.parent_task_id = p.task_id AND c.status = 'A' AND c.status_id <> p.status_id;

-- 5) Fix every Project subtask
UPDATE tr_project_task c SET status_id = p.status_id
FROM tr_project_task p
WHERE c.parent_task_id = p.task_id AND c.status = 'A' AND c.status_id <> p.status_id;
UPDATE tr_project_task c SET status_id = p.status_id
FROM tr_project_task p
WHERE c.parent_task_id = p.task_id AND c.status = 'A' AND c.status_id <> p.status_id;
