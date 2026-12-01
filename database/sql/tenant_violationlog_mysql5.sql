-- Tenancy Support > Violation Log (mysql5 / tenancy DB). Run on dbtenancytest first, then prod. Safe to re-run.
-- Violation Category comes from mscategory (type TYPE_VIOLATION); photos are msattachment rows (doctype TVL).
CREATE TABLE IF NOT EXISTS tr_tenantviolation (
  id                  bigint unsigned NOT NULL AUTO_INCREMENT,
  violation_date      date          NOT NULL,
  tenantid            bigint unsigned NOT NULL,        -- Tenant Name: mstenant.id
  floorid             bigint unsigned NULL,            -- Floor: msfloor.id
  categoryid          bigint unsigned NOT NULL,        -- Violation Category: mscategory.id (type TYPE_VIOLATION)
  take_action         char(1)       NOT NULL,          -- C charge, W warning
  remarks             text          NULL,
  status              char(1)       NOT NULL DEFAULT 'A', -- A active, X deleted
  created_user        varchar(50)   NULL,
  created_datetime    datetime      NOT NULL,
  lastupdate_user     varchar(50)   NULL,
  lastupdate_datetime datetime      NULL,
  PRIMARY KEY (id),
  KEY idx_tenantviolation_date (status, violation_date),
  KEY idx_tenantviolation_tenant (tenantid),
  KEY idx_tenantviolation_creator (created_user)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
