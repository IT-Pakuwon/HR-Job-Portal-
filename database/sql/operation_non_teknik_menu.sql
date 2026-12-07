-- Top-level parent menu "Operation Non Teknik" (PGSQL2, sys_* tables). Idempotent.
-- Parent only: no route, screen or role rows. The sidebar shows it once the user can see one of its
-- children, so child menus (added later) just set parent_menu_id = 'OPRNONTEKNIK' and application_id = 'OPRNONTEKNIKAPP'.

INSERT INTO sys_application (application_id, application_name, status, created_by, created_at)
SELECT 'OPRNONTEKNIKAPP', 'Operation Non Teknik APP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_application WHERE application_id = 'OPRNONTEKNIKAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'OPRNONTEKNIK', NULL, 'Operation Non Teknik', NULL,
       'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0',
       12, NULL, 'OPRNONTEKNIKAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'OPRNONTEKNIK' AND x.application_id = 'OPRNONTEKNIKAPP');
