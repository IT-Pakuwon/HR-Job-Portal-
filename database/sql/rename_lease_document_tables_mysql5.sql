-- 2026-12-11 Rename tabel tenant: msleasetenant -> mstenantlease, msdocumenttenant -> mstenantdocument.
-- Jalankan setelah script lama yang membuat tabel ini (tenant_unit_link / tenant_lease_cleanup / tenant_history_lease), sebelum deploy kode.
RENAME TABLE msleasetenant TO mstenantlease, msdocumenttenant TO mstenantdocument;
