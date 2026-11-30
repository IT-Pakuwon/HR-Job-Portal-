-- Tenant email blast (mysql5 / tenancy DB). Run after tenant_correspondent_mysql5.sql,
-- on dbtenancytest first, then prod. Safe to re-run.
CREATE TABLE IF NOT EXISTS trtenantblast (
  id               bigint unsigned NOT NULL AUTO_INCREMENT,
  subject          varchar(200)  NOT NULL,
  body             mediumtext    NOT NULL,            -- cleaned HTML
  scope            varchar(10)   NOT NULL,            -- ALL / SELECTED tenants
  types            varchar(500)  NULL,                -- correspondent type names chosen
  from_name        varchar(100)  NULL,                -- sender as recipients see it; replies go there
  from_email       varchar(150)  NULL,
  created_user     varchar(50)   NULL,
  created_datetime datetime      NOT NULL,
  PRIMARY KEY (id),
  KEY idx_blast_user (created_user, id)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- for a table created before the sender fields were added
ALTER TABLE trtenantblast
  ADD COLUMN IF NOT EXISTS from_name  varchar(100) NULL AFTER body,
  ADD COLUMN IF NOT EXISTS from_email varchar(150) NULL AFTER from_name;

-- One row per email address of a blast.
CREATE TABLE IF NOT EXISTS trtenantblastrecipient (
  id               bigint unsigned NOT NULL AUTO_INCREMENT,
  blastid          bigint unsigned NOT NULL,
  role             char(2)       NOT NULL DEFAULT 'TO', -- TO / CC
  email            varchar(150)  NOT NULL,
  name             varchar(500)  NULL,
  tenants          text          NULL,                -- store names this address stands for
  status           char(1)       NOT NULL DEFAULT 'P', -- P waiting, I sending, S sent, F failed
  error            varchar(500)  NULL,
  sent_datetime    datetime      NULL,
  updated_datetime datetime      NULL,
  PRIMARY KEY (id),
  KEY idx_blast_status (blastid, status)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- for a table created before CC was added
ALTER TABLE trtenantblastrecipient
  ADD COLUMN IF NOT EXISTS role char(2) NOT NULL DEFAULT 'TO' AFTER blastid;
