-- 2026-12-11 Stage 3: ms_mall_map_pin.tenant_id menyimpan mstenant.tenantid (kode) bukan id. Jalankan di DB Mall Map (db_opsys_test / live).
-- Kode dipetakan lewat dbtenancy: UPDATE manual per baris, mis. UPDATE ms_mall_map_pin SET tenant_id = 'TKK000001' WHERE tenant_id = '2209';
CREATE TABLE IF NOT EXISTS ms_mall_map_pin_code_261212 AS SELECT * FROM ms_mall_map_pin;
ALTER TABLE ms_mall_map_pin ALTER COLUMN tenant_id TYPE VARCHAR(20) USING tenant_id::varchar;
