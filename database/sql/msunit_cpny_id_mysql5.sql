-- msunit.cpny_id = the company of the unit's site (mssite.cpny_id). Run on dbtenancy (mysql5).
ALTER TABLE msunit ADD COLUMN IF NOT EXISTS cpny_id VARCHAR(10) NULL AFTER siteid;
UPDATE msunit u JOIN mssite s ON s.siteid = u.siteid AND s.status = 'A'
   SET u.cpny_id = s.cpny_id
 WHERE u.cpny_id IS NULL OR u.cpny_id = '';
