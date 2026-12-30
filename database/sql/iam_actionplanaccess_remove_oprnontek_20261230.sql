-- Take OPRNONTEKACCESS off graceiskandar and adrianusaditya (they keep ACTIONPLANACCESS). Soft delete. IAM DB. Idempotent.
UPDATE sys_user_role SET status = 'X', deleted_by = 'system', deleted_at = now()
WHERE username IN ('graceiskandar', 'adrianusaditya') AND role_id = 'OPRNONTEKACCESS' AND deleted_at IS NULL;
