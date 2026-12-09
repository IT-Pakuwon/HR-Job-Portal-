-- Tenant Warning history: allowed-document changes (mysql5 / tenancy DB). Run on dbtenancytest first, then prod.
-- Warning set / cleared are already kept in trtenantwarning; this table keeps every change of the allowed documents.
CREATE TABLE IF NOT EXISTS trtenantdoclog (
  id         bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenantid   bigint NOT NULL,
  source     varchar(10) NOT NULL,          -- MANUAL = Save Documents, CLEAR = re-allowed when a warning was cleared
  summary    varchar(500) NOT NULL,         -- e.g. "SIK: allowed -> blocked; SIA: allowed -> blocked"
  created_user     varchar(50) NOT NULL,
  created_datetime datetime NOT NULL,
  KEY idx_tenant (tenantid, id)
);
