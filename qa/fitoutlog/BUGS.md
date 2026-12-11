# Fit Out Log QA - findings (2026-12-11)

Run: `powershell -File qa/fitoutlog/run.ps1` (test DBs only). Report: `qa/fitoutlog/out/report.md`.

## Fixed
1. **Mall Map shareable links 404** (`/mall-map/view|edit-tenant|edit-unit/{eid}`): Laravel passes route parameters by position, `eid` first, then the `mode` default; `deepLink($mode, $eid)` had them swapped. Fixed: `deepLink($eid, $mode)`.
2. **Daily Report history leaked to the next tenant**: reports were read by unit only, so a new tenant of a unit saw the old tenant's reports (and "last progress / late" flag). Fixed: history and list use `unit_id` + the unit's current `tenant_id`.
3. **Excel formula injection**: a note starting with `= + - @` was exported as a formula. Fixed: such notes get a leading apostrophe in the export.

## Open (data / decision)
- **PIC FO `bedriamaail` on lease TKK000001** is not a FITOUT user (mysql5.user) of site KK. The lease form would refuse this value if someone re-saved it. Test data only; use a real FITOUT user in live.
- Unique index `(unit_id, report_date)` has no tenant: a new tenant cannot report on a day the old tenant already has a report. Rare; add `tenant_id` to the index if needed.

## Not covered
Browser / phone behaviour (layout, camera, auto-shrink of photos, confirm pop-up). Check by hand.
