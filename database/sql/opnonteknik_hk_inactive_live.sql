-- Keep Daily Housekeeping inactive on live IAM (db_iamsystem) until its shifts are synced. Idempotent.
UPDATE sys_menu SET status = 'X', updated_by = 'system', updated_at = now() WHERE menu_id = 'OPNTDAILYHK' AND application_id = 'OPNONTEKAPP' AND status <> 'X';
