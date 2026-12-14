-- Sync NEW IAM rows from db_iamsystem_test2 into db_iamsystem (LIVE). Idempotent: inserts only what is missing.
-- Existing rows are never changed. New MENUS are inserted INACTIVE (status 'X'); activate them later.
-- Generated 2026-12-14. Run on db_iamsystem.

BEGIN;

-- 1. Roles
INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'LEASINGACCESS', 'Access Leasing (PIC Leasing)', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'LEASINGACCESS');

INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'KPIACCESS', 'KPI Access', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'KPIACCESS');

INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'Operation Non Teknik Access', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'OPRNONTEKACCESS');

INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'Access Fit Out', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'ACCESSFITOUT');

INSERT INTO sys_role (role_id, role_name, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'Access Fit Out Admin', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE role_id = 'ACCESSFITOUTADMIN');

-- 2. Screens
INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'PROJECTTASK', 'Project Task / Subtask', 'PROJECTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'PROJECTTASK' AND application_id = 'PROJECTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'REPORTLEGALLEASE', 'Legal Lease Report', 'DASHBOARD', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'REPORTLEGALLEASE' AND application_id = 'DASHBOARD');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_MASTER_DATA', 'Performance Master Data', 'HRAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'PERFORMANCE_MASTER_DATA' AND application_id = 'HRAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_PLANNING', 'Performance Appraisal', 'PERFORMANCE_MANAGEMENT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'PERFORMANCE_PLANNING' AND application_id = 'PERFORMANCE_MANAGEMENT');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'DAC', 'Daily Activity', 'OPRAH', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'DAC' AND application_id = 'OPRAH');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'DDP', 'Daily Department', 'OPRAH', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'DDP' AND application_id = 'OPRAH');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'ACP', 'Action Plan', 'OPRAH', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'ACP' AND application_id = 'OPRAH');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'DASHBOARDMULTI', 'Overview', 'DASHBOARD', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'DASHBOARDMULTI' AND application_id = 'DASHBOARD');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'OPNTMASTER', 'Operation Non Teknik - Master Setup', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'OPNTMASTER' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'OPNTDAILY', 'Operation Non Teknik - Daily Parking', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'OPNTDAILY' AND application_id = 'OPNONTEKAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSFITOUTLOG', 'Tenancy Support - Fit Out Log', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSFITOUTLOG' AND application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSMALLMAP', 'Tenancy Support - Mall Map', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSMALLMAP' AND application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSDAILYREPORT', 'Tenancy Support - Daily Report', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSDAILYREPORT' AND application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_TRACKING', 'Tracking Appraisal', 'HRAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'PERFORMANCE_TRACKING' AND application_id = 'HRAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_REPORT', 'Report Appraisal', 'HRAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'PERFORMANCE_REPORT' AND application_id = 'HRAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSMASTERUNIT', 'Tenancy Support - Master Data: Master Unit', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSMASTERUNIT' AND application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSWARNING', 'Tenancy Support - Master Data: Warning', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSWARNING' AND application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSUSERTENANT', 'Tenancy Support - Master Data: User Tenant', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSUSERTENANT' AND application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSUSERTENANTFO', 'Tenancy Support - Master Data: User Tenant Fit Out', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSUSERTENANTFO' AND application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSMASTERTENANT', 'Tenancy Support - Master Data: Master Tenant', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSMASTERTENANT' AND application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSUNITCHECKLIST', 'Tenancy Support - Master Data: Unit Checklist', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSUNITCHECKLIST' AND application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'DASHFITOUT', 'Fit Out Dashboard', 'DASHBOARD', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'DASHFITOUT' AND application_id = 'DASHBOARD');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'TSFITOUTREPORT', 'Tenancy Support - Report Detail FO', 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'TSFITOUTREPORT' AND application_id = 'TENANTSUPPORTAPP');

INSERT INTO sys_screen (screen_id, screen_name, application_id, status, created_by, created_at)
SELECT 'OPNTDAILYHK', 'Operation Non Teknik - Daily Housekeeping', 'OPNONTEKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_screen WHERE screen_id = 'OPNTDAILYHK' AND application_id = 'OPNONTEKAPP');

-- 3. Menus (all INACTIVE)
INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OPNONTEK', NULL, 'Operation Non Teknik', NULL, NULL, 'M2.25 21h19.5M3.75 3v18m16.5-18v18M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75', 21, NULL, 'OPNONTEKAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'OPNONTEK');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_MASTER_DATA', 'PERFORMANCE_MANAGEMENT', 'Master Data', 'performance-management.master-data.index', NULL, 'M4 7c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zm0 5c0 1.7 3.6 3 8 3s8-1.3 8-3M4 7v10c0 1.7 3.6 3 8 3s8-1.3 8-3V7', 0, 'PERFORMANCE_MASTER_DATA', 'HRAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'PERFORMANCE_MASTER_DATA');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSMALLMAP', 'TSFITOUTLOG', 'Mall Map', 'tenantsupport.mallmap', NULL, 'M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z', 0, 'TSMALLMAP', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSMALLMAP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_PLANNING', 'PERFORMANCE_MANAGEMENT', 'Performance Appraisal', 'performance-management.appraisals.index', NULL, 'M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v13a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z', 1, 'PERFORMANCE_PLANNING', NULL, 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'PERFORMANCE_PLANNING');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OPNTMASTER', 'OPNONTEK', 'Master Setup', 'opnonteknik.master', NULL, 'M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75', 1, 'OPNTMASTER', 'OPNONTEKAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'OPNTMASTER');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSDAILYREPORT', 'TSFITOUTLOG', 'Daily Report', 'tenantsupport.dailyreport', NULL, 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z', 1, 'TSDAILYREPORT', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSDAILYREPORT');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OPNTDAILY', 'OPNONTEK', 'Daily Parking', 'opnonteknik.daily', NULL, 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5', 2, 'OPNTDAILY', 'OPNONTEKAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'OPNTDAILY');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSFITOUTREPORT', 'TSFITOUTLOG', 'Report Detail FO', 'tenantsupport.fitoutreport', NULL, 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z', 2, 'TSFITOUTREPORT', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSFITOUTREPORT');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_TRACKING', 'PERFORMANCE_MANAGEMENT', 'Tracking Appraisal', 'performance-management.tracking.index', NULL, 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z', 3, 'PERFORMANCE_TRACKING', 'HRAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'PERFORMANCE_TRACKING');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OPNTDAILYHK', 'OPNONTEK', 'Daily Housekeeping', 'opnonteknik.hk', NULL, 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z', 3, 'OPNTDAILYHK', 'OPNONTEKAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'OPNTDAILYHK');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSTRLOG', 'TENANTSUPPORT', 'TR Log', NULL, NULL, 'M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm0 5.25h.007v.008H3.75V12zm0 5.25h.007v.008H3.75v-.008z', 4, NULL, 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSTRLOG');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_REPORT', 'PERFORMANCE_MANAGEMENT', 'Report Appraisal', 'performance-management.appraisal-report.index', NULL, 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01', 4, 'PERFORMANCE_REPORT', 'HRAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'PERFORMANCE_REPORT');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSFITOUTLOG', 'TENANTSUPPORT', 'Fit Out Log', NULL, NULL, 'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085', 5, 'TSFITOUTLOG', 'TENANTSUPPORTAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'TSFITOUTLOG');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'REPORTLEGALLEASE', 'DASHBOARD', 'Legal Lease', 'legal-lease-report.dashboard', NULL, 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z', 7, 'REPORTLEGALLEASE', 'DASHBOARD', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'REPORTLEGALLEASE');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_url, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'PERFORMANCE_MANAGEMENT', 'HR', 'Performance Management', NULL, NULL, 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', 999, NULL, 'HRAPP', 'X', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'PERFORMANCE_MANAGEMENT');

-- 4. Role -> menu
INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'PROJECTACCESS', 'ALLTEAM', 'PROJECT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'PROJECTACCESS' AND menu_id = 'ALLTEAM');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'LEGALAGREEMENT', 'REPORTLEGALLEASE', 'DASHBOARD', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'LEGALAGREEMENT' AND menu_id = 'REPORTLEGALLEASE');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'DASHACCESS', 'REPORTLEGALLEASE', 'DASHBOARD', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'DASHACCESS' AND menu_id = 'REPORTLEGALLEASE');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'HCBPACCESS', 'PERFORMANCE_MANAGEMENT', 'HR', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'HCBPACCESS' AND menu_id = 'PERFORMANCE_MANAGEMENT');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'USERACCESS', 'PERFORMANCE_MANAGEMENT', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'USERACCESS' AND menu_id = 'PERFORMANCE_MANAGEMENT');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'USERACCESS', 'PERFORMANCE_PLANNING', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'USERACCESS' AND menu_id = 'PERFORMANCE_PLANNING');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'HCBPACCESS', 'PERFORMANCE_MASTER_DATA', 'PERFORMANCE_MANAGEMENT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'HCBPACCESS' AND menu_id = 'PERFORMANCE_MASTER_DATA');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'OPNTMASTER', 'OPNONTEK', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'OPRNONTEKACCESS' AND menu_id = 'OPNTMASTER');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILY', 'OPNONTEK', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'USERACCESS' AND menu_id = 'OPNTDAILY');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTLOG', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFITOUT' AND menu_id = 'TSFITOUTLOG');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMALLMAP', 'TSFITOUTLOG', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFITOUT' AND menu_id = 'TSMALLMAP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSDAILYREPORT', 'TSFITOUTLOG', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFITOUT' AND menu_id = 'TSDAILYREPORT');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSFITOUTLOG', 'TSTRLOG', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFITOUTADMIN' AND menu_id = 'TSFITOUTLOG');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMALLMAP', 'TSTRLOG', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFITOUTADMIN' AND menu_id = 'TSMALLMAP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSDAILYREPORT', 'TSTRLOG', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFITOUTADMIN' AND menu_id = 'TSDAILYREPORT');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMASTERDATA', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFITOUTADMIN' AND menu_id = 'TSMASTERDATA');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMASTERDATA', 'TENANTSUPPORT', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFITOUT' AND menu_id = 'TSMASTERDATA');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'KPIACCESS', 'PERFORMANCE_MASTER_DATA', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'KPIACCESS' AND menu_id = 'PERFORMANCE_MASTER_DATA');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'KPIACCESS', 'PERFORMANCE_REPORT', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'KPIACCESS' AND menu_id = 'PERFORMANCE_REPORT');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'KPIACCESS', 'PERFORMANCE_TRACKING', NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'KPIACCESS' AND menu_id = 'PERFORMANCE_TRACKING');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSFITOUTREPORT', 'TSTRLOG', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFITOUTADMIN' AND menu_id = 'TSFITOUTREPORT');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILYHK', 'OPNONTEK', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'USERACCESS' AND menu_id = 'OPNTDAILYHK');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTREPORT', 'TSFITOUTLOG', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = 'ACCESSFITOUT' AND menu_id = 'TSFITOUTREPORT');

-- 5. Access rights
INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'CAPTACCESS', 'ALLTEAM', 'PROJECTAPP', 'EDIT', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'CAPTACCESS' AND screen_id = 'ALLTEAM' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'CAPTACCESS', 'ALLTEAM', 'PROJECTAPP', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'CAPTACCESS' AND screen_id = 'ALLTEAM' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'CAPTACCESS', 'ALLTEAM', 'PROJECTAPP', 'CREATE', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'CAPTACCESS' AND screen_id = 'ALLTEAM' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'CAPTACCESS', 'ALLPROJECT', 'PROJECTAPP', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'CAPTACCESS' AND screen_id = 'ALLPROJECT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'CAPTACCESS', 'ALLTEAM', 'PROJECTAPP', 'DELETE', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'CAPTACCESS' AND screen_id = 'ALLTEAM' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'PROJECTACCESS', 'ALLTEAM', 'PROJECTAPP', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'PROJECTACCESS' AND screen_id = 'ALLTEAM' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'PROJECTACCESS', 'PROJECTTASK', 'PROJECTAPP', 'CREATE', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'PROJECTACCESS' AND screen_id = 'PROJECTTASK' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'PROJECTACCESS', 'PROJECTTASK', 'PROJECTAPP', 'VIEW', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'PROJECTACCESS' AND screen_id = 'PROJECTTASK' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'PROJECTACCESS', 'PROJECTTASK', 'PROJECTAPP', 'EDIT', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'PROJECTACCESS' AND screen_id = 'PROJECTTASK' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'PROJECTACCESS', 'PROJECTTASK', 'PROJECTAPP', 'DELETE', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'PROJECTACCESS' AND screen_id = 'PROJECTTASK' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASH2ACCESS', 'REPORTGM', 'DASHBOARD', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASH2ACCESS' AND screen_id = 'REPORTGM' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASHACCESS', 'REPORTLEGALLEASE', 'DASHBOARD', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASHACCESS' AND screen_id = 'REPORTLEGALLEASE' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'LEGALAGREEMENT', 'PSMOLA', 'LEGALAPP', 'FULLACCESS', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'LEGALAGREEMENT' AND screen_id = 'PSMOLA' AND access_name = 'FULLACCESS');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'LEGALAGREEMENT', 'PSMOLA', 'LEGALAPP', 'APPROVE', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'LEGALAGREEMENT' AND screen_id = 'PSMOLA' AND access_name = 'APPROVE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'LEGALAGREEMENT', 'ADDENDUM', 'LEGALAPP', 'FULLACCESS', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'LEGALAGREEMENT' AND screen_id = 'ADDENDUM' AND access_name = 'FULLACCESS');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'LEGALAGREEMENT', 'ADDENDUM', 'LEGALAPP', 'APPROVE', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'LEGALAGREEMENT' AND screen_id = 'ADDENDUM' AND access_name = 'APPROVE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'LEGALAGREEMENT', 'OTHERS', 'LEGALAPP', 'FULLACCESS', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'LEGALAGREEMENT' AND screen_id = 'OTHERS' AND access_name = 'FULLACCESS');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'LEGALAGREEMENT', 'OTHERS', 'LEGALAPP', 'APPROVE', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'LEGALAGREEMENT' AND screen_id = 'OTHERS' AND access_name = 'APPROVE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'LEGALAGREEMENT', 'LEGALAGREEMENT', 'LEGALAPP', 'FULLACCESS', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'LEGALAGREEMENT' AND screen_id = 'LEGALAGREEMENT' AND access_name = 'FULLACCESS');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'LEGALAGREEMENT', 'LEGALAGREEMENT', 'LEGALAPP', 'APPROVE', true, 'NORMAL', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'LEGALAGREEMENT' AND screen_id = 'LEGALAGREEMENT' AND access_name = 'APPROVE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'KPIACCESS', 'PERFORMANCE_MASTER_DATA', 'HRAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'KPIACCESS' AND screen_id = 'PERFORMANCE_MASTER_DATA' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'KPIACCESS', 'PERFORMANCE_MASTER_DATA', 'HRAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'KPIACCESS' AND screen_id = 'PERFORMANCE_MASTER_DATA' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'KPIACCESS', 'PERFORMANCE_MASTER_DATA', 'HRAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'KPIACCESS' AND screen_id = 'PERFORMANCE_MASTER_DATA' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'KPIACCESS', 'PERFORMANCE_MASTER_DATA', 'HRAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'KPIACCESS' AND screen_id = 'PERFORMANCE_MASTER_DATA' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'HCBPACCESS', 'PERFORMANCE_MASTER_DATA', 'HRAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'HCBPACCESS' AND screen_id = 'PERFORMANCE_MASTER_DATA' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'HCBPACCESS', 'PERFORMANCE_MASTER_DATA', 'HRAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'HCBPACCESS' AND screen_id = 'PERFORMANCE_MASTER_DATA' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'HCBPACCESS', 'PERFORMANCE_MASTER_DATA', 'HRAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'HCBPACCESS' AND screen_id = 'PERFORMANCE_MASTER_DATA' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'HCBPACCESS', 'PERFORMANCE_MASTER_DATA', 'HRAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'HCBPACCESS' AND screen_id = 'PERFORMANCE_MASTER_DATA' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'PERFORMANCE_PLANNING', 'PERFORMANCE_MANAGEMENT', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'PERFORMANCE_PLANNING' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'PERFORMANCE_PLANNING', 'PERFORMANCE_MANAGEMENT', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'PERFORMANCE_PLANNING' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'PERFORMANCE_PLANNING', 'PERFORMANCE_MANAGEMENT', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'PERFORMANCE_PLANNING' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'PERFORMANCE_PLANNING', 'PERFORMANCE_MANAGEMENT', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'PERFORMANCE_PLANNING' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRAHACCESS', 'DAC', 'OPRAH', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRAHACCESS' AND screen_id = 'DAC' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRAHACCESS', 'DAC', 'OPRAH', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRAHACCESS' AND screen_id = 'DAC' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRAHACCESS', 'DAC', 'OPRAH', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRAHACCESS' AND screen_id = 'DAC' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRAHACCESS', 'DAC', 'OPRAH', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRAHACCESS' AND screen_id = 'DAC' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRAHACCESS', 'DDP', 'OPRAH', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRAHACCESS' AND screen_id = 'DDP' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRAHACCESS', 'DDP', 'OPRAH', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRAHACCESS' AND screen_id = 'DDP' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRAHACCESS', 'DDP', 'OPRAH', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRAHACCESS' AND screen_id = 'DDP' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRAHACCESS', 'DDP', 'OPRAH', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRAHACCESS' AND screen_id = 'DDP' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASHACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASHACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASHACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASHACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASHACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASHACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DASHACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DASHACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DIRECTORACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DIRECTORACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DIRECTORACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DIRECTORACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DIRECTORACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DIRECTORACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'DIRECTORACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'DIRECTORACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USEROFFICEACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USEROFFICEACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USEROFFICEACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USEROFFICEACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USEROFFICEACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USEROFFICEACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USEROFFICEACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USEROFFICEACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'DASHBOARDMULTI', 'DASHBOARD', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'DASHBOARDMULTI' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'OPNTMASTER', 'OPNONTEKAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRNONTEKACCESS' AND screen_id = 'OPNTMASTER' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'OPNTMASTER', 'OPNONTEKAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRNONTEKACCESS' AND screen_id = 'OPNTMASTER' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'OPNTMASTER', 'OPNONTEKAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRNONTEKACCESS' AND screen_id = 'OPNTMASTER' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'OPRNONTEKACCESS', 'OPNTMASTER', 'OPNONTEKAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'OPRNONTEKACCESS' AND screen_id = 'OPNTMASTER' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILY', 'OPNONTEKAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'OPNTDAILY' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILY', 'OPNONTEKAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'OPNTDAILY' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILY', 'OPNONTEKAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'OPNTDAILY' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILY', 'OPNONTEKAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'OPNTDAILY' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTLOG', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSFITOUTLOG' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTLOG', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSFITOUTLOG' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTLOG', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSFITOUTLOG' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTLOG', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSFITOUTLOG' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMALLMAP', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSMALLMAP' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSDAILYREPORT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSDAILYREPORT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMALLMAP', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSMALLMAP' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSDAILYREPORT', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSDAILYREPORT' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMALLMAP', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSMALLMAP' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSDAILYREPORT', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSDAILYREPORT' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMALLMAP', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSMALLMAP' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSDAILYREPORT', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSDAILYREPORT' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSFITOUTLOG', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSFITOUTLOG' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSFITOUTLOG', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSFITOUTLOG' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSFITOUTLOG', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSFITOUTLOG' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSFITOUTLOG', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSFITOUTLOG' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMALLMAP', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSMALLMAP' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMALLMAP', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSMALLMAP' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMALLMAP', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSMALLMAP' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMALLMAP', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSMALLMAP' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSDAILYREPORT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSDAILYREPORT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSDAILYREPORT', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSDAILYREPORT' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSDAILYREPORT', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSDAILYREPORT' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSDAILYREPORT', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSDAILYREPORT' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSMASTERDATA' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSMASTERDATA' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSMASTERDATA' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSMASTERDATA' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSMASTERDATA' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSMASTERDATA' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSMASTERDATA' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMASTERDATA', 'TENANTSUPPORTAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSMASTERDATA' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMASTERUNIT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSMASTERUNIT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSMASTERTENANT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSMASTERTENANT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMASTERUNIT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSMASTERUNIT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSUSERTENANT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSUSERTENANT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFINTS', 'TSWARNING', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFINTS' AND screen_id = 'TSWARNING' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSUSERTENANTFO', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSUSERTENANTFO' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSTR', 'TSWARNING', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSTR' AND screen_id = 'TSWARNING' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSUSERTENANTFO', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSUSERTENANTFO' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSUSERTENANT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSUSERTENANT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSUSERTENANTFO', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSUSERTENANTFO' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSUSERTENANT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSUSERTENANT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSMASTERTENANT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSMASTERTENANT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSMASTERTENANT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSMASTERTENANT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSUNITCHECKLIST', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSUNITCHECKLIST' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSUNITCHECKLIST', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSUNITCHECKLIST' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSWARNING', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSWARNING' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSWARNING', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSWARNING' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSFITOUTREPORT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSFITOUTREPORT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUTADMIN', 'TSFITOUTREPORT', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUTADMIN' AND screen_id = 'TSFITOUTREPORT' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILYHK', 'OPNONTEKAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'OPNTDAILYHK' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILYHK', 'OPNONTEKAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'OPNTDAILYHK' AND access_name = 'CREATE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILYHK', 'OPNONTEKAPP', 'EDIT', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'OPNTDAILYHK' AND access_name = 'EDIT');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'USERACCESS', 'OPNTDAILYHK', 'OPNONTEKAPP', 'DELETE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'USERACCESS' AND screen_id = 'OPNTDAILYHK' AND access_name = 'DELETE');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTREPORT', 'TENANTSUPPORTAPP', 'VIEW', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSFITOUTREPORT' AND access_name = 'VIEW');

INSERT INTO sys_access_right (role_id, screen_id, application_id, access_name, access_right, access_type, status, created_by, created_at)
SELECT 'ACCESSFITOUT', 'TSFITOUTREPORT', 'TENANTSUPPORTAPP', 'CREATE', true, NULL, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_access_right WHERE role_id = 'ACCESSFITOUT' AND screen_id = 'TSFITOUTREPORT' AND access_name = 'CREATE');

COMMIT;
