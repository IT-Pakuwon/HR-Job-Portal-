-- KPI Master Data > Update User: history of NPK (Employee ID) transfers for resigned-then-rehired employees.
-- Run on db_das_test first; run on live db_das before deploying.
CREATE TABLE IF NOT EXISTS tr_hr_npk_transfer (
    id               BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    old_employee_id  VARCHAR(255) NOT NULL,
    new_employee_id  VARCHAR(255) NOT NULL,
    full_name        VARCHAR(255),
    birth_date       DATE,
    identity_number  VARCHAR(50),
    old_user_id      INTEGER,
    new_user_id      INTEGER,
    rows_affected    TEXT,                 -- JSON: rows changed per table
    note             TEXT,
    transferred_by   VARCHAR(50),
    transferred_at   TIMESTAMP DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_hr_npk_transfer_old ON tr_hr_npk_transfer (old_employee_id);
CREATE INDEX IF NOT EXISTS idx_hr_npk_transfer_new ON tr_hr_npk_transfer (new_employee_id);
