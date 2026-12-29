-- Incident Report (TIR): Security Jenis Kejadian + Sub Category. Run on PGSQL2. Idempotent.
-- Type Incident = ms_department_opr.department_opr_id 'SECURITY'. Sub category: type 'Incident_subreport', groups = parent categoryid.
-- Also run the sub_category_id ALTER at the end of tr_incident_report_pgsql7.sql (PGSQL7).

INSERT INTO ms_category (doctype, categoryid, category_name, groups, type, status, created_by, created_at)
SELECT 'TIR', v.id, v.name, 'SECURITY', 'Incident_report', 'A', 'system', now()
FROM (VALUES ('SEC_KRIMINAL', 'Gangguan Kriminalitas'),
             ('SEC_KETERTIBAN', 'Gangguan Ketertiban'),
             ('SEC_HILANG', 'Kehilangan Barang'),
             ('SEC_HILANG_TENANT', 'Kehilangan Barang Milik Tenant'),
             ('SEC_HILANG_KELUARGA', 'Kehilangan Sanak Saudara'),
             ('SEC_LALAI', 'Kelalaian Karyawan')) AS v(id, name)
WHERE NOT EXISTS (SELECT 1 FROM ms_category c WHERE c.categoryid = v.id AND c.type = 'Incident_report');

INSERT INTO ms_category (doctype, categoryid, category_name, groups, type, status, created_by, created_at)
SELECT 'TIR', v.id, v.name, v.parent, 'Incident_subreport', 'A', 'system', now()
FROM (VALUES ('TIRSUB0001', 'Penodongan', 'SEC_KRIMINAL'),
             ('TIRSUB0002', 'Penjambretan', 'SEC_KRIMINAL'),
             ('TIRSUB0003', 'Perampokan', 'SEC_KRIMINAL'),
             ('TIRSUB0004', 'Pembunuhan', 'SEC_KRIMINAL'),
             ('TIRSUB0005', 'Perkosaan', 'SEC_KRIMINAL'),
             ('TIRSUB0006', 'Perusakan', 'SEC_KRIMINAL'),
             ('TIRSUB0007', 'Pelecehan Seks', 'SEC_KRIMINAL'),
             ('TIRSUB0008', 'Perselisihan', 'SEC_KETERTIBAN'),
             ('TIRSUB0009', 'Mabuk', 'SEC_KETERTIBAN'),
             ('TIRSUB0010', 'Perkelahian', 'SEC_KETERTIBAN'),
             ('TIRSUB0011', 'Penertiban Pengunjung', 'SEC_KETERTIBAN'),
             ('TIRSUB0012', 'Rusuh Massa', 'SEC_KETERTIBAN'),
             ('TIRSUB0013', 'Bunuh Diri', 'SEC_KETERTIBAN'),
             ('TIRSUB0014', 'Meninggal Dunia', 'SEC_KETERTIBAN'),
             ('TIRSUB0015', 'Dicopet', 'SEC_HILANG'),
             ('TIRSUB0016', 'Ditipu', 'SEC_HILANG'),
             ('TIRSUB0017', 'Hipnotis', 'SEC_HILANG'),
             ('TIRSUB0018', 'Dicuri dengan Perusakan', 'SEC_HILANG'),
             ('TIRSUB0019', 'Pencurian Barang Pengunjung', 'SEC_HILANG'),
             ('TIRSUB0020', 'Hilang karena Tertinggal', 'SEC_HILANG'),
             ('TIRSUB0021', 'Dicuri karena Lengah', 'SEC_HILANG_TENANT'),
             ('TIRSUB0022', 'Dicuri dengan Paksa', 'SEC_HILANG_TENANT'),
             ('TIRSUB0023', 'Dicuri Karyawan Sendiri', 'SEC_HILANG_TENANT'),
             ('TIRSUB0024', 'Tertinggal', 'SEC_HILANG_KELUARGA'),
             ('TIRSUB0025', 'Terpisah', 'SEC_HILANG_KELUARGA'),
             ('TIRSUB0026', 'Dibawa Orang Lain tanpa Seizin Keluarga', 'SEC_HILANG_KELUARGA'),
             ('TIRSUB0027', 'Pintu Toko Tidak Terkunci', 'SEC_LALAI'),
             ('TIRSUB0028', 'Barang Toko Tertinggal di Area Terbuka', 'SEC_LALAI')) AS v(id, name, parent)
WHERE NOT EXISTS (SELECT 1 FROM ms_category c WHERE c.categoryid = v.id AND c.type = 'Incident_subreport');

-- Optional: the old starter categories have no Type Incident, so they also show under Security. To hide them:
-- UPDATE ms_category SET status = 'I' WHERE type = 'Incident_report' AND categoryid IN ('PENCURIAN','KEBAKARAN','KECELAKAAN','PERKELAHIAN','VANDALISME','LAINNYA');
