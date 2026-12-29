-- Incident Report Log (TIR) tables. Run on pgsql7 (db_opsys_test first, live db_opsys before deploy). Idempotent.
CREATE TABLE IF NOT EXISTS tr_incident_report (
    id                    BIGSERIAL PRIMARY KEY,
    incident_id           VARCHAR(20)  NOT NULL UNIQUE,           -- TIR + yymm + 5 digits, e.g. TIR261200001
    report_no             VARCHAR(40),                            -- Berita Acara no, e.g. GCIR - 03 / 12 / 26 (issued on full approval)
    incident_date         DATE         NOT NULL,
    cpny_id               VARCHAR(20)  NOT NULL,
    site_id               VARCHAR(50),                            -- Site picked from ms_site (pgsql); cpny_id derived from it
    department_opr_id     VARCHAR(50)  NOT NULL,                  -- Type Incident = ms_department_opr.department_opr_id (pgsql2)
    category_id           VARCHAR(50)  NOT NULL,                  -- Jenis Kejadian = ms_category.categoryid, type 'Incident_report'
    report_time           TIME,                                   -- Jam Pelaporan
    incident_time         TIME,                                   -- Waktu Kejadian
    incident_place        VARCHAR(255),
    suspect               TEXT,                                   -- Pelaku yang dicurigai
    victim_human          BOOLEAN      NOT NULL DEFAULT FALSE,    -- Korban: Manusia
    victim_human_descr    TEXT,
    victim_object         BOOLEAN      NOT NULL DEFAULT FALSE,    -- Korban: Benda
    victim_object_descr   TEXT,
    witness               TEXT,                                   -- Saksi
    chronology            TEXT,                                   -- Kronologis Kejadian
    preliminary_analysis  TEXT,                                   -- Analisa Sementara
    action_taken          TEXT,                                   -- Tindakan yang diambil
    disposition           TEXT,                                   -- Disposisi Chief Security
    status                VARCHAR(1)   NOT NULL DEFAULT 'P',      -- P open, C approved/closed, R rejected, X cancelled
    status_pekerjaan      VARCHAR(20)  NOT NULL DEFAULT 'CREATED',-- CREATED, PROGRESS, IN_APPROVAL, APPROVED, REJECTED, CANCEL
    cancel_reason         TEXT,
    created_by            VARCHAR(50),
    created_at            TIMESTAMP DEFAULT now(),
    updated_by            VARCHAR(50),
    updated_at            TIMESTAMP,
    deleted_by            VARCHAR(50),
    deleted_at            TIMESTAMP,
    follow_up_action      TEXT                                    -- Tindakan lanjutan pasca kejadian
);
CREATE INDEX IF NOT EXISTS idx_tir_cpny_date ON tr_incident_report (cpny_id, incident_date);
CREATE INDEX IF NOT EXISTS idx_tir_status ON tr_incident_report (status, status_pekerjaan);

CREATE TABLE IF NOT EXISTS tr_incident_activity (
    id                BIGSERIAL PRIMARY KEY,
    incident_id       VARCHAR(20) NOT NULL,
    activity_date     TIMESTAMP DEFAULT now(),
    summary           VARCHAR(255),
    descr             TEXT,
    status_pekerjaan  VARCHAR(20),
    created_by        VARCHAR(50),
    created_at        TIMESTAMP DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_tia_incident ON tr_incident_activity (incident_id);

-- 2026-12-23: Langkah-langkah Penyelesaian = action_taken (filled on Update Progress); new optional follow-up.
ALTER TABLE tr_incident_report ADD COLUMN IF NOT EXISTS follow_up_action TEXT;  -- Tindakan lanjutan pasca kejadian

-- 2026-12-23: Site picked from ms_site (pgsql) on the form; cpny_id is derived from the site.
ALTER TABLE tr_incident_report ADD COLUMN IF NOT EXISTS site_id VARCHAR(50);

-- 2026-12-23: Berita Acara number, issued when the report is fully approved: {site}IR - nn / MM / YY, nn runs per site per month.
ALTER TABLE tr_incident_report ADD COLUMN IF NOT EXISTS report_no VARCHAR(40);

-- 2026-12-29: Sub Category of Jenis Kejadian = ms_category.categoryid, type 'Incident_subreport' (pgsql2).
ALTER TABLE tr_incident_report ADD COLUMN IF NOT EXISTS sub_category_id VARCHAR(30);
