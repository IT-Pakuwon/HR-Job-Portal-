-- Project duration choices (weeks) of the tenant Fit Out / Renovasi schedule; the number in the name is the weeks.
INSERT INTO mscategory (categoryid, name, type, status, created_user, created_datetime)
SELECT CONCAT('weeks_', n.w), CONCAT(n.w, ' weeks'), 'project_duration', 'A', 'system', NOW()
FROM (SELECT 2 w UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10) n
WHERE NOT EXISTS (SELECT 1 FROM mscategory c WHERE c.type = 'project_duration' AND c.categoryid = CONCAT('weeks_', n.w));
