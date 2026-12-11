-- trtenanthistory mirrors the tracked mstenant fields: add the new ones, drop the removed ones.
ALTER TABLE trtenanthistory
  ADD COLUMN IF NOT EXISTS picemail VARCHAR(150) NULL AFTER picphone,
  ADD COLUMN IF NOT EXISTS tenanttype VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS perusahaan_alamat VARCHAR(1000) NULL,
  ADD COLUMN IF NOT EXISTS lessee_name VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS lessee_phone VARCHAR(30) NULL,
  ADD COLUMN IF NOT EXISTS lessee_email VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS lessee_contact VARCHAR(100) NULL,
  DROP COLUMN IF EXISTS fitoutdate, DROP COLUMN IF EXISTS targetopeningdate, DROP COLUMN IF EXISTS openingdate,
  DROP COLUMN IF EXISTS pulloutdate, DROP COLUMN IF EXISTS closedate, DROP COLUMN IF EXISTS periode,
  DROP COLUMN IF EXISTS contractstatus;
