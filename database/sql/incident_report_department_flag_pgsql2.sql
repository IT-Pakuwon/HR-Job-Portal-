-- Incident Report (TIR): only departments flagged here are offered as Type Incident. Run on PGSQL2 BEFORE deploying the code. Idempotent.
ALTER TABLE ms_department_opr ADD COLUMN IF NOT EXISTS incident_report BOOLEAN NOT NULL DEFAULT FALSE;

UPDATE ms_department_opr SET incident_report = TRUE WHERE department_opr_id IN ('SECURITY', 'SAFETY');
