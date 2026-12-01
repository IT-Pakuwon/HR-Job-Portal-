-- =====================================================================
-- 5 : LIVE tenancy database  (MariaDB, database: dbtenancy)
-- Tables for Calendar Event, Daily Checklist, Tenant Activity Log and
-- Violation Log, plus the Complaint <-> WO link.
-- Run AFTER 1_dbtenancy.sql (it creates mscategory and tr_complaint).
-- Safe to re-run. Generated 2026-11-30; it has NOT been run.
-- =====================================================================
USE dbtenancy;

-- ---------- event ----------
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

-- ---------- dailychecklist ----------
CREATE TABLE IF NOT EXISTS tr_dailychecklist (
  id                  bigint unsigned NOT NULL AUTO_INCREMENT,
  checklist_date      date          NOT NULL,          -- Date
  pic                 varchar(100)  NOT NULL,          -- PIC Checklist
  tenantid            bigint unsigned NULL,            -- Tenant Name: mstenant.id
  floorid             bigint unsigned NULL,            -- Floor: msfloor.id
  subject             varchar(200)  NOT NULL,
  description         text          NULL,              -- Deskripsi
  status              char(1)       NOT NULL DEFAULT 'O', -- O open, P in progress, D done, X cancelled
  remarks             text          NULL,
  siteids             varchar(200)  NULL,              -- who sees it: the tenant's site, else the creator's sites
  created_user        varchar(50)   NULL,
  created_datetime    datetime      NOT NULL,
  lastupdate_user     varchar(50)   NULL,
  lastupdate_datetime datetime      NULL,
  PRIMARY KEY (id),
  KEY idx_checklist_status (status, checklist_date),
  KEY idx_checklist_tenant (tenantid),
  KEY idx_checklist_creator (created_user)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per step: created, status update (with its optional note), edit, cancel.
CREATE TABLE IF NOT EXISTS tr_dailychecklist_activity (
  id               bigint unsigned NOT NULL AUTO_INCREMENT,
  checklistid      bigint unsigned NOT NULL,
  activitytype     varchar(20)   NOT NULL,             -- Created / Status / Edited / Cancel
  status_from      char(1)       NULL,
  status           char(1)       NOT NULL,             -- status after the step
  note             varchar(1000) NULL,
  created_user     varchar(50)   NULL,
  created_name     varchar(150)  NULL,
  created_datetime datetime      NOT NULL,
  PRIMARY KEY (id),
  KEY idx_checklist_activity (checklistid, id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- activitylog ----------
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

-- ---------- violationlog ----------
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

-- ---------- complaint <-> WO ----------
-- tr_wo.complaint_id already exists on db_purchasing_app (checked 2026-11-30).
ALTER TABLE tr_complaint
    ADD COLUMN IF NOT EXISTS woid VARCHAR(20) NULL AFTER status,
    ADD KEY IF NOT EXISTS idx_complaint_woid (woid);
