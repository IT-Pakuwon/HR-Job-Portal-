-- Tenant history + indexes (mysql5 / tenancy DB). Run after tenant_master_fields_mysql5.sql,
-- on dbtenancytest first, then prod. Safe to re-run. Existing columns are not changed.

ALTER TABLE mstenant
  ADD INDEX IF NOT EXISTS idx_mstenant_site (siteid),
  ADD INDEX IF NOT EXISTS idx_mstenant_company (tenantcompanyid),
  ADD INDEX IF NOT EXISTS idx_mstenant_location (locationid);

-- One row per change: the tenant as it was from created_datetime until its next row.
CREATE TABLE IF NOT EXISTS trtenanthistory (
  id                bigint unsigned NOT NULL AUTO_INCREMENT,
  tenantid          bigint unsigned NOT NULL,
  action            varchar(20)   NOT NULL,   -- BASELINE / CREATE / UPDATE / STATUS / EXTERNAL
  storename         varchar(255)  NULL,
  tenantcompanyid   bigint        NULL,
  siteid            varchar(5)    NULL,
  locationid        bigint        NULL,
  floorid           bigint        NULL,
  unit              varchar(50)   NULL,
  unittype          varchar(100)  NULL,
  typestatus        varchar(50)   NULL,
  fitoutdate        date          NULL,
  targetopeningdate date          NULL,
  openingdate       date          NULL,
  pulloutdate       date          NULL,
  closedate         date          NULL,
  periode           char(7)       NULL,
  unitsize          decimal(12,2) NULL,
  categories        text          NULL,       -- names, separated by " | "
  brandtype         varchar(30)   NULL,
  brandorigin       varchar(100)  NULL,
  contractstatus    varchar(30)   NULL,
  perusahaan        varchar(255)  NULL,
  picname           varchar(100)  NULL,
  picphone          varchar(30)   NULL,
  status            varchar(1)    NULL,
  changes           longtext      NULL,       -- JSON [{field, from, to}]; empty on a first record
  created_user      varchar(50)   NULL,
  created_datetime  datetime      NOT NULL,
  PRIMARY KEY (id),
  KEY idx_history_tenant (tenantid, id),
  KEY idx_history_type (unittype, created_datetime)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Starting record for every tenant that has no history yet.
INSERT INTO trtenanthistory (tenantid, action, storename, tenantcompanyid, siteid, locationid, floorid, unit,
  unittype, typestatus, fitoutdate, targetopeningdate, openingdate, pulloutdate, closedate, periode, unitsize,
  categories, brandtype, brandorigin, contractstatus, perusahaan, picname, picphone, status,
  created_user, created_datetime)
SELECT m.id, 'BASELINE', m.storename, m.tenantcompanyid, m.siteid, m.locationid, m.floorid, m.unit,
  m.unittype, m.typestatus, m.fitoutdate, m.targetopeningdate, m.openingdate, m.pulloutdate, m.closedate, m.periode, m.unitsize,
  (SELECT GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ' | ')
     FROM mstenantcategory tc JOIN mscategory c ON c.id = tc.categoryid WHERE tc.tenantid = m.id),
  m.brandtype, m.brandorigin, m.contractstatus, m.perusahaan, m.picname, m.picphone, m.status,
  COALESCE(m.lastupdate_user, m.created_user), COALESCE(m.lastupdate_datetime, m.created_datetime, NOW())
FROM mstenant m
WHERE NOT EXISTS (SELECT 1 FROM trtenanthistory h WHERE h.tenantid = m.id);
