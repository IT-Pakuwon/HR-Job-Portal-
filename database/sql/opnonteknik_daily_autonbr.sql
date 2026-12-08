-- Daily Parking (doctype DPKR) name for the dashboards: the "Document" column and the doctype dropdown read ms_autonbr.doctype_descr (db_iamsystem / pgsql2).
-- The report numbers are made by OpNonTeknikDailyController itself, so this row only gives DPKR its name; the counter is not used. Idempotent.

INSERT INTO ms_autonbr (doctype, doctype_descr, year, month, number, status, created_by, created_at)
SELECT 'DPKR', 'Daily Parking', to_char(now(), 'YYYY'), to_char(now(), 'MM'), 0, 'A', 'system', now()
WHERE NOT EXISTS (SELECT 1 FROM ms_autonbr WHERE doctype = 'DPKR');
