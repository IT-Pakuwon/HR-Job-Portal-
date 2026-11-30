-- Tenant correspondents (mysql5 / tenancy DB): extra contacts per tenant, besides the PIC.
-- Run on dbtenancytest first, then prod. Safe to re-run. The WPS app is unaffected.
CREATE TABLE IF NOT EXISTS mstenantcorrespondent (
  id                  bigint unsigned NOT NULL AUTO_INCREMENT,
  tenantid            bigint unsigned NOT NULL,
  categoryid          bigint unsigned NOT NULL,            -- mscategory.id, type = 'TYPE CORRESPONDENT'
  name                varchar(100) NULL,
  phone               varchar(30)  NULL,
  email               varchar(150) NOT NULL,
  status              char(1)      NOT NULL DEFAULT 'A',   -- X = removed
  created_user        varchar(50)  NULL,
  created_datetime    datetime     NULL,
  lastupdate_user     varchar(50)  NULL,
  lastupdate_datetime datetime     NULL,
  PRIMARY KEY (id),
  KEY idx_tenant_status (tenantid, status)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Correspondent types. Add more in Organization > Category with type "TYPE CORRESPONDENT".
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime)
SELECT s.name, 'TYPE CORRESPONDENT', 'A', 'system', NOW(), 'system', NOW()
FROM (
  SELECT 1 AS seq, 'Manager / Operational' AS name
  UNION ALL SELECT 2, 'Marketing'
  UNION ALL SELECT 3, 'Others'
) s
WHERE NOT EXISTS (SELECT 1 FROM mscategory c WHERE c.type = 'TYPE CORRESPONDENT' AND c.name = s.name)
ORDER BY s.seq;
