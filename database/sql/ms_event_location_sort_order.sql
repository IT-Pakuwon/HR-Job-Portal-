-- Event calendar: display order of locations (db_das / db_das_test). Idempotent.
-- NULL = keep the old order (row id). Set per company to control the listing.
ALTER TABLE ms_event_location ADD COLUMN IF NOT EXISTS sort_order integer;

-- PSA (Plaza Blok M): Upper Ground, 1st Floor, 6th Floor
UPDATE ms_event_location SET sort_order = v.o
FROM (VALUES
  ('Main Atrium (UG)',1),('C1, Lobby Utara (UG)',2),('C2A, Lobby Selatan (UG)',3),('C2B, Lobby Selatan (UG)',4),
  ('C3, Sisi Escalator (UG)',5),('C4, Bawah Escalator (UG)',6),('Lobby Timur (UG)',7),('Outdoor Lobby Selatan (UG)',8),
  ('C5, Depan Pintu MRT (Lt.1)',9),('C6, Depan Giordano (Lt.1)',10),('Floating Stage (Lt.6)',11)
) AS v(n,o)
WHERE ms_event_location.cpny_id = 'PSA' AND ms_event_location.event_location_name = v.n AND ms_event_location.deleted_at IS NULL;
