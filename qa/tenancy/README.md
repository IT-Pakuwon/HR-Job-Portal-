# Tenancy QA

Full-function QA for the tenant flows. **Test database only** (`dbtenancytest`); mail is never sent.

| Area | Where | What it checks |
|---|---|---|
| Login as tenant | `wps/TenantPortalQaTest.php` | username / email login, wrong / unknown / empty / inactive user, rate limit, logout, guest redirect, user ↔ tenant link (`user.refid`, `msusertenant`) |
| SIK / SIA / SIMKB | `wps/TenantPortalQaTest.php` | form validation, date rules, other store refused, warned / not-allowed tenant blocked, create → approval steps + activity, detail, message, cancel, print only when completed, other requester refused |
| Complaint | `wps/TenantPortalQaTest.php` | validation, create, floor, activity row, detail, other tenant refused |
| Back-office | `backoffice/BackofficeQaTest.php` | lists, data, exports, role refusal, tenant documents visible, detail, permit, reject needs a reason, message, approve, complaint flow |
| Database health | `backoffice/BackofficeQaTest.php` | views readable, tenants ↔ units, login accounts ↔ tenants, documents ↔ tenants, approval rules and approvers, site setup |

## Run

```
powershell -File qa/tenancy/run.ps1          # everything; QA documents are removed at the end
powershell -File qa/tenancy/run.ps1 -Keep    # keep them to look at them in the apps
```

Result: `qa/tenancy/out/report.md` (PASS / FAIL / SKIP per test, and the reason of each failure).
Each run starts with the tenant side (creates documents tagged `QA-<date>-<time>`, lists them in `out/state.json`), then the back-office side continues with the same documents and finally removes them.

## The QA tenant user

`tenant.leko` / `Tenant@12345` (also logs in with `tenant.leko@example.test`), tenant WARUNG LEKO (`mstenant.id` 2209, site KK).
Rows: `user` (usertype TENANT, `refid` = 2209, `refdefault` = 1) and `msusertenant` (`userid`, `tenantid` = 2209).

## Backup

Before the QA user was added: `user_tenant_bak_20261211` (the 1087 `user` rows with usertype TENANT) and `msusertenant_bak_20261211` (all 1087 rows), in `dbtenancytest`.
