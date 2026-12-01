-- =====================================================================
-- Legal Agreement: more than one tenant contact (PIC) per agreement.
-- Runs against PGSQL5. Idempotent. Run it BEFORE deploying the code.
--
-- One row per contact. The primary one is also kept in tr_agreement
-- (pic_penyewa / pic_phonenumber_penyewa / pic_email_penyewa), so letters,
-- exports and reports that read those columns keep working.
-- =====================================================================

CREATE TABLE IF NOT EXISTS tr_agreement_contact (
    id             BIGSERIAL PRIMARY KEY,
    agreement_id   VARCHAR(20)  NOT NULL,
    cpny_id        VARCHAR(10),
    contact_name   VARCHAR(255),
    contact_phone  VARCHAR(255),
    contact_email  VARCHAR(255),
    is_primary     BOOLEAN      NOT NULL DEFAULT FALSE,
    sort_order     INTEGER      NOT NULL DEFAULT 0,
    status         VARCHAR(5)   NOT NULL DEFAULT 'A',
    created_by     VARCHAR(50),
    created_at     TIMESTAMP    DEFAULT now(),
    updated_by     VARCHAR(50),
    updated_at     TIMESTAMP,
    deleted_by     VARCHAR(50),
    deleted_at     TIMESTAMP
);

CREATE INDEX IF NOT EXISTS ix_tr_agreement_contact_agreement
    ON tr_agreement_contact (agreement_id) WHERE deleted_at IS NULL;

-- Existing agreements: their single contact becomes the primary row.
INSERT INTO tr_agreement_contact
    (agreement_id, cpny_id, contact_name, contact_phone, contact_email, is_primary, sort_order, status, created_by, created_at)
SELECT a.agreement_id, a.cpny_id,
       NULLIF(TRIM(a.pic_penyewa), ''),
       NULLIF(TRIM(a.pic_phonenumber_penyewa), ''),
       NULLIF(TRIM(a.pic_email_penyewa), ''),
       TRUE, 0, 'A', a.created_user, now()
FROM tr_agreement a
WHERE COALESCE(NULLIF(TRIM(a.pic_penyewa), ''), NULLIF(TRIM(a.pic_phonenumber_penyewa), ''), NULLIF(TRIM(a.pic_email_penyewa), '')) IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM tr_agreement_contact c WHERE c.agreement_id = a.agreement_id);
