# WPS manual QA (browser) - login `tenant.leko` / `Tenant@12345`, store WARUNG LEKO, site KK
Test DB only. Automated part: `powershell -File qa/tenancy/wps-only.ps1` (or `run.ps1` for both apps).

## 1. Login
- [ ] Login with username, and with `tenant.leko@example.test`
- [ ] Wrong password / unknown user / empty fields show an error
- [ ] 6th wrong try is rate limited; logout returns to login; opening /sik as guest goes to login
## 2. Profile & sidebar
- [ ] Store name, Unit (IFCA unit name), Floor show correctly
## 3. SIK (work permit)
- [ ] Empty form -> errors; end date before start date -> error
- [ ] Create -> number SIK..., status Waiting, approval steps + activity shown
- [ ] Message: empty refused, text saved; attach a file
- [ ] Edit / cancel works only on your own document; print is refused until status Completed
- [ ] Extend only after approval, by the creator
## 4. SIA (event permit): same as SIK + event fields required, terms checkbox required
## 5. SIMKB (goods in/out): type Masuk / Keluar / Masuk-Keluar (exit description required for both), event fields required when "event"; gate and hour choices
## 6. Visibility (creator only)
- [ ] A second user (e.g. Tenant vs Tenant Fit Out) of the same store sees only documents they created
- [ ] Opening the other user's document by link gives 403
- [ ] A user of another store gets 403 on this store's document
## 7. Warned / not allowed tenant
- [ ] Back-office Warning tab: block SIK -> tenant cannot create SIK (message shown); restore afterwards
## 8. Complaint
- [ ] Create (modal): subject/description required; floor is filled; appears in list and detail; other tenant's complaint = 403
## 9. Back-office hand-over (this app, Tenant Support)
- [ ] The new SIK/SIA/SIMKB appear; approve step by step; permit PDF prints only when Completed; reject needs a reason
