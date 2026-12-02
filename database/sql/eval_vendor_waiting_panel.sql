-- Waiting Evaluation Vendor panel: catalog tile + assigned to every dashboard. Run on pgsql2 (db_iamsystem). Idempotent.
INSERT INTO ms_dashboard_menu (menu_key, menu_name, menu_desc, icon_path, panel_key, status, created_by)
SELECT 'PNL_EVAL_VENDOR_WAITING', 'Waiting Evaluation Vendor', 'Open the Waiting Evaluation Vendor panel',
       icon_path, 'eval-vendor-waiting', 'A', 'system'
FROM ms_dashboard_menu WHERE panel_key IS NOT NULL AND icon_path IS NOT NULL LIMIT 1
ON CONFLICT (menu_key) DO NOTHING;

INSERT INTO ms_dashboard_menu_map (dash_cd, menu_key, sort_no, status, created_by)
SELECT d.dash_cd, 'PNL_EVAL_VENDOR_WAITING',
       COALESCE((SELECT MAX(m.sort_no) FROM ms_dashboard_menu_map m WHERE m.dash_cd = d.dash_cd), 0) + 1, 'A', 'system'
FROM (SELECT dash_cd FROM ms_dashboard_layout UNION SELECT dash_cd FROM ms_dashboard_menu_map) d
WHERE NOT EXISTS (SELECT 1 FROM ms_dashboard_menu_map x WHERE x.dash_cd = d.dash_cd AND x.menu_key = 'PNL_EVAL_VENDOR_WAITING');
