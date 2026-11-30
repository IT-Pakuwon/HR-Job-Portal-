-- Tenancy Support > Tenant Activity Log (mysql5 / tenancy DB). Run on dbtenancytest first, then prod. Safe to re-run.
CREATE TABLE IF NOT EXISTS tr_tenantactivity (
  id                  bigint unsigned NOT NULL AUTO_INCREMENT,
  date_mode           char(1)       NOT NULL DEFAULT 'R', -- R date range, S specific dates (tr_tenantactivity_date)
  start_date          date          NOT NULL,          -- first date, both modes
  end_date            date          NOT NULL,          -- last date, both modes
  tenantid            bigint unsigned NOT NULL,        -- Tenant Name: mstenant.id
  floorid             bigint unsigned NULL,            -- Floor: msfloor.id
  activitytypeid      bigint unsigned NOT NULL,        -- Activity Type: mscategory.id (type TYPE_ACTIVITY)
  description         text          NULL,              -- Activity Description
  visitor_count       int unsigned  NULL,              -- Jumlah Pengunjung (orang)
  chargeable          char(1)       NULL,              -- C charge, F free of charge
  charge_type         char(1)       NULL,              -- only when chargeable = C: B barter, C compensation
  nominal             decimal(18,0) unsigned NULL,     -- only when chargeable = C, rupiah
  remarks             text          NULL,              -- only when chargeable = C: product / voucher
  status              char(1)       NOT NULL DEFAULT 'A', -- A active, X deleted
  created_user        varchar(50)   NULL,
  created_datetime    datetime      NOT NULL,
  lastupdate_user     varchar(50)   NULL,
  lastupdate_datetime datetime      NULL,
  PRIMARY KEY (id),
  KEY idx_tenantactivity_dates (status, end_date, start_date),
  KEY idx_tenantactivity_tenant (tenantid),
  KEY idx_tenantactivity_creator (created_user)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The chosen days of a "specific dates" activity.
CREATE TABLE IF NOT EXISTS tr_tenantactivity_date (
  activityid    bigint unsigned NOT NULL,
  activity_date date            NOT NULL,
  PRIMARY KEY (activityid, activity_date)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity Type list. Adds only the names that are missing.
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime)
SELECT t.name, 'TYPE_ACTIVITY', 'A', 'system', now(), 'system', now()
FROM (
  SELECT 'Activity' AS name
  UNION ALL SELECT 'Big Promo'
  UNION ALL SELECT 'Correspondence'
  UNION ALL SELECT 'Internal Meeting'
  UNION ALL SELECT 'Media KOL'
  UNION ALL SELECT 'Opening'
  UNION ALL SELECT 'Others'
  UNION ALL SELECT 'Photoshoot'
  UNION ALL SELECT 'Socialization'
  UNION ALL SELECT 'Tenant Event'
  UNION ALL SELECT 'VM Point'
) t
WHERE NOT EXISTS (SELECT 1 FROM mscategory c WHERE c.type = 'TYPE_ACTIVITY' AND c.name = t.name COLLATE utf8mb4_unicode_ci);
