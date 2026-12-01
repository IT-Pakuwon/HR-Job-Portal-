-- Tenancy Support > Calendar Event (mysql5 / tenancy DB). Run on dbtenancytest first, then prod. Safe to re-run.
CREATE TABLE IF NOT EXISTS trtenantevent (
  id                  bigint unsigned NOT NULL AUTO_INCREMENT,
  title               varchar(200)  NOT NULL,          -- Judul Kegiatan
  categoryid          bigint unsigned NOT NULL,        -- Jenis Kegiatan: mscategory.id (type TYPE_EVENT)
  date_mode           char(1)       NOT NULL DEFAULT 'R', -- R date range, S specific dates (trtenanteventdate)
  start_date          date          NOT NULL,          -- first date, both modes
  end_date            date          NOT NULL,          -- last date, both modes
  location            varchar(200)  NULL,              -- Lokasi
  color               char(7)       NOT NULL,          -- Warna penanda, #rrggbb
  tenantid            bigint unsigned NULL,            -- mstenant.id, empty = no single tenant
  all_tenant_sites    varchar(200)  NULL,              -- "Semua tenant": siteids covered, comma separated
  description         text          NULL,              -- Deskripsi
  status              char(1)       NOT NULL DEFAULT 'A', -- A active, X deleted
  created_user        varchar(50)   NULL,
  created_datetime    datetime      NOT NULL,
  lastupdate_user     varchar(50)   NULL,
  lastupdate_datetime datetime      NULL,
  PRIMARY KEY (id),
  KEY idx_event_dates (status, start_date, end_date),
  KEY idx_event_tenant (tenantid)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- for a table created before "Semua tenant" was added
ALTER TABLE trtenantevent
  ADD COLUMN IF NOT EXISTS all_tenant_sites varchar(200) NULL AFTER tenantid;

-- The chosen days of a "specific dates" event.
CREATE TABLE IF NOT EXISTS trtenanteventdate (
  eventid    bigint unsigned NOT NULL,
  event_date date            NOT NULL,
  PRIMARY KEY (eventid, event_date)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- First activity type; add the others as more mscategory rows with type TYPE_EVENT.
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime)
SELECT 'Event', 'TYPE_EVENT', 'A', 'system', now(), 'system', now() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'TYPE_EVENT');
