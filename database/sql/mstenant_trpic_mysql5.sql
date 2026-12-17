-- Second PIC on a tenant: PIC Tenant TR (existing picname/picphone/picemail are now PIC Tenant Fit Out).
-- Run on dbtenancytest; run on live before deploy.
ALTER TABLE mstenant
  ADD COLUMN IF NOT EXISTS trpicname  VARCHAR(100) NULL AFTER picemail,
  ADD COLUMN IF NOT EXISTS trpicphone VARCHAR(30)  NULL AFTER trpicname,
  ADD COLUMN IF NOT EXISTS trpicemail VARCHAR(150) NULL AFTER trpicphone;
ALTER TABLE trtenanthistory
  ADD COLUMN IF NOT EXISTS trpicname  VARCHAR(100) NULL AFTER picemail,
  ADD COLUMN IF NOT EXISTS trpicphone VARCHAR(30)  NULL AFTER trpicname,
  ADD COLUMN IF NOT EXISTS trpicemail VARCHAR(150) NULL AFTER trpicphone;
