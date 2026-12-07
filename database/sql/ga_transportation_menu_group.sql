-- GA Support > "Transportation" group (PGSQL2) holding Voucher Taxi, Booking Car and Free Parking. Idempotent.
-- The group has no route, screen or role rows: the sidebar shows it when the user can see one of its children.

INSERT INTO sys_menu (menu_id, parent_menu_id, menu_name, menu_route, menu_icon, menu_sort_order, screen_id, application_id, status, created_by, created_at)
SELECT 'GATRANSPORT', 'GA', 'Transportation', NULL,
       'M3 13l2-5a2 2 0 012-1.5h10A2 2 0 0119 8l2 5v4h-2m-14 0H3v-4m4 4h10M7.5 17a1.5 1.5 0 100 3 1.5 1.5 0 000-3zm9 0a1.5 1.5 0 100 3 1.5 1.5 0 000-3z',
       2, NULL, 'GAAPP', 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM sys_menu x WHERE x.menu_id = 'GATRANSPORT' AND x.application_id = 'GAAPP');

UPDATE sys_menu m
SET parent_menu_id = 'GATRANSPORT', menu_sort_order = v.sort_order, updated_by = 'system', updated_at = now()
FROM (VALUES ('VOUCHERTAXI', 1), ('BOOKINGCAR', 2), ('FREEPARKING', 3)) AS v(menu_id, sort_order)
WHERE m.menu_id = v.menu_id AND m.application_id = 'GAAPP'
  AND (m.parent_menu_id IS DISTINCT FROM 'GATRANSPORT' OR m.menu_sort_order IS DISTINCT FROM v.sort_order);

UPDATE sys_role_menu
SET parent_menu_id = 'GATRANSPORT', updated_by = 'system', updated_at = now()
WHERE menu_id IN ('VOUCHERTAXI', 'BOOKINGCAR', 'FREEPARKING')
  AND parent_menu_id IS DISTINCT FROM 'GATRANSPORT';
