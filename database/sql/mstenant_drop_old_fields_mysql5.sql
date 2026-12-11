-- Old tenant fields no longer used (form, list, history).
ALTER TABLE mstenant
  DROP COLUMN IF EXISTS contractstatus, DROP COLUMN IF EXISTS periode, DROP COLUMN IF EXISTS closedate,
  DROP COLUMN IF EXISTS fitoutdate, DROP COLUMN IF EXISTS targetopeningdate,
  DROP COLUMN IF EXISTS openingdate, DROP COLUMN IF EXISTS pulloutdate;
