-- History also tracks the lease data (msleasetenant) of the tenant.
ALTER TABLE trtenanthistory
  ADD COLUMN IF NOT EXISTS lease_start DATE NULL,
  ADD COLUMN IF NOT EXISTS lease_end DATE NULL,
  ADD COLUMN IF NOT EXISTS lease_months INT NULL,
  ADD COLUMN IF NOT EXISTS negotiation_note VARCHAR(500) NULL,
  ADD COLUMN IF NOT EXISTS memo_no VARCHAR(60) NULL,
  ADD COLUMN IF NOT EXISTS memo_date DATE NULL,
  ADD COLUMN IF NOT EXISTS handover_date DATE NULL,
  ADD COLUMN IF NOT EXISTS project_start DATE NULL,
  ADD COLUMN IF NOT EXISTS project_weeks INT NULL,
  ADD COLUMN IF NOT EXISTS project_end DATE NULL,
  ADD COLUMN IF NOT EXISTS pic_fo VARCHAR(50) NULL;
