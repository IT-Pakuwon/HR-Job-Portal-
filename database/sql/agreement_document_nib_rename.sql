-- 2026-12-10: checklist document "Sertifikat Standar" is now
-- "NIB Berbasis Risiko (disertai dengan Sertifikat Standar jika ada)".
-- Block 1 (PGSQL5 / legal DB). The id stays PERIZINAN_BERUSAHA.
-- tr_agreement_document keeps its own copy of the text, so update it too or
-- agreements already saved would still show the old name.
UPDATE ms_agreement_document
SET agreementdocument_descr = 'NIB Berbasis Risiko (disertai dengan Sertifikat Standar jika ada)', updated_at = now()
WHERE agreementdocument_id = 'PERIZINAN_BERUSAHA';

UPDATE tr_agreement_document
SET agreementdocument_descr = 'NIB Berbasis Risiko (disertai dengan Sertifikat Standar jika ada)'
WHERE agreementdocument_id = 'PERIZINAN_BERUSAHA';
