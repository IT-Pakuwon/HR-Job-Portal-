-- Fit Out permit approvers (SIKFO / SIMBFO / SIKBFO), one per mall, for the submit (Normal) and extend (Extend) steps.
-- Tenancy database (mysql5). Safe to run again: existing active steps are skipped.
-- The four usernames must already exist in the tenancy `user` table.
INSERT INTO msapproval (doctype, siteid, departmentid, urutan, username, accesstype, conditiontype, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime)
SELECT d.doctype, a.siteid, 'FITOUT', '1.0', a.username, 'Approve', c.conditiontype, 'A', 'system', NOW(), 'system', NOW()
FROM (SELECT 'SIKFO' AS doctype UNION ALL SELECT 'SIMBFO' UNION ALL SELECT 'SIKBFO') d
CROSS JOIN (
    SELECT 'GC' AS siteid, 'catherinebanaaurora' AS username
    UNION ALL SELECT 'PBM', 'desyaviana'
    UNION ALL SELECT 'PMB', 'shofwaqonita'
    UNION ALL SELECT 'KK', 'rosiria'
) a
CROSS JOIN (SELECT 'Normal' AS conditiontype UNION ALL SELECT 'Extend') c
WHERE NOT EXISTS (
    SELECT 1 FROM msapproval m
    WHERE m.doctype = d.doctype AND m.siteid = a.siteid AND m.departmentid = 'FITOUT'
      AND m.conditiontype = c.conditiontype AND m.status = 'A'
);
