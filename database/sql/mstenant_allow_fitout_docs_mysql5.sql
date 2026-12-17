-- Allowed documents for the Fit Out permits (set by ACCESSFITOUTADMIN / ACCESSFITOUT; 1 = allowed).
-- Run on dbtenancytest (done) and on live before deploy; the WPS app reads these columns too.
ALTER TABLE mstenant
  ADD COLUMN IF NOT EXISTS allow_sikfo  TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS allow_simbfo TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS allow_sikbfo TINYINT(1) NOT NULL DEFAULT 1;
