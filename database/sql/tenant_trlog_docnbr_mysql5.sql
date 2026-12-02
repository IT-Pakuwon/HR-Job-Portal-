-- TR Log document numbers: Violation Log VIO + yymm + 5 digits (VIO261200001), Tenant Activity Log TAC (TAC261200001).
-- Run on dbtenancytest first, then prod. Run once. Existing rows are numbered by month of creation, oldest first.
ALTER TABLE tr_tenantviolation ADD COLUMN docnbr varchar(20) NULL AFTER id;
ALTER TABLE tr_tenantactivity  ADD COLUMN docnbr varchar(20) NULL AFTER id;

UPDATE tr_tenantviolation v JOIN (
  SELECT a.id, COUNT(*) rn FROM tr_tenantviolation a JOIN tr_tenantviolation b
    ON DATE_FORMAT(a.created_datetime, '%y%m') = DATE_FORMAT(b.created_datetime, '%y%m') AND b.id <= a.id
  GROUP BY a.id
) n ON n.id = v.id
SET v.docnbr = CONCAT('VIO', DATE_FORMAT(v.created_datetime, '%y%m'), LPAD(n.rn, 5, '0'));

UPDATE tr_tenantactivity v JOIN (
  SELECT a.id, COUNT(*) rn FROM tr_tenantactivity a JOIN tr_tenantactivity b
    ON DATE_FORMAT(a.created_datetime, '%y%m') = DATE_FORMAT(b.created_datetime, '%y%m') AND b.id <= a.id
  GROUP BY a.id
) n ON n.id = v.id
SET v.docnbr = CONCAT('TAC', DATE_FORMAT(v.created_datetime, '%y%m'), LPAD(n.rn, 5, '0'));

ALTER TABLE tr_tenantviolation ADD UNIQUE KEY uq_tenantviolation_docnbr (docnbr);
ALTER TABLE tr_tenantactivity  ADD UNIQUE KEY uq_tenantactivity_docnbr (docnbr);
