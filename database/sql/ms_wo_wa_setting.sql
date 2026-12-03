-- WhatsApp group per company for a WO submitted from a Tenant Relation complaint ("Transfer to WO").
-- Own table, not mixed with the ticket groups (ms_wa_setting). Run on pgsql5 (db_das_test first, live before deploy).
-- cpny_id = company of the WO, or 'ALL' as the fallback group.
CREATE TABLE IF NOT EXISTS ms_wo_wa_setting (
    id          BIGSERIAL PRIMARY KEY,
    cpny_id     VARCHAR(20)  NOT NULL,
    chat_id     VARCHAR(255) NOT NULL,
    status      CHAR(1)      NOT NULL DEFAULT 'A',   -- A active, I inactive
    created_by  VARCHAR(100),
    updated_by  VARCHAR(100),
    created_at  TIMESTAMP DEFAULT now(),
    updated_at  TIMESTAMP DEFAULT now(),
    CONSTRAINT ms_wo_wa_setting_cpny_uq UNIQUE (cpny_id)
);

INSERT INTO ms_wo_wa_setting (cpny_id, chat_id, created_by) VALUES
    ('AW',  '120363432678818387@g.us', 'system'),
    ('KK',  '120363414501294494@g.us', 'system'),
    ('GPS', '120363413445010625@g.us', 'system'),
    ('PMB', '120363437230846884@g.us', 'system')
ON CONFLICT (cpny_id) DO UPDATE SET chat_id = EXCLUDED.chat_id, status = 'A', updated_at = now();
