-- Indexes for the SIK / SIMKB approval lookups (Waiting Approval list and Tenant Support screens).
-- Database: the Tenancy MySQL/MariaDB schema (connection mysql5, e.g. dbtenancytest). Run on test first, then live.
-- Adds indexes only: no data or column changes. Safe to run again (IF NOT EXISTS is MariaDB syntax).
-- These tables are shared with the WPS tenant app; building an index can briefly hold up writes, so prefer a quiet time.

-- Check what is already there before running on live:
--   SHOW INDEX FROM trapproval; SHOW INDEX FROM trsik; SHOW INDEX FROM trsimkb;

-- a user's pending lines
ALTER TABLE trapproval ADD INDEX IF NOT EXISTS idx_trapproval_progress (progressapproval, aprvresult, doctype);

-- all approval lines of one document
ALTER TABLE trapproval ADD INDEX IF NOT EXISTS idx_trapproval_nbr_site (refnbr, siteid);

-- a document by its number
ALTER TABLE trsik ADD INDEX IF NOT EXISTS idx_sik_nbr_site (siknbr, siteid);
ALTER TABLE trsimkb ADD INDEX IF NOT EXISTS idx_simkb_nbr_site (simkbnbr, siteid);

-- trsia already has idx_sia_nbr_site (sianbr, siteid).

-- Fit Out documents (SIKFO / SIMBFO / SIKBFO), once WPS fitout_setup.sql has created the tables.
ALTER TABLE trsikfo ADD INDEX IF NOT EXISTS idx_sikfo_nbr_site (siknbr, siteid);
ALTER TABLE trsimbfo ADD INDEX IF NOT EXISTS idx_simbfo_nbr_site (simkbnbr, siteid);
ALTER TABLE trsikbfo ADD INDEX IF NOT EXISTS idx_sikbfo_nbr_site (simkbnbr, siteid);
