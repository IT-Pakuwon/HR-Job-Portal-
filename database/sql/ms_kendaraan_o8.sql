-- Operational vehicles for company O8 (PT. Artisan Wahyu - Gandaria 8 Office Tower)
-- Shown in Parking Registration > Operational Vehicles > Name.
-- Run on db_purchasing_app (connection pgsql). Safe to run more than once:
-- an existing active O8 row for the plate is updated, otherwise a row is added.

-- 1. Update existing active O8 rows
UPDATE ms_kendaraan
SET namakendaraan = 'MOBIL OPERASIONAL BM G8 (TOYOTA KIJANG INNOVA)', typekendaraan = 'Mobil', merk_kendaraan = 'Toyota',
    pemilikkendaraan = 'MOBIL OPERASIONAL BM G8', kategori_kendaraan = 'Operational', updated_at = now()
WHERE cpny_id = 'O8' AND no_polisi = 'B 1744 DKE' AND status = 'A';

UPDATE ms_kendaraan
SET namakendaraan = 'MOTOR OPERASIONAL BM G8 (HONDA VARIO)', typekendaraan = 'Motor', merk_kendaraan = 'Honda',
    pemilikkendaraan = 'MOTOR OPERASIONAL BM G8', kategori_kendaraan = 'Operational', updated_at = now()
WHERE cpny_id = 'O8' AND no_polisi = 'B 4689 SYE' AND status = 'A';

-- 2. Add the ones that do not exist yet
INSERT INTO ms_kendaraan (cpny_id, no_polisi, namakendaraan, typekendaraan, merk_kendaraan, pemilikkendaraan, kategori_kendaraan, status, created_at)
SELECT 'O8', 'B 1744 DKE', 'MOBIL OPERASIONAL BM G8 (TOYOTA KIJANG INNOVA)', 'Mobil', 'Toyota', 'MOBIL OPERASIONAL BM G8', 'Operational', 'A', now()
WHERE NOT EXISTS (SELECT 1 FROM ms_kendaraan WHERE cpny_id = 'O8' AND no_polisi = 'B 1744 DKE' AND status = 'A');

INSERT INTO ms_kendaraan (cpny_id, no_polisi, namakendaraan, typekendaraan, merk_kendaraan, pemilikkendaraan, kategori_kendaraan, status, created_at)
SELECT 'O8', 'B 4689 SYE', 'MOTOR OPERASIONAL BM G8 (HONDA VARIO)', 'Motor', 'Honda', 'MOTOR OPERASIONAL BM G8', 'Operational', 'A', now()
WHERE NOT EXISTS (SELECT 1 FROM ms_kendaraan WHERE cpny_id = 'O8' AND no_polisi = 'B 4689 SYE' AND status = 'A');
