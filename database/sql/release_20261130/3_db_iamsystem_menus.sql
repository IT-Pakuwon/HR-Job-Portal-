-- =====================================================================
-- 3 of 3 : LIVE IAM database  (PostgreSQL: db_iamsystem) - menus and access
--
-- All new MENUS are added INACTIVE (status 'X'), so nothing shows in the
-- sidebar. Roles, screens, grants and access rights are active.
-- SWITCH A PART ON ONLY AFTER ITS CODE IS ON THE LIVE SERVER (see the end of
-- this file). A menu whose page does not exist can break every page for the
-- users who are granted it.
--
-- Each part is its own transaction and safe to re-run. No user is given a role.
-- Copied from db_iamsystem_test2 on 2026-11-30. NOT test-run.
-- =====================================================================


-- #####################################################################
-- PART A. Tenancy Support
-- #####################################################################
BEGIN;
SET LOCAL search_path TO public;
DO $$
BEGIN
    IF current_database() <> 'db_iamsystem' THEN
        RAISE EXCEPTION 'Connected to %, expected db_iamsystem', current_database();
    END IF;
END $$;

-- ---------------------------------------------------------------------
-- Application
-- ---------------------------------------------------------------------
INSERT INTO sys_application (application_id, application_name, status, created_by, created_at)
SELECT 'TENANTSUPPORTAPP', 'Tenancy Support APP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_application WHERE application_id = 'TENANTSUPPORTAPP');

-- ---------------------------------------------------------------------
-- Roles
-- ---------------------------------------------------------------------
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ACCESSCHECKERSEC', 'Access Checker Security', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'ACCESSCHECKERSEC');
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ACCESSCHECKERTS', 'Access Checker TR', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'ACCESSCHECKERTS');
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ACCESSFINTS', 'Access Finance Tenant Support', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'ACCESSFINTS');
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ACCESSTR', 'Access Tenant Relation', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'ACCESSTR');
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ACCESSTS', 'Access Tenancy Support', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'ACCESSTS');

-- ---------------------------------------------------------------------
-- Screens
-- ---------------------------------------------------------------------
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSCHECKER', 'Tenancy Support - Checker TS', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSCHECKER' AND application_id = 'TENANTSUPPORTAPP');
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSCOMPLAINT', 'Tenancy Support - Complaint Jobs', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSCOMPLAINT' AND application_id = 'TENANTSUPPORTAPP');
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSMASTERDATA', 'Tenancy Support - Master Data', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSMASTERDATA' AND application_id = 'TENANTSUPPORTAPP');
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSSIAREQUEST', 'Tenancy Support - SIA Request', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSSIAREQUEST' AND application_id = 'TENANTSUPPORTAPP');
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSSIKMBREQUEST', 'Tenancy Support - SIKMB Request', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSSIKMBREQUEST' AND application_id = 'TENANTSUPPORTAPP');
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSSIKREQUEST', 'Tenancy Support - SIK Request', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSSIKREQUEST' AND application_id = 'TENANTSUPPORTAPP');

-- ---------------------------------------------------------------------
-- Menus
-- ---------------------------------------------------------------------
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TENANTSUPPORT', NULL, 'Tenancy Support', NULL, NULL, 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z', 20, NULL, 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TENANTSUPPORT');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSMASTERDATA', 'TENANTSUPPORT', 'Master Data', 'tenantsupport.master', NULL, 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z', 1, 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSMASTERDATA');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSSIKREQUEST', 'TENANTSUPPORT', 'SIK Request', 'tenantsupport.sik', NULL, 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z', 2, 'TSSIKREQUEST', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSSIKREQUEST');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSSIKMBREQUEST', 'TENANTSUPPORT', 'SIKMB Request', 'tenantsupport.sikmb', NULL, 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z', 3, 'TSSIKMBREQUEST', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSSIKMBREQUEST');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSSIAREQUEST', 'TENANTSUPPORT', 'SIA Request', 'tenantsupport.sia', NULL, 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z', 4, 'TSSIAREQUEST', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSSIAREQUEST');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSCHECKER', 'TENANTSUPPORT', 'Checker TS', 'tenantsupport.checker', NULL, 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 5, 'TSCHECKER', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSCHECKER');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSCOMPLAINT', 'TENANTSUPPORT', 'Complaint Jobs', 'tenantsupport.complaint', NULL, 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z', 6, 'TSCOMPLAINT', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSCOMPLAINT');

-- ---------------------------------------------------------------------
-- Role menu grants
-- ---------------------------------------------------------------------
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSCHECKERSEC', 'TSCHECKER', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSCHECKERSEC' AND menu_id = 'TSCHECKER');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSCHECKERTS', 'TSCHECKER', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSCHECKERTS' AND menu_id = 'TSCHECKER');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFINTS', 'TSMASTERDATA', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFINTS' AND menu_id = 'TSMASTERDATA');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSCOMPLAINT', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSTR' AND menu_id = 'TSCOMPLAINT');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSMASTERDATA', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSTR' AND menu_id = 'TSMASTERDATA');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIAREQUEST', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSTS' AND menu_id = 'TSSIAREQUEST');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIKMBREQUEST', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSTS' AND menu_id = 'TSSIKMBREQUEST');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIKREQUEST', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSTS' AND menu_id = 'TSSIKREQUEST');

-- ---------------------------------------------------------------------
-- Screen access rights
-- ---------------------------------------------------------------------
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSCHECKERSEC', 'TSCHECKER', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSCHECKERSEC' AND screen_id = 'TSCHECKER' AND access_name = 'CREATE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSCHECKERSEC', 'TSCHECKER', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSCHECKERSEC' AND screen_id = 'TSCHECKER' AND access_name = 'DELETE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSCHECKERSEC', 'TSCHECKER', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSCHECKERSEC' AND screen_id = 'TSCHECKER' AND access_name = 'EDIT');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSCHECKERSEC', 'TSCHECKER', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSCHECKERSEC' AND screen_id = 'TSCHECKER' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSCHECKERTS', 'TSCHECKER', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSCHECKERTS' AND screen_id = 'TSCHECKER' AND access_name = 'CREATE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSCHECKERTS', 'TSCHECKER', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSCHECKERTS' AND screen_id = 'TSCHECKER' AND access_name = 'DELETE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSCHECKERTS', 'TSCHECKER', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSCHECKERTS' AND screen_id = 'TSCHECKER' AND access_name = 'EDIT');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSCHECKERTS', 'TSCHECKER', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSCHECKERTS' AND screen_id = 'TSCHECKER' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFINTS', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFINTS' AND screen_id = 'TSMASTERDATA' AND access_name = 'CREATE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFINTS', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFINTS' AND screen_id = 'TSMASTERDATA' AND access_name = 'DELETE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFINTS', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFINTS' AND screen_id = 'TSMASTERDATA' AND access_name = 'EDIT');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFINTS', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFINTS' AND screen_id = 'TSMASTERDATA' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSCOMPLAINT', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSCOMPLAINT' AND access_name = 'CREATE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSCOMPLAINT', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSCOMPLAINT' AND access_name = 'DELETE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSCOMPLAINT', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSCOMPLAINT' AND access_name = 'EDIT');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSCOMPLAINT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSCOMPLAINT' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSMASTERDATA' AND access_name = 'CREATE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSMASTERDATA' AND access_name = 'DELETE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSMASTERDATA' AND access_name = 'EDIT');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSMASTERDATA' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIAREQUEST', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIAREQUEST' AND access_name = 'CREATE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIAREQUEST', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIAREQUEST' AND access_name = 'DELETE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIAREQUEST', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIAREQUEST' AND access_name = 'EDIT');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIAREQUEST', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIAREQUEST' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIKMBREQUEST', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIKMBREQUEST' AND access_name = 'CREATE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIKMBREQUEST', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIKMBREQUEST' AND access_name = 'DELETE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIKMBREQUEST', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIKMBREQUEST' AND access_name = 'EDIT');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIKMBREQUEST', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIKMBREQUEST' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIKREQUEST', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIKREQUEST' AND access_name = 'CREATE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIKREQUEST', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIKREQUEST' AND access_name = 'DELETE');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIKREQUEST', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIKREQUEST' AND access_name = 'EDIT');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTS', 'TSSIKREQUEST', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTS' AND screen_id = 'TSSIKREQUEST' AND access_name = 'VIEW');

COMMIT;


-- #####################################################################
-- PART B. Data Hub (with OM and GM dashboard)
-- #####################################################################
BEGIN;
SET LOCAL search_path TO public;
DO $$
BEGIN
    IF current_database() <> 'db_iamsystem' THEN
        RAISE EXCEPTION 'Connected to %, expected db_iamsystem', current_database();
    END IF;
END $$;

-- ---------------------------------------------------------------------
-- Application
-- ---------------------------------------------------------------------
INSERT INTO sys_application (application_id, application_name, status, created_by, created_at)
SELECT 'DATAHUB', 'Data Hub', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_application WHERE application_id = 'DATAHUB');

-- ---------------------------------------------------------------------
-- Roles
-- ---------------------------------------------------------------------
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'DASH2ACCESS', 'Access Dashboard 2', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'DASH2ACCESS');
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'DASHACCESS', 'Access Dashboard', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'DASHACCESS');
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'DIRECTORACCESS', 'Access Director', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'DIRECTORACCESS');
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'GMACCESS', 'Access GM', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'GMACCESS');
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'OMACCESS', 'Access OM', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'OMACCESS');

-- ---------------------------------------------------------------------
-- Screens
-- ---------------------------------------------------------------------
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'DATAHUB', 'Data Hub', 'DATAHUB', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'DATAHUB' AND application_id = 'DATAHUB');
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'GMDASHBOARD', 'GM Dashboard', 'DATAHUB', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'GMDASHBOARD' AND application_id = 'DATAHUB');
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'OMDASHBOARD', 'OM Dashboard', 'DATAHUB', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'OMDASHBOARD' AND application_id = 'DATAHUB');

-- ---------------------------------------------------------------------
-- Menus
-- ---------------------------------------------------------------------
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'DATAHUB', NULL, 'Data Hub', NULL, NULL, 'M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125', 2, 'DATAHUB', 'DATAHUB', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'DATAHUB');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'ALLDASHBOARD', 'DATAHUB', 'All Data', 'datahub.index', NULL, 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z', 0, 'DATAHUB', 'DATAHUB', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'ALLDASHBOARD');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OMDASHBOARD', 'DATAHUB', 'OM Dashboard', 'datahub-dashboard.om.index', NULL, 'M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5', 2, 'OMDASHBOARD', 'DATAHUB', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'OMDASHBOARD');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'GMDASHBOARD', 'DATAHUB', 'GM Dashboard', 'dashboards.gm', NULL, 'M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5', 3, 'GMDASHBOARD', 'DATAHUB', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'GMDASHBOARD');

-- ---------------------------------------------------------------------
-- Role menu grants
-- ---------------------------------------------------------------------
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'DASH2ACCESS', 'ALLDASHBOARD', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'DASH2ACCESS' AND menu_id = 'ALLDASHBOARD');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'DASH2ACCESS', 'DATAHUB', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'DASH2ACCESS' AND menu_id = 'DATAHUB');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'DASH2ACCESS', 'GMDASHBOARD', 'DATAHUB', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'DASH2ACCESS' AND menu_id = 'GMDASHBOARD');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'DASH2ACCESS', 'OMDASHBOARD', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'DASH2ACCESS' AND menu_id = 'OMDASHBOARD');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'DIRECTORACCESS', 'GMDASHBOARD', 'DATAHUB', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'DIRECTORACCESS' AND menu_id = 'GMDASHBOARD');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'GMACCESS', 'GMDASHBOARD', 'DATAHUB', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'GMACCESS' AND menu_id = 'GMDASHBOARD');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'OMACCESS', 'OMDASHBOARD', 'DATAHUB', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'OMACCESS' AND menu_id = 'OMDASHBOARD');

-- ---------------------------------------------------------------------
-- Screen access rights
-- ---------------------------------------------------------------------
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASH2ACCESS', 'ALLDASHBOARD', 'DATAHUB', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASH2ACCESS' AND screen_id = 'ALLDASHBOARD' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASH2ACCESS', 'DATAHUB', 'DATAHUB', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASH2ACCESS' AND screen_id = 'DATAHUB' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASH2ACCESS', 'GMDASHBOARD', 'DATAHUB', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASH2ACCESS' AND screen_id = 'GMDASHBOARD' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASH2ACCESS', 'OMDASHBOARD', 'DATAHUB', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASH2ACCESS' AND screen_id = 'OMDASHBOARD' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASHACCESS', 'OMDASHBOARD', 'DATAHUB', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASHACCESS' AND screen_id = 'OMDASHBOARD' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DIRECTORACCESS', 'GMDASHBOARD', 'DATAHUB', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DIRECTORACCESS' AND screen_id = 'GMDASHBOARD' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'GMACCESS', 'GMDASHBOARD', 'DATAHUB', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'GMACCESS' AND screen_id = 'GMDASHBOARD' AND access_name = 'VIEW');
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OMACCESS', 'OMDASHBOARD', 'DATAHUB', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OMACCESS' AND screen_id = 'OMDASHBOARD' AND access_name = 'VIEW');

COMMIT;


-- #####################################################################
-- PART C. Vendor Management (VMS)
-- #####################################################################
BEGIN;
SET LOCAL search_path TO public;
DO $$
BEGIN
    IF current_database() <> 'db_iamsystem' THEN
        RAISE EXCEPTION 'Connected to %, expected db_iamsystem', current_database();
    END IF;
END $$;

-- ---------------------------------------------------------------------
-- Application
-- ---------------------------------------------------------------------
INSERT INTO sys_application (application_id, application_name, status, created_by, created_at)
SELECT 'VMS', 'Vendor Management System', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_application WHERE application_id = 'VMS');

-- ---------------------------------------------------------------------
-- Roles
-- ---------------------------------------------------------------------
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'VMSACCESS', 'Access Vms', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'VMSACCESS');

-- ---------------------------------------------------------------------
-- Screens
-- ---------------------------------------------------------------------
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'IRVMS', 'Invoice Register', 'VMS', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'IRVMS' AND application_id = 'VMS');
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'KONTRAKVMS', 'Kontrak', 'VMS', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'KONTRAKVMS' AND application_id = 'VMS');
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'LISTVENDOR', 'List Vendor', 'VMS', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'LISTVENDOR' AND application_id = 'VMS');
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'POVMS', 'Purchase Order', 'VMS', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'POVMS' AND application_id = 'VMS');

-- ---------------------------------------------------------------------
-- Menus
-- ---------------------------------------------------------------------
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'VMS', NULL, 'Vendor Management', NULL, NULL, 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-5 0h5', 12, NULL, NULL, 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'VMS');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'LISTVENDOR', 'VMS', 'List Vendor', 'vms.vendors.index', NULL, 'M8.25 6.75h12M8.25 12h12M8.25 17.25h12M3.75 6.75h.008M3.75 12h.008M3.75 17.25h.008', 1, 'LISTVENDOR', 'VMS', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'LISTVENDOR');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'POVMS', 'VMS', 'Purchase Order', 'vms.purchase-orders.index', NULL, NULL, 2, 'POVMS', 'VMS', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'POVMS');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'IRVMS', 'VMS', 'Invoice Register', 'vms.invoice-register.index', NULL, NULL, 3, 'IRVMS', 'VMS', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'IRVMS');
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'KONTRAKVMS', 'VMS', 'Kontrak', 'vms.vendors.index', NULL, NULL, 4, 'KONTRAKVMS', 'VMS', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'KONTRAKVMS');

-- ---------------------------------------------------------------------
-- Role menu grants
-- ---------------------------------------------------------------------
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'VMSACCESS', 'IRVMS', 'VMS', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'VMSACCESS' AND menu_id = 'IRVMS');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'VMSACCESS', 'KONTRAKVMS', 'VMS', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'VMSACCESS' AND menu_id = 'KONTRAKVMS');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'VMSACCESS', 'LISTVENDOR', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'VMSACCESS' AND menu_id = 'LISTVENDOR');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'VMSACCESS', 'POVMS', 'VMS', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'VMSACCESS' AND menu_id = 'POVMS');
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'VMSACCESS', 'VMS', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'VMSACCESS' AND menu_id = 'VMS');

COMMIT;


-- #####################################################################
-- PART D. Project module: give users their roles (replace the usernames)
-- Roles and menus are already on db_iamsystem (the Project menus and their
-- grants were inactive when checked on 2026-11-30). Remove the '-- ' to run.
-- #####################################################################
-- INSERT INTO sys_user_role (username, role_id, status, created_by, created_at)
-- SELECT v.username, v.role_id, 'A', 'system', now()
-- FROM (VALUES ('username_here', 'PROADMINACCESS'),
--              ('username_here', 'CAPTACCESS')) AS v(username, role_id)
-- WHERE NOT EXISTS (SELECT 1 FROM sys_user_role x WHERE x.username = v.username AND x.role_id = v.role_id AND x.status = 'A');

-- #####################################################################
-- PART E. Switch the menus on (one block per part, after its code is live).
-- Remove the '-- ' to run.
-- #####################################################################
-- A. Tenancy Support
-- UPDATE sys_menu SET status = 'A', updated_by = 'system', updated_at = now()
-- WHERE menu_id IN ('TENANTSUPPORT', 'TSMASTERDATA', 'TSSIKREQUEST', 'TSSIKMBREQUEST', 'TSSIAREQUEST', 'TSCHECKER', 'TSCOMPLAINT');

-- B. Data Hub
-- UPDATE sys_menu SET status = 'A', updated_by = 'system', updated_at = now()
-- WHERE menu_id IN ('DATAHUB', 'ALLDASHBOARD', 'OMDASHBOARD', 'GMDASHBOARD');

-- C. VMS
-- UPDATE sys_menu SET status = 'A', updated_by = 'system', updated_at = now()
-- WHERE menu_id IN ('VMS', 'LISTVENDOR', 'POVMS', 'IRVMS', 'KONTRAKVMS');

-- Retire the old role (after the new Project code is live)
-- UPDATE sys_user_role SET status = 'X' WHERE role_id = 'ORGPROJECTACCESS' AND status = 'A';
-- UPDATE sys_role_menu SET status = 'X' WHERE role_id = 'ORGPROJECTACCESS' AND status = 'A';
-- UPDATE sys_role      SET status = 'X' WHERE role_id = 'ORGPROJECTACCESS' AND status = 'A';
