-- Jenis Kegiatan (Calendar Event): add Open Tenant and Pull Out Tenant next to Event.
-- Run on dbtenancytest (done) and on live before deploy.
INSERT INTO mscategory (categoryid, name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime)
SELECT 'open_tenant', 'Open Tenant', 'TYPE_EVENT', 'A', 'system', now(), 'system', now() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'TYPE_EVENT' AND name = 'Open Tenant');
INSERT INTO mscategory (categoryid, name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime)
SELECT 'pull_out_tenant', 'Pull Out Tenant', 'TYPE_EVENT', 'A', 'system', now(), 'system', now() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'TYPE_EVENT' AND name = 'Pull Out Tenant');
