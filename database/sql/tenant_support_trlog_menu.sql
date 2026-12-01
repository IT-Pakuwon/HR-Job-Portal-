-- Tenancy Support > "TR Log" group (PGSQL2) holding Complaint Log, Tenant Activity Log and Violation Log. Idempotent.
-- Run after the menu scripts that create TSCOMPLAINT, TSACTIVITYLOG and TSVIOLATIONLOG.
-- The group has no route, screen or role rows: the sidebar shows it when the user can see one of its children.

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'TSTRLOG', 'TENANTSUPPORT', 'TR Log', NULL,
       'M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm0 5.25h.007v.008H3.75V12zm0 5.25h.007v.008H3.75v-.008z',
       6, NULL, 'TENANTSUPPORTAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'TSTRLOG' AND x.application_id = 'TENANTSUPPORTAPP');

UPDATE sys_menu m
SET parent_menu_id = 'TSTRLOG', menu_sort_order = v.sort_order, updated_by = 'system', updated_at = now()
FROM (VALUES ('TSCOMPLAINT', 1), ('TSACTIVITYLOG', 2), ('TSVIOLATIONLOG', 3)) AS v(menu_id, sort_order)
WHERE m.menu_id = v.menu_id AND m.application_id = 'TENANTSUPPORTAPP'
  AND (m.parent_menu_id IS DISTINCT FROM 'TSTRLOG' OR m.menu_sort_order IS DISTINCT FROM v.sort_order);

UPDATE sys_role_menu
SET parent_menu_id = 'TSTRLOG', updated_by = 'system', updated_at = now()
WHERE menu_id IN ('TSCOMPLAINT', 'TSACTIVITYLOG', 'TSVIOLATIONLOG')
  AND parent_menu_id IS DISTINCT FROM 'TSTRLOG';
