-- History also tracks the unit code and the Warning settings of the tenant.
ALTER TABLE trtenanthistory
  ADD COLUMN IF NOT EXISTS unitid VARCHAR(50) NULL AFTER siteid,
  ADD COLUMN IF NOT EXISTS is_warned TINYINT(1) NULL,
  ADD COLUMN IF NOT EXISTS warning_reason VARCHAR(500) NULL,
  ADD COLUMN IF NOT EXISTS allow_sik TINYINT(1) NULL,
  ADD COLUMN IF NOT EXISTS allow_sia TINYINT(1) NULL,
  ADD COLUMN IF NOT EXISTS allow_simkb_in TINYINT(1) NULL,
  ADD COLUMN IF NOT EXISTS allow_simkb_out TINYINT(1) NULL,
  ADD COLUMN IF NOT EXISTS allow_simkb_inout TINYINT(1) NULL;
