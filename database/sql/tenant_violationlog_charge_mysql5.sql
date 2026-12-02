-- Violation Log: Total Charge, filled when Take Action = Charge (C). NULL for a warning.
-- Run on dbtenancytest first, then prod (after tenant_violationlog_mysql5.sql). Run once.
ALTER TABLE tr_tenantviolation
  ADD COLUMN charge_amount decimal(18,2) NULL AFTER take_action;
