-- Purchasing DB (db_purchasing_app). Site master: tick "Fit Out" to list the site in Tenancy Support > Mall Map. Safe to re-run.
ALTER TABLE ms_site ADD COLUMN IF NOT EXISTS site_fitout boolean NOT NULL DEFAULT false;
-- the four sites that were already linked to a tenancy site
UPDATE ms_site SET site_fitout = true WHERE status = 'A' AND tenancy_site_id IS NOT NULL;
