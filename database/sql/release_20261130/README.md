# Production database release, 30 November 2026

For moving the `JP-Demo` changes to production. The queries were generated from the
test databases and the repository scripts. **Only files 3, 4, 8 and Part A of file 7 have been
run** (30 November, all new menus inactive). The others have not been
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
| Done | `3_db_iamsystem_menus.sql` | `db_iamsystem` (PostgreSQL) | Already run. Switch each part on (Part E in the file) **after** its code is live |
| Done | `4_db_iamsystem_new_menus.sql` | `db_iamsystem` (PostgreSQL) | Already run. Switch the menus on (Part C) **after** the code is live |
| 5 | `5_dbtenancy_new.sql` | `dbtenancy` (MariaDB) | After file 1, before the new code goes live |
| 6 | `6_db_das_chat_notify.sql` | `db_das` (PostgreSQL) | Before the new code goes live |
| 7 | `7_db_iamsystem_vendor_evaluation.sql` | `db_iamsystem` (PostgreSQL) | Part A already run. Part B **after** the code is live |
| Done | `8_db_purchasing_app_vendor_templates.sql` | `db_purchasing_app` (PostgreSQL) | Already run |
| 9 | `9_db_iamsystem_ve_approval.sql` | `db_iamsystem` (PostgreSQL) | After checking the approvers, before Part B of file 7 |

## Important

- **SPB budget:** SPB, Issue and IM Budget changes are held back from this release,
  so `sp_process_budget` stays as it is.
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

- Violation Log categories (`mscategory` type `TYPE_VIOLATION`): none are seeded.
- Vendor evaluation: `VE` approval rules for companies and departments not listed in file 9, and `VEACCESS` user assignments.
- User role assignments (Tenancy Support, Data Hub, VMS, Project).
- Tenancy document numbering rows (`msautonbr`) for SIA and complaints.
- AI Search: the `pgsql9` connection and AI settings are missing from the code and `.env`.
- Blast email: add the `BLAST_MAIL_*` settings on the live server.
- BigQuery data for the OM dashboard.
