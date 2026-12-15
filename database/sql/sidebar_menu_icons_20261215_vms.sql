-- Fill the three blank Vendor Management submenu icons (IAM DB, pgsql2). Only touches blank values. Idempotent.
-- Revert: set menu_icon back to '' for these three menu_id values.
UPDATE sys_menu AS m SET menu_icon = v.icon, updated_by = 'system', updated_at = now()
FROM (VALUES
 ('POVMS','M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z M3 6h18 M16 10a4 4 0 0 1-8 0'),
 ('IRVMS','M6 3h12v18l-3-2-3 2-3-2-3 2z M9 8h6 M9 12h6'),
 ('KONTRAKVMS','M6 3h8l5 5v12a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z M14 3v5h5 M9 13h6 M9 17h6')
) AS v(id, icon)
WHERE m.menu_id = v.id AND m.parent_menu_id = 'VMS' AND coalesce(trim(m.menu_icon), '') = '';
