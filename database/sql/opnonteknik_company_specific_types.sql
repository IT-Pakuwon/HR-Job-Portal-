-- Operation Non Teknik > Daily Parking: some Quantity / Income items belong to certain companies only.
--   Selfvalet, VIP/Premium (Valet)          -> AW only
--   Cititrans - Bandara / - Bandung (Misc)  -> GPS and PSA only
-- Other companies get them switched off (status 'I'), not deleted, so old reports keep their numbers and labels.
-- Run on the same database as ms_parking_type (the SQL of opnonteknik_masters.sql). Safe to run again.

UPDATE ms_parking_type c SET status = 'I', updated_by = 'system', updated_at = now()
FROM ms_parking_type h
WHERE c.parent_id = h.id AND h.parent_id IS NULL AND c.status <> 'I'
  AND (
        (c.type_name IN ('Selfvalet', 'VIP/Premium') AND c.cpny_id <> 'AW')
     OR (c.type_name LIKE 'Cititrans%' AND c.cpny_id NOT IN ('GPS', 'PSA'))
  );
