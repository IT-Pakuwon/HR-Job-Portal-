-- 2026-12-11 Hapus akun tenant & dokumen yatim (tenant sudah tidak ada di mstenant). Backup dulu. Jalankan di dbtenancy.
-- 1) BACKUP
CREATE TABLE IF NOT EXISTS msuser_261212 AS SELECT u.* FROM `user` u LEFT JOIN mstenant t ON t.id=u.refid WHERE u.usertype='TENANT' AND t.id IS NULL;
CREATE TABLE IF NOT EXISTS msusertenant_261212 AS SELECT l.* FROM msusertenant l LEFT JOIN mstenant t ON t.id=l.tenantid WHERE t.id IS NULL;
CREATE TABLE IF NOT EXISTS trsik_261212 AS SELECT d.* FROM trsik d LEFT JOIN mstenant t ON t.id=d.tenantid WHERE t.id IS NULL;
CREATE TABLE IF NOT EXISTS trsia_261212 AS SELECT d.* FROM trsia d LEFT JOIN mstenant t ON t.id=d.tenantid WHERE t.id IS NULL;
CREATE TABLE IF NOT EXISTS trsimkb_261212 AS SELECT d.* FROM trsimkb d LEFT JOIN mstenant t ON t.id=d.tenantid WHERE t.id IS NULL;
CREATE TABLE IF NOT EXISTS trapproval_261212 AS SELECT a.* FROM trapproval a WHERE (a.doctype='SIK' AND a.refnbr IN (SELECT siknbr FROM trsik_261212)) OR (a.doctype='SIA' AND a.refnbr IN (SELECT sianbr FROM trsia_261212)) OR (a.doctype='SIMKB' AND a.refnbr IN (SELECT simkbnbr FROM trsimkb_261212));
CREATE TABLE IF NOT EXISTS tractivity_261212 AS SELECT a.* FROM tractivity a WHERE (a.doctype='SIK' AND a.refnbr IN (SELECT siknbr FROM trsik_261212)) OR (a.doctype='SIA' AND a.refnbr IN (SELECT sianbr FROM trsia_261212)) OR (a.doctype='SIMKB' AND a.refnbr IN (SELECT simkbnbr FROM trsimkb_261212));
CREATE TABLE IF NOT EXISTS trmessage_261212 AS SELECT a.* FROM trmessage a WHERE (a.doctype='SIK' AND a.refnbr IN (SELECT siknbr FROM trsik_261212)) OR (a.doctype='SIA' AND a.refnbr IN (SELECT sianbr FROM trsia_261212)) OR (a.doctype='SIMKB' AND a.refnbr IN (SELECT simkbnbr FROM trsimkb_261212));
CREATE TABLE IF NOT EXISTS msattachment_261212 AS SELECT a.* FROM msattachment a WHERE (a.doctype='SIK' AND a.refnbr IN (SELECT siknbr FROM trsik_261212)) OR (a.doctype='SIA' AND a.refnbr IN (SELECT sianbr FROM trsia_261212)) OR (a.doctype='SIMKB' AND a.refnbr IN (SELECT simkbnbr FROM trsimkb_261212));

-- 2) HAPUS (anak dulu, lewat tabel backup)
DELETE FROM trapproval WHERE id IN (SELECT id FROM trapproval_261212);
DELETE FROM tractivity WHERE id IN (SELECT id FROM tractivity_261212);
DELETE FROM trmessage WHERE id IN (SELECT id FROM trmessage_261212);
DELETE FROM msattachment WHERE id IN (SELECT id FROM msattachment_261212);
DELETE FROM trsik WHERE id IN (SELECT id FROM trsik_261212);
DELETE FROM trsia WHERE id IN (SELECT id FROM trsia_261212);
DELETE FROM trsimkb WHERE id IN (SELECT id FROM trsimkb_261212);
DELETE FROM msusertenant WHERE id IN (SELECT id FROM msusertenant_261212);
DELETE FROM `user` WHERE id IN (SELECT id FROM msuser_261212);

-- 3) Aktifkan akun Bu Nana (approver step 2 SIK/SIMKB)
UPDATE `user` SET status='A' WHERE username='nanalerisca';
