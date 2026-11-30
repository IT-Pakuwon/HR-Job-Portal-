-- =====================================================================
-- Legal Lease — marker roles LEGALMANAGER and LEASINGACCESS
-- Run against the PGSQL2 connection (sys_* tables):
--   test : db_iamsystem_test2
--   live : db_iamsystem
-- Idempotent: guarded by NOT EXISTS, safe to re-run.
--
-- Both roles have no menus and no screen rights on purpose:
--   LEGALMANAGER   - sees all Legal Lease agreements (not only their own /
--                    the ones they are PIC on). Also assign LEGALAGREEMENT,
--                    otherwise the pages return 403.
--   LEASINGACCESS  - makes the user selectable as PIC Leasing. Add
--                    LEGALAGREEMENT only if the user must open the module.
-- This script does not assign roles to users (do that in User Role).
-- =====================================================================
BEGIN;

INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT v.role_id, v.role_name, 'A', 'system', now()
FROM (VALUES
    ('LEGALMANAGER',  'Access Legal Manager (View All Agreements)'),
    ('LEASINGACCESS', 'Access Leasing (PIC Leasing)')
) AS v(role_id, role_name)
WHERE NOT EXISTS (SELECT 1 FROM sys_role r WHERE r.role_id = v.role_id);

-- ── Verification (expected: 2 rows, status A) ────────────────────────
SELECT role_id, role_name, status
FROM sys_role
WHERE role_id IN ('LEGALMANAGER', 'LEASINGACCESS')
ORDER BY role_id;

COMMIT;  -- change to ROLLBACK to dry-run
