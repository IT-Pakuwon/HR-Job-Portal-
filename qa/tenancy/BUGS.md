# Tenancy QA - bugs and errors found (2026-12-11, test database dbtenancytest)

QA run: 52 tests, 44 pass, 8 fail (`qa/tenancy/out/report.md`). Login as tenant, SIK, SIA, SIMKB and Complaint validation / create / detail / cancel all work once the first bug below is fixed.

## Fixed during the QA

| # | Severity | Bug | Fix |
|---|---|---|---|
| 1 | **Critical** | `viewtrsik`, `viewtrsia`, `viewtrsimkb` still read `mstenant.unit` and `mstenant.floorid` (dropped). Every query on them fails: *"View 'dbtenancytest.viewtrsik' references invalid table(s) or column(s)"*. Result: the **WPS tenant dashboard and the SIK / SIA / SIMKB lists return HTTP 500**, and so does anything in the back-office that reads those views. | `database/sql/fix_tenancy_views_mysql5.sql` (views now join `msunit` by `unitid`). **Applied on the test DB. Run it on live right after `mstenant_drop_unit_columns_mysql5.sql`.** |
| 5 | **High** | `viewtrxall` could not be read: it joined `mstenant.locationid` (dropped) and read `trsifo` / `trsike` (tables that no longer exist). Nothing in the Job Portal or WPS code reads it. | Rebuilt on SIK, SIA and SIMKB in the same SQL file (23,872 rows). Applied on the test DB. |

## Open

| # | Severity | Bug | Evidence | Suggested fix |
|---|---|---|---|---|
| 2 | **High** | WPS still reads the dropped `mstenant` columns `unit`, `floorid` (and `locationid`). The unit and floor of the tenant are blank on the SIK / SIA / SIMKB detail and PDF, the sidebar, the profile and the complaint form. **A new complaint is saved with `floorid` NULL.** The (currently disabled) WPS Master Tenant screen would break too. | QA: *complaint create and show*, *tenant unit and floor are available*, *sidebar and profile show the unit* fail. Code: `ComplaintController.php:117`, `Models/Tenant.php:17-19,111,116`, `request-details`, `sia-details`, `summary-strip`, `sia/pdf`, `profile/edit`, `sidebar` views. | In the WPS `Tenant` model add `unit` / `floor` / `unitsize` accessors that read `msunit` by `unitid` (same as `TsTenant` here), and take `floorid` for complaints from the unit's floor. |
| 3 | **High** | **1,010 active tenant login accounts point to tenants that do not exist any more** (`user.refid` and `msusertenant.tenantid`; `mstenant` was rebuilt and holds only WARUNG LEKO). They still log in, but have no store. | QA: *tenant users point to existing tenants*. Old rows are in `mstenant_20261210`. | Decide: re-link the accounts to the new tenants, or deactivate them. |
| 4 | **High** | **12,649 SIK, 1 SIA and 11,222 SIMKB reference tenant ids that no longer exist.** Lists and details show them with an empty store name / unit; the permits have no store. | QA: *documents point to existing tenants*. | Same cause as 3: map old tenant ids to the new tenants (or restore the old ids). |
| 6 | **Medium** | **SIK step 2 and SIMKB step 2 have one approver, `nanalerisca`, who is inactive** (`user.status` X). After step 1 the document can never be approved. | QA: *approval rules with active approvers*. Table `msapproval`, site KK. (Step 1 lists four approvers; it works.) | Put an active approver on step 2 (Master Approval). Check live too. |
| 7 | **Medium** | The back-office **permit PDF is generated for a pending document** (SIK, SIA and SIMKB return 200). The tenant app only prints a completed document. | QA: *pending document cannot get a permit yet*. `TenantSupportController::sikPermit` (and the SIA / SIMKB twins) have no status check. | Allow the permit only for status C. |
| 8 | **Low** | `SikController::store` and `SimkbController::store` read `$data['requestalamat']` without `??`. A request that does not send that field gets *Undefined array key "requestalamat"* (HTTP 500). The browser form always sends it, so users do not hit it. | Seen in the first QA run (`SimkbController.php:124`). | Use `$data['requestalamat'] ?? null`. |
| 9 | **Low / check intent** | A tenant user can only open the documents **they created themselves**. Colleagues of the same store cannot see each other's documents. | `authorizeView()` in the WPS controllers compares `created_user`. | Confirm this is wanted; otherwise compare `tenantid` with the user's store. |

## Passed (no bug found)

- **Login as tenant:** page, username login, email login, wrong password, unknown user, empty form, inactive user refused, throttle after 5 failures, logout, guests redirected, `user.refid` ↔ `msusertenant` link.
- **SIK, SIA, SIMKB:** empty form, date rules (past start, end before start, over the site limit), another store refused, warned tenant and "not allowed" flags block, SIMKB needs the exit description for Masuk & Keluar and the event fields for an event, create (document number, approval steps, activity), detail, message (also empty message refused), owner cancel, a pending document is not printable, other requester refused.
- **Complaint:** validation, create (number, activity row), detail, list, another tenant's complaint refused.
- **Back-office:** SIK / SIA / SIMKB / Complaint lists, data and exports open; a user without the role is refused; documents created by the tenant appear; detail pages; rejecting without a reason is refused; messages; an approver can approve a SIK; complaint process / cancel rules.
- **Master data:** every active tenant has a unit; every active site has departments, work hours and a location.

## Not covered (needs a person or another tool)

- Real mail, push and GCS upload (mail is the `array` driver; file upload was not tested).
- Browser look and feel, on-screen buttons and modals.
- The WPS Master Tenant screens (their routes are disabled in WPS).
- Live data: everything above ran on `dbtenancytest`.

## Update 2026-12-11
- DONE 2026-12-11: akun tenant yatim (1.087) dan dokumen yatim (SIK 12.649, SIA 1, SIMKB 11.222 + anak) dihapus; backup tabel *_261212; script database/sql/cleanup_orphans_mysql5.sql (di live: tambah PRIMARY KEY id di tabel bck_ sebelum DELETE agar cepat). Akun nanalerisca diaktifkan. Visibilitas WPS tetap: hanya dokumen buatan sendiri (Tenant vs Tenant FO).
- FIXED #2: mstenant.unit / floorid / locationid ditambahkan lagi (database/sql/mstenant_unit_columns_mysql5.sql). unit = nama unit IFCA. Sinkron otomatis saat unit/tenant diubah.
- FIXED #7: permit hanya untuk status C/E (SIK/SIA/SIMKB back-office).
- FIXED #8: requestalamat null-safe di WPS SIK/SIMKB.
- Urutan live: mstenant_unit_columns_mysql5.sql, lalu fix_tenancy_views_mysql5.sql.
- OPEN (butuh keputusan): #3 akun tenant yatim, #4 dokumen yatim, #6 approver step 2 nanalerisca non-aktif, #9 tenant hanya lihat dokumen buatannya.

## Kode tenant (2026-12-11)
- Tahap 1: msunit.tenantid = mstenant.tenantid (kode). Tahap 2: user.refid, msusertenant.tenantid, trsik/trsia/trsimkb/tr_complaint.tenantid = kode; view memakai join tenantid. WPS + Tenancy Support ikut diubah.
- SQL: msunit_tenantid_code_mysql5.sql, tenant_code_stage2_mysql5.sql, lalu fix_tenancy_views_mysql5.sql (urutan live). Backup *_code_261212.
- BELUM (tahap 3): kategori, correspondent, history, event, warning, daily checklist, activity, violation, pin Mall Map masih id.
- ApprovalDashboardController: join tn.tenantid diperbaiki (disetujui user).
- Tahap 3 SELESAI (test DB): mstenantcategory, mstenantcorrespondent, trtenantevent, trtenanthistory, trtenantwarning, tr_dailychecklist, tr_tenantactivity, tr_tenantviolation (SQL tenant_code_stage3_mysql5.sql) + pin Mall Map pgsql7 (tenant_code_stage3_mallmap_pgsql7.sql). Baris yatim & history lama tetap angka lama. Layar log/kalender/Mall Map belum diuji di browser. Urutan live: stage1, stage2, stage3 (+mallmap), lalu fix_tenancy_views_mysql5.sql.

## QA 2026-12-15: every screen under the Tenancy Support menu

Results: `run.ps1` 51 pass / 2 skip, `qa/fitoutlog/run.ps1` 82 pass / 1 fail (test data), `qa/tenancy/menus/` 37 pass.
Menu tests: `php vendor/bin/phpunit qa/tenancy/menus/<file>.php` (each test rolls back its changes).

### Fixed
| Severity | Bug | Fix |
|---|---|---|
| Critical | Any signed-in user could call every `tenancy/master/*` endpoint, including creating tenant logins and switching tenants off. | `TenancyMasterAccess` middleware: same rights as the Master Data tabs. |
| Medium | Checker never showed who issued a tenant warning, or when (looked up by row id, stored by tenant code). | `TenantSupportCheckerController::tenantWarning()` |
| Low | Master Unit "Add Unit" threw a JavaScript error. | `partials/master-unit.blade.php` |
| Low | Status toggles returned HTTP 500 on an unknown status; list filters returned 500 on array parameters. | Validation / string checks. |

### Open
- DONE 2026-12-15: Checker TS now also accepts SIKFO / SIMBFO / SIKBFO (PDF QR and WPS app QR).
- Accepted by user 2026-12-15: a permit opened by direct link is not limited to own companies (only the lists are).
- Tenant Activity Log is 403 for an admin without ACCESSTR (intended: no admin bypass).
- Test data: PIC FO `bedriamaail` on TKK000001 has tenancy usertype SUPERADMIN, not FITOUT. (The earlier "duplicate msapproval rows" note was wrong: the rows differ by conditiontype Normal / Extend.)
- Not covered: real file upload, real mail, camera scanning, live database.

### Test setup note
WPS `phpunit.xml` forces in-memory SQLite (guard for RefreshDatabase). `TenantPortalQaTest::createApplication()` takes the database name from WPS `.env` and refuses one not ending in `test`.
