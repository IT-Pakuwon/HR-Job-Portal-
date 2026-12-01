-- Tenancy Support > Daily Checklist (mysql5 / tenancy DB). Run on dbtenancytest first, then prod. Safe to re-run.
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
