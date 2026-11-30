-- =====================================================================
-- 1 of 3 : LIVE tenancy database  (MariaDB, database: dbtenancy)
--
-- BEFORE RUNNING
--   * Back up the database:  mysqldump dbtenancy > dbtenancy_before.sql
--   * Run the whole file in order, once. Stop at the first error.
--   * Structure changes in MariaDB cannot be rolled back.
--   * Generated 2026-11-30 from dbtenancytest and the repo scripts.
--     It has NOT been test-run.
-- =====================================================================
USE dbtenancy;

-- ---------------------------------------------------------------------
-- Step 1. Category master (needed by the following steps)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `mscategory` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mscategory_type_name_unique` (`type`,`name`),
  KEY `mscategory_type_index` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Step 2. Complaint categories (copied from test)
-- ---------------------------------------------------------------------
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'APAR', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'APAR');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Billing', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Billing');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'CCTV Request', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'CCTV Request');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Ceiling/Wall/Floor', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Ceiling/Wall/Floor');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Cleanliness', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Cleanliness');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Common Area', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Common Area');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Crowd Control', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Crowd Control');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Electrical', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Electrical');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Gas Detector', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Gas Detector');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Gate/Barrier Error', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Gate/Barrier Error');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Glass Door', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Glass Door');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'HVAC', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'HVAC');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Leakage', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Leakage');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Noise & Disturbance', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Noise & Disturbance');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Others', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Others');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Parking', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Parking');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Parking Access', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Parking Access');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Pest', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Pest');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Plumbing', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Plumbing');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Rolling Door', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Rolling Door');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Safety Concern', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Safety Concern');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Security', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Security');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Security Response', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Security Response');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Waste Collection', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Waste Collection');
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'Water Meter', 'Complaint', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM mscategory WHERE type = 'Complaint' AND name = 'Water Meter');

-- ---------------------------------------------------------------------
-- Step 3. Tenant warning
-- ---------------------------------------------------------------------
-- from database/sql/tenant_warning_mysql5.sql
-- Tenant Warning + allowed documents (mysql5 / tenancy DB). Run on dbtenancytest first, then prod.
-- allow_simkb_in / _out / _inout map to mssimkbtype Masuk / Keluar / Masuk & Keluar (independent). Defaults keep every existing tenant fully allowed.
ALTER TABLE mstenant
  ADD COLUMN IF NOT EXISTS is_warned      tinyint(1)   NOT NULL DEFAULT 0 AFTER status,
  ADD COLUMN IF NOT EXISTS warning_reason varchar(500) NULL     AFTER is_warned,
  ADD COLUMN IF NOT EXISTS allow_sik      tinyint(1)   NOT NULL DEFAULT 1 AFTER warning_reason,
  ADD COLUMN IF NOT EXISTS allow_sia      tinyint(1)   NOT NULL DEFAULT 1 AFTER allow_sik,
  ADD COLUMN IF NOT EXISTS allow_simkb_in    tinyint(1) NOT NULL DEFAULT 1 AFTER allow_sia,
  ADD COLUMN IF NOT EXISTS allow_simkb_out   tinyint(1) NOT NULL DEFAULT 1 AFTER allow_simkb_in,
  ADD COLUMN IF NOT EXISTS allow_simkb_inout tinyint(1) NOT NULL DEFAULT 1 AFTER allow_simkb_out;

CREATE TABLE IF NOT EXISTS trtenantwarning (
  id                bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenantid          bigint NOT NULL,
  reason            varchar(500) NOT NULL,
  status            char(1) NOT NULL DEFAULT 'A',   -- A = active, C = cleared
  issued_user       varchar(50) NOT NULL,
  issued_datetime   datetime NOT NULL,
  cleared_user      varchar(50) NULL,
  cleared_datetime  datetime NULL,
  clear_reason      varchar(500) NULL,
  KEY idx_tenant (tenantid, status)
);

-- ---------------------------------------------------------------------
-- Step 4. Extra tenant fields
-- ---------------------------------------------------------------------
-- from database/sql/tenant_master_fields_mysql5.sql
-- Master Tenant extra fields (mysql5 / tenancy DB). Run on dbtenancytest first, then prod. Safe to re-run.
-- Run after tenant_warning_mysql5.sql. All new columns are optional, so existing rows and the WPS app are unaffected.
ALTER TABLE mstenant
  ADD COLUMN IF NOT EXISTS unittype       varchar(30)   NULL AFTER unit,            -- "Type": Occupied / Fit Out / Vacant
  ADD COLUMN IF NOT EXISTS typestatus     varchar(50)   NULL AFTER unittype,        -- "Type Status": Tenant Upcoming / Renovasi / Pullout / ...
  ADD COLUMN IF NOT EXISTS periode        char(7)       NULL AFTER typestatus,      -- YYYY-MM
  ADD COLUMN IF NOT EXISTS unitsize       decimal(12,2) NULL AFTER periode,         -- m2
  ADD COLUMN IF NOT EXISTS brandorigin    varchar(100)  NULL AFTER unitsize,
  ADD COLUMN IF NOT EXISTS brandtype      varchar(30)   NULL AFTER brandorigin,     -- Local / International
  ADD COLUMN IF NOT EXISTS contractstatus varchar(30)   NULL AFTER brandtype,       -- Active / Pending / Expired
  ADD COLUMN IF NOT EXISTS perusahaan     varchar(255)  NULL AFTER contractstatus;

-- Form rules (keep the Type names 'Fit Out', 'Occupied' and 'Vacant' as they are): Fit Out requires the
-- first two, Occupied requires openingdate, Vacant requires pulloutdate, closedate is filled when
-- "Close ?" is ticked.
ALTER TABLE mstenant
  ADD COLUMN IF NOT EXISTS fitoutdate        date NULL AFTER typestatus,
  ADD COLUMN IF NOT EXISTS targetopeningdate date NULL AFTER fitoutdate,
  ADD COLUMN IF NOT EXISTS openingdate       date NULL AFTER targetopeningdate,
  ADD COLUMN IF NOT EXISTS pulloutdate       date NULL AFTER openingdate,
  ADD COLUMN IF NOT EXISTS closedate         date NULL AFTER pulloutdate;

-- "Type" choices are mscategory rows with type = 'Tenant Type'. mstenant.unittype stores the name.
ALTER TABLE mstenant MODIFY COLUMN unittype varchar(100) NULL;

-- Keep the name 'Vacant' as it is: choosing it sets the tenant's status to Vacant.
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime)
SELECT s.name, 'Tenant Type', 'A', 'system', NOW(), 'system', NOW()
FROM (
  SELECT 1 AS seq, 'Occupied' AS name
  UNION ALL SELECT 2, 'Fit Out'
  UNION ALL SELECT 3, 'Vacant'
) s
WHERE NOT EXISTS (SELECT 1 FROM mscategory c WHERE c.type = 'Tenant Type' AND c.name = s.name)
ORDER BY s.seq;

-- Tenants already marked Vacant show it in "Type" too.
UPDATE mstenant SET unittype = 'Vacant' WHERE status = 'V' AND unittype IS NULL;

-- A tenant can have several categories (mscategory rows with type = 'Tenant').
CREATE TABLE IF NOT EXISTS mstenantcategory (
  tenantid   bigint unsigned NOT NULL,
  categoryid bigint unsigned NOT NULL,
  PRIMARY KEY (tenantid, categoryid),
  KEY idx_category (categoryid)
);

-- Starter categories. Add the rest in Organization > Category with type "Tenant".
INSERT INTO mscategory (name, type, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime)
SELECT s.name, 'Tenant', 'A', 'system', NOW(), 'system', NOW()
FROM (
  SELECT 'Automotive' AS name
  UNION ALL SELECT 'Bag and Shoes'
  UNION ALL SELECT 'Beauty, Wellness and Health'
  UNION ALL SELECT 'Department Store'
  UNION ALL SELECT 'Electronics and Gadgets'
  UNION ALL SELECT 'Entertainment'
  UNION ALL SELECT 'Fashion'
  UNION ALL SELECT 'Food & Beverages'
  UNION ALL SELECT 'Hobbies, Stationary and Books'
  UNION ALL SELECT 'Home & Furnishing'
  UNION ALL SELECT 'Jewelry, Watches, Optical and Accessories'
  UNION ALL SELECT 'Services'
  UNION ALL SELECT 'Sport Fashion'
  UNION ALL SELECT 'Supermarket'
  UNION ALL SELECT 'Toys and Maternity'
) s
WHERE NOT EXISTS (SELECT 1 FROM mscategory c WHERE c.type = 'Tenant' AND c.name = s.name);

-- ---------------------------------------------------------------------
-- Step 5. Tenant PIC fields (no script existed; copied from test)
-- ---------------------------------------------------------------------
ALTER TABLE mstenant
  ADD COLUMN IF NOT EXISTS picname  varchar(100) NULL AFTER perusahaan,
  ADD COLUMN IF NOT EXISTS picphone varchar(30)  NULL AFTER picname;

-- ---------------------------------------------------------------------
-- Step 6. Tenant correspondents
-- ---------------------------------------------------------------------
-- from database/sql/tenant_correspondent_mysql5.sql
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

-- ---------------------------------------------------------------------
-- Step 7. Tenant history (needs steps 1-5)
-- ---------------------------------------------------------------------
-- from database/sql/tenant_history_mysql5.sql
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

-- ---------------------------------------------------------------------
-- Step 8. Tenant email blast
-- ---------------------------------------------------------------------
-- from database/sql/tenant_blast_mysql5.sql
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

-- ---------------------------------------------------------------------
-- Step 9. SIMKB: outgoing work description
-- ---------------------------------------------------------------------
ALTER TABLE trsimkb ADD COLUMN IF NOT EXISTS workdescription_keluar text NULL AFTER workdescription;

-- ---------------------------------------------------------------------
-- Step 10. Complaints (final structure from test)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tr_complaint` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `complaintnbr` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `complaintdate` datetime NOT NULL,
  `siteid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenantid` bigint(20) unsigned NOT NULL,
  `floorid` bigint(20) unsigned DEFAULT NULL,
  `categoryid` bigint(20) unsigned NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'C',
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  `resolved_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trcomplaint_complaintnbr_unique` (`complaintnbr`),
  KEY `trcomplaint_siteid_index` (`siteid`),
  KEY `trcomplaint_tenantid_index` (`tenantid`),
  KEY `trcomplaint_categoryid_index` (`categoryid`),
  KEY `trcomplaint_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tr_complaint_activity` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `complaintnbr` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siteid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activitytype` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activity_date` datetime DEFAULT NULL,
  `activity` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activity_description` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_complaint` (`complaintnbr`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Step 11. Checker TS check in / check out (final structure from test)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tr_ts_checkinout` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `doctype` varchar(10) NOT NULL,
  `ref_id` bigint(20) unsigned NOT NULL,
  `ref_nbr` varchar(20) NOT NULL,
  `action` varchar(3) NOT NULL,
  `post` varchar(10) NOT NULL DEFAULT 'POSKO',
  `checked_by` varchar(50) NOT NULL,
  `checked_at` datetime NOT NULL DEFAULT current_timestamp(),
  `notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_tr_ts_checkinout_ref` (`doctype`,`ref_id`,`checked_at`),
  KEY `ix_tr_ts_checkinout_post` (`doctype`,`ref_id`,`post`,`checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Step 12. SIA (event permit)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `trsia` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sianbr` varchar(13) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siadate` datetime DEFAULT NULL,
  `departmentid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siteid` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `companyid` bigint(20) NOT NULL,
  `locationid` bigint(20) NOT NULL,
  `tenantid` bigint(20) NOT NULL,
  `requestname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestpenanggungjawab` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestalamat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestphone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestemail` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `startdate` date DEFAULT NULL,
  `enddate` date DEFAULT NULL,
  `starttime` time DEFAULT NULL,
  `endtime` time DEFAULT NULL,
  `eventtype` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eventlocation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eventguests` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `coordinatorname` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `picsecurity` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `picengineering` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organizername` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organizerpic` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agreeterms` tinyint(1) NOT NULL DEFAULT 0,
  `extendstartdate` date DEFAULT NULL,
  `extendenddate` date DEFAULT NULL,
  `totalextend` int(11) DEFAULT NULL,
  `status` varchar(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_datetime` datetime DEFAULT NULL,
  `lastupdate_user` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdate_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_sia_nbr_site` (`sianbr`,`siteid`),
  KEY `idx_sia_creator` (`created_user`),
  KEY `idx_sia_tenant` (`tenantid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

CREATE OR REPLACE VIEW `viewtrsia` AS select `sia`.`id` AS `id`,`sia`.`sianbr` AS `sianbr`,`sia`.`siadate` AS `siadate`,`sia`.`departmentid` AS `departmentid`,`dept`.`departmentname` AS `departmentname`,`sia`.`siteid` AS `siteid`,`site`.`sitename` AS `sitename`,`sia`.`companyid` AS `companyid`,`cpny`.`companyname` AS `companyname`,`sia`.`locationid` AS `locationid`,`loc`.`locationname` AS `locationname`,`sia`.`tenantid` AS `tenantid`,`tenant`.`storename` AS `storename`,`fl`.`floor` AS `floor`,`tenant`.`unit` AS `unit`,coalesce(`sia`.`requestname`,`sia`.`requestpenanggungjawab`) AS `requestname`,`sia`.`requestpenanggungjawab` AS `requestpenanggungjawab`,`sia`.`requestalamat` AS `requestalamat`,`sia`.`requestphone` AS `requestphone`,`sia`.`requestemail` AS `requestemail`,`sia`.`startdate` AS `startdate`,`sia`.`enddate` AS `enddate`,`sia`.`starttime` AS `starttime`,`sia`.`endtime` AS `endtime`,`sia`.`eventtype` AS `eventtype`,`sia`.`eventlocation` AS `eventlocation`,`sia`.`eventguests` AS `eventguests`,`sia`.`coordinatorname` AS `coordinatorname`,`sia`.`picsecurity` AS `picsecurity`,`sia`.`picengineering` AS `picengineering`,`sia`.`organizername` AS `organizername`,`sia`.`organizerpic` AS `organizerpic`,replace(`sia`.`catatan`,'\n',' ') AS `catatan`,`sia`.`agreeterms` AS `agreeterms`,`sia`.`extendstartdate` AS `extendstartdate`,`sia`.`extendenddate` AS `extendenddate`,`sia`.`totalextend` AS `totalextend`,`sia`.`status` AS `status`,`sia`.`created_user` AS `created_user`,`sia`.`created_datetime` AS `created_datetime`,`sia`.`lastupdate_user` AS `lastupdate_user`,`sia`.`lastupdate_datetime` AS `lastupdate_datetime` from ((((((`trsia` `sia` left join `msdepartment` `dept` on(`sia`.`departmentid` = `dept`.`departmentid` and `sia`.`siteid` = `dept`.`siteid`)) left join `mscompany` `cpny` on(`sia`.`companyid` = `cpny`.`id`)) left join `mssite` `site` on(`sia`.`siteid` = `site`.`siteid`)) left join `mslocation` `loc` on(`sia`.`locationid` = `loc`.`id`)) left join `mstenant` `tenant` on(`sia`.`tenantid` = `tenant`.`id`)) left join `msfloor` `fl` on(`tenant`.`floorid` = `fl`.`id`)) where `dept`.`doctype` = 'SIA';

-- ---------------------------------------------------------------------
-- Step 13. SIA document type
-- ---------------------------------------------------------------------
INSERT INTO msdoctype (doctype, documentname, status, created_user, created_datetime, lastupdate_user, lastupdate_datetime) SELECT 'SIA', 'Izin Acara', 'A', 'system', NOW(), 'system', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM msdoctype WHERE doctype = 'SIA');

-- ---------------------------------------------------------------------
-- Check afterwards: expect 12 names, then mstenant = 22 and trsimkb = 1
-- ---------------------------------------------------------------------
SELECT table_name FROM information_schema.tables WHERE table_schema = 'dbtenancy' AND table_name IN
  ('mscategory','mstenantcategory','mstenantcorrespondent','trtenanthistory','trtenantblast','trtenantblastrecipient','trtenantwarning',
   'tr_complaint','tr_complaint_activity','tr_ts_checkinout','trsia','viewtrsia') ORDER BY 1;
SELECT table_name, COUNT(*) FROM information_schema.columns WHERE table_schema = 'dbtenancy' AND ((table_name = 'mstenant' AND column_name IN
  ('unittype','typestatus','fitoutdate','targetopeningdate','openingdate','pulloutdate','closedate','periode','unitsize','brandorigin','brandtype','contractstatus','perusahaan','picname','picphone',
   'is_warned','warning_reason','allow_sik','allow_sia','allow_simkb_in','allow_simkb_out','allow_simkb_inout')) OR (table_name = 'trsimkb' AND column_name = 'workdescription_keluar')) GROUP BY table_name;
