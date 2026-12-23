-- Incident Report: one row per attached file, holds the note (caption). The file itself lives in GCS
-- and is registered in tr_attachment (pgsql2) -> attachment_id.
CREATE TABLE IF NOT EXISTS tr_incident_report_attachment (
    id            BIGSERIAL PRIMARY KEY,
    incident_id   VARCHAR(30) NOT NULL,
    attachment_id BIGINT      NOT NULL,
    note          TEXT        NULL,
    created_by    VARCHAR(50) NULL,
    created_at    TIMESTAMP   NOT NULL DEFAULT now(),
    updated_by    VARCHAR(50) NULL,
    updated_at    TIMESTAMP   NULL,
    CONSTRAINT uq_tir_att UNIQUE (attachment_id)
);
CREATE INDEX IF NOT EXISTS ix_tir_att_incident ON tr_incident_report_attachment (incident_id);

-- One note covers a whole upload (group of files). batch_id ties the files of one upload together.
ALTER TABLE tr_incident_report_attachment ADD COLUMN IF NOT EXISTS batch_id VARCHAR(40);
UPDATE tr_incident_report_attachment SET batch_id = 'L' || id WHERE batch_id IS NULL;
CREATE INDEX IF NOT EXISTS ix_tir_att_batch ON tr_incident_report_attachment (incident_id, batch_id);
