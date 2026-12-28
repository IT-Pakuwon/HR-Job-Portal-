-- ADMINACCESS: only role that sees Operation Non Teknik > Master Setup (OPNTMASTER). Idempotent. db_iamsystem.
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ADMINACCESS', 'Admin Access (Master Setup)', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'ADMINACCESS');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ADMINACCESS', 'OPNTMASTER', 'OPNONTEK', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ADMINACCESS' AND menu_id = 'OPNTMASTER' AND status = 'A');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ADMINACCESS', 'OPNTMASTER', 'OPNONTEKAPP', a.n, true, NULL, 'A', 'system', now()
FROM (VALUES ('VIEW'), ('CREATE'), ('EDIT'), ('DELETE')) a(n)
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right r WHERE r.role_id = 'ADMINACCESS' AND r.screen_id = 'OPNTMASTER' AND r.access_name = a.n AND r.status = 'A');

-- Master Setup no longer belongs to OPRNONTEKACCESS.
UPDATE sys_role_menu SET status = 'X', updated_by = 'system', updated_at = now() WHERE role_id = 'OPRNONTEKACCESS' AND menu_id = 'OPNTMASTER';
UPDATE sys_access_right SET status = 'X', updated_by = 'system', updated_at = now() WHERE role_id = 'OPRNONTEKACCESS' AND screen_id = 'OPNTMASTER';

-- Users that are admin (literal "admin" token in ms_user.user_role; not adminsby only).
INSERT INTO sys_user_role (username, role_id, status, created_by, created_at)
SELECT u.username, 'ADMINACCESS', 'A', 'system', now()
FROM ms_user u
WHERE u.deleted_at IS NULL AND 'admin' = ANY (string_to_array(replace(lower(u.user_role), ' ', ''), ','))
AND NOT EXISTS (SELECT 1 FROM sys_user_role r WHERE r.username = u.username AND r.role_id = 'ADMINACCESS' AND r.status = 'A' AND r.deleted_at IS NULL);
DELETE FROM sys_role_menu WHERE role_id = 'OPRNONTEKACCESS' AND menu_id = 'OPNTMASTER';
DELETE FROM sys_access_right WHERE role_id = 'OPRNONTEKACCESS' AND screen_id = 'OPNTMASTER';
