-- Indexes for Penilaian Vendor (Evaluasi Vendor) Jobs list. Safe to re-run.

-- Purchasing DB (pgsql): run on test (db_purchasing_app_test2) and live
CREATE INDEX IF NOT EXISTS idx_tr_vendor_perfomance_source ON tr_vendor_perfomance (vendor_perfomance_type, ponbr, cpny_id) WHERE deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS idx_tr_vendor_perfomance_status ON tr_vendor_perfomance (status) WHERE deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS idx_tr_po_spk_end ON tr_po (spkendtworkingdate) WHERE potype = 'SPK' AND deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS idx_tr_kontrak_end ON tr_kontrak (enddate) WHERE deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS idx_tr_sppb_sppbid ON tr_sppb (sppbid);
CREATE INDEX IF NOT EXISTS idx_tr_sppj_sppjid ON tr_sppj (sppjid);

-- IAM DB (pgsql2): run on test (db_iamsystem_test2) and live
CREATE INDEX IF NOT EXISTS idx_tr_approval_user_doctype ON tr_approval (aprv_username, aprv_doctype);
