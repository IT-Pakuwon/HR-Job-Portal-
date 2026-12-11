-- Tenant Type now matches the unit statuses: Vacant, Under Fit Out, Operational, Pull Out, Renovasi (+ Future).
UPDATE mscategory SET name = 'Under Fit Out', categoryid = 'under_fit_out' WHERE type = 'Tenant Type' AND categoryid = 'fit_out';
UPDATE mscategory SET name = 'Operational',   categoryid = 'operational'   WHERE type = 'Tenant Type' AND categoryid = 'occupied';
INSERT INTO mscategory (categoryid, name, type, status, created_user, created_datetime)
SELECT 'pull_out', 'Pull Out', 'Tenant Type', 'A', 'system', NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Tenant Type' AND categoryid = 'pull_out');
INSERT INTO mscategory (categoryid, name, type, status, created_user, created_datetime)
SELECT 'renovasi', 'Renovasi', 'Tenant Type', 'A', 'system', NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Tenant Type' AND categoryid = 'renovasi');
-- existing tenants (if any) keep following the new names
UPDATE mstenant SET unittype = 'Under Fit Out', unittype_categoryid = 'under_fit_out' WHERE unittype = 'Fit Out' AND coalesce(typestatus,'') <> 'Renovasi';
UPDATE mstenant SET unittype = 'Renovasi', unittype_categoryid = 'renovasi', typestatus = NULL WHERE unittype = 'Fit Out' AND typestatus = 'Renovasi';
UPDATE mstenant SET unittype = 'Operational', unittype_categoryid = 'operational' WHERE unittype = 'Occupied';
UPDATE mstenant SET unittype = 'Pull Out', unittype_categoryid = 'pull_out', typestatus = NULL WHERE unittype = 'Vacant' AND typestatus = 'Pullout';
