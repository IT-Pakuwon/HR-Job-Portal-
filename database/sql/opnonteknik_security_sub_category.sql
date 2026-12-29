-- Daily Security > B. Incident: Sub Category per Category (db_opsys / pgsql7). Run BEFORE deploying the code. Idempotent.
BEGIN;

-- the sub categories of a category, separated by commas (Master Setup > Category)
ALTER TABLE ms_department_category ADD COLUMN IF NOT EXISTS sub_categories text;
-- the one picked on a report row (the name is kept, so renaming in the master does not change old reports)
ALTER TABLE tr_sc_daily_line ADD COLUMN IF NOT EXISTS sub_label varchar(150);

-- the categories of the Security sheet, for every company that has Security categories
INSERT INTO ms_department_category (cpny_id, department_id, category_name, sub_categories, sort_no, status, created_by, created_at)
SELECT c.cpny_id, 'SECURITY', v.name, v.subs, v.sort_no, 'A', 'system', now()
FROM (SELECT DISTINCT cpny_id FROM ms_department_position WHERE department_id = 'SECURITY') c
CROSS JOIN (VALUES
    ('Gangguan Kriminalitas', 'Penodongan, Penjambretan, Perampokan, Pembunuhan, Perkosaan, Perusakan, Pelecehan Seks', 1),
    ('Gangguan Ketertiban', 'Perselisihan, Mabuk, Perkelahian, Penertiban Pengunjung, Rusuh Massa, Bunuh Diri, Meninggal Dunia', 2),
    ('Kehilangan Barang', 'Dicopet, Ditipu, Hipnotis, Dicuri dengan Perusakan, Pencurian Barang Pengunjung, Hilang karena Tertinggal', 3),
    ('Kehilangan Barang Milik Tenant', 'Dicuri karena Lengah, Dicuri dengan Paksa, Dicuri Karyawan Sendiri', 4),
    ('Kehilangan Sanak Saudara', 'Tertinggal, Terpisah, Dibawa Orang Lain tanpa Seizin Keluarga', 5),
    ('Kelalaian Karyawan', 'Pintu Toko Tidak Terkunci, Barang Toko Tertinggal di Area Terbuka', 6)
) v(name, subs, sort_no)
ON CONFLICT (cpny_id, department_id, category_name)
DO UPDATE SET sub_categories = EXCLUDED.sub_categories, sort_no = EXCLUDED.sort_no, status = 'A', updated_by = 'system', updated_at = now();

-- the two starter categories are not on the sheet: set inactive (kept, so they can be switched on again)
UPDATE ms_department_category SET status = 'I', updated_by = 'system', updated_at = now()
WHERE department_id = 'SECURITY' AND category_name IN ('Kriminalitas', 'Kecelakaan') AND status = 'A';

COMMIT;
