-- Daily Parking tables renamed: tr_pkr* -> tr_pkr_daily*  (tr_pkr -> tr_pkr_daily, tr_pkr_manpower -> tr_pkr_daily_manpower, ...).
-- Only needed on a database that already has the old names; opnonteknik_daily.sql now creates the new names directly. Safe to run again.
DO $$
DECLARE t text;
BEGIN
  FOREACH t IN ARRAY ARRAY['', '_manpower', '_manpower_note', '_value', '_stat', '_equipment'] LOOP
    IF to_regclass('public.tr_pkr' || t) IS NOT NULL AND to_regclass('public.tr_pkr_daily' || t) IS NULL THEN
      EXECUTE format('ALTER TABLE tr_pkr%s RENAME TO tr_pkr_daily%s', t, t);
    END IF;
    IF to_regclass('public.tr_pkr' || t || '_id_seq') IS NOT NULL AND to_regclass('public.tr_pkr_daily' || t || '_id_seq') IS NULL THEN
      EXECUTE format('ALTER SEQUENCE tr_pkr%s_id_seq RENAME TO tr_pkr_daily%s_id_seq', t, t);
    END IF;
  END LOOP;
  FOREACH t IN ARRAY ARRAY['ux_tr_pkr_live', 'ux_tr_pkr_docno', 'ux_tr_pkr_manpower', 'ux_tr_pkr_manpower_note', 'ux_tr_pkr_value', 'ux_tr_pkr_stat', 'ux_tr_pkr_equipment', 'tr_pkr_pkey', 'tr_pkr_manpower_pkey', 'tr_pkr_manpower_note_pkey', 'tr_pkr_value_pkey', 'tr_pkr_stat_pkey', 'tr_pkr_equipment_pkey'] LOOP
    IF to_regclass('public.' || t) IS NOT NULL THEN
      EXECUTE format('ALTER INDEX %I RENAME TO %I', t, regexp_replace(t, 'tr_pkr', 'tr_pkr_daily'));
    END IF;
  END LOOP;
END $$;
