# Production database release, 30 November 2026

For moving the `JP-Demo` changes to production. The queries were generated from the
test databases and the repository scripts. **Only `3_db_iamsystem_menus.sql` has been
run** (30 November, on `db_iamsystem`, all new menus inactive). The others have not been
run or test-run.

## Before you start

1. Back up `dbtenancy`, `db_purchasing_app` and `db_iamsystem`.
2. Check that each file is run on the database named in its header.

## Run order

| Order | File | Database | When |
|---|---|---|---|
| 1 | `1_dbtenancy.sql` | `dbtenancy` (MariaDB) | Before the new code goes live |
| 2 | `1b_dbtenancy_setup_REVIEW.sql` | `dbtenancy` | After checking each value. Every line is commented out. |
| 3 | `2_db_purchasing_app.sql` | `db_purchasing_app` (PostgreSQL) | Before the new code goes live |
| 4 | `sp_process_budget_REVIEW/` | `db_purchasing_app` | Only after review (see below) |
| Done | `3_db_iamsystem_menus.sql` | `db_iamsystem` (PostgreSQL) | Already run. Switch each part on (Part E in the file) **after** its code is live |

## Important

- **Budget procedure:** the live `sp_process_budget` has no SPB or Issue handling.
  With the new code, SPB and Issue budget would likely be skipped without an error.
  Compare `sp_process_budget_test.sql` with `sp_process_budget_live.sql` before
  replacing it, because it handles budget for many documents.
  `sp_process_budget_live.sql` is the backup of the current live version.
- **Menus:** a menu whose page is not on the live server can break every page for
  users who are granted it.
- **MariaDB:** structure changes cannot be rolled back. Stop at the first error.
- **Tenant app (WPS):** run `1_dbtenancy.sql` **before** its `php artisan migrate`.
  Check `migrate:status` first. Its migrations also rename the SIMKB type
  "Masuk / Keluar" and copy the date rules to SIMKB, and they create an empty extra
  table `trcomplaint` that can be dropped afterwards.
- **Legal agreement letters:** `db_das` also lacks `ms_agreement_category` and
  `tr_agreement_letter` (see `../agreement_letter.sql` and
  `../new_agreement_pembuatan.sql`).

## Not covered by these files

- User role assignments (Tenancy Support, Data Hub, VMS, Project).
- Tenancy document numbering rows (`msautonbr`) for SIA and complaints.
- AI Search: the `pgsql9` connection and AI settings are missing from the code and `.env`.
- Blast email: add the `BLAST_MAIL_*` settings on the live server.
- BigQuery data for the OM dashboard.
