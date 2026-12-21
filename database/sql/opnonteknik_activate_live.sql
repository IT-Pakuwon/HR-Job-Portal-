-- Go-live for Operation Non Teknik on live IAM (db_iamsystem): activate the application and its menus
-- (OPNONTEK, OPNTMASTER, OPNTDAILY, OPNTDAILYHK). Screens, role menus, access rights and roles are already 'A'. Idempotent.
UPDATE sys_application SET status = 'A', updated_by = 'system', updated_at = now() WHERE application_id = 'OPNONTEKAPP' AND status <> 'A';
UPDATE sys_menu SET status = 'A', updated_by = 'system', updated_at = now() WHERE application_id = 'OPNONTEKAPP' AND status <> 'A';
