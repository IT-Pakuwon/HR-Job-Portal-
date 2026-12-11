-- mstenant no longer copies the unit size: it comes from msunit (by unitid). unit, floorid and locationid stay (see mstenant_unit_columns_mysql5.sql).
-- Run on dbtenancy (mysql5) AFTER the code is deployed.
ALTER TABLE mstenant
  DROP COLUMN IF EXISTS unitsize;
