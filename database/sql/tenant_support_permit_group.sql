-- =====================================================================
-- Tenancy Support — group SIK / SIKMB / SIA Request under one menu
-- Run against the PGSQL2 connection (sys_* tables). Idempotent.
--
--   TENANTSUPPORT "Tenancy Support"
--     └─ TSPERMIT "TR Permit Request"        <- new group (no route/screen)
--          ├─ TSSIKREQUEST   "SIK Request"
--          ├─ TSSIKMBREQUEST "SIKMB Request"
--          └─ TSSIAREQUEST   "SIA Request"
--
-- Screens and access rights are unchanged. The group needs no
-- sys_role_menu row: it shows when the user can see one of its children.
-- =====================================================================
BEGIN;

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSPERMIT', 'TENANTSUPPORT', 'TR Permit Request', NULL, m.menu_icon, 2, NULL, 'TENANTSUPPORTAPP', 'A', 'system', now()
FROM sys_menu m
WHERE m.menu_id = 'TSSIKREQUEST' AND m.application_id = 'TENANTSUPPORTAPP'
  AND NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSPERMIT');

UPDATE sys_menu
SET parent_menu_id = 'TSPERMIT',
    menu_sort_order = CASE menu_id WHEN 'TSSIKREQUEST' THEN 1 WHEN 'TSSIKMBREQUEST' THEN 2 ELSE 3 END,
    updated_by = 'system',
    updated_at = now()
WHERE application_id = 'TENANTSUPPORTAPP'
  AND menu_id IN ('TSSIKREQUEST', 'TSSIKMBREQUEST', 'TSSIAREQUEST')
  AND parent_menu_id IS DISTINCT FROM 'TSPERMIT';

UPDATE sys_role_menu
SET parent_menu_id = 'TSPERMIT'
WHERE menu_id IN ('TSSIKREQUEST', 'TSSIKMBREQUEST', 'TSSIAREQUEST')
  AND parent_menu_id IS DISTINCT FROM 'TSPERMIT';

-- ── Verification (expected: TSPERMIT + 3 children) ───────────────────
SELECT menu_id, parent_menu_id, menu_name, menu_sort_order, status
FROM sys_menu
WHERE menu_id = 'TSPERMIT' OR parent_menu_id = 'TSPERMIT'
ORDER BY parent_menu_id, menu_sort_order;

COMMIT;  -- change to ROLLBACK to dry-run

-- Renamed: "Permit Request" -> "TR Permit Request". Idempotent.
UPDATE sys_menu SET menu_name = 'TR Permit Request', updated_by = 'system', updated_at = now()
WHERE menu_id = 'TSPERMIT' AND application_id = 'TENANTSUPPORTAPP' AND menu_name IS DISTINCT FROM 'TR Permit Request';
