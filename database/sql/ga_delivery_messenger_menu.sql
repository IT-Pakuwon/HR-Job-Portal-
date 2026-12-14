-- GA Support: add Delivery Messanger after Car Expense, with the same menu roles and a dedicated access screen.
BEGIN;

UPDATE sys_menu SET menu_sort_order = menu_sort_order + 1, updated_by = 'system', updated_at = now()
WHERE parent_menu_id = 'GA' AND application_id = 'GAAPP' AND menu_sort_order >= 6
  AND NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'DELIVERYMESSENGER' AND application_id = 'GAAPP');

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'DELIVERYMESSENGER', 'GA', 'Delivery Messanger', 'delivery-messenger.index',
       'M3 6h12v11H3zM15 10h3l3 3v4h-6zM7 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4z',
       6, 'DELIVERYMSGR', 'GAAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 'DELIVERYMESSENGER' AND application_id = 'GAAPP');

INSERT INTO sys_role_menu (role_id, menu_id, parent_menu_id, status, created_by, created_at)
SELECT r.role_id, 'DELIVERYMESSENGER', 'GA', r.status, 'system', now()
FROM sys_role_menu r WHERE r.menu_id = 'CAREXPENSE' AND r.status = 'A'
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu x WHERE x.role_id = r.role_id AND x.menu_id = 'DELIVERYMESSENGER');

COMMIT;
