# Fit Out Log QA report - 2026-12-11 12:01

PASS 81 | FAIL 2 | ERROR 0 | SKIP 0 | total 83

| Test | Result |
|---|---|
| fit out log menu has mall map and daily report with working routes | FAIL |
| menu roles and screen access rights are set | PASS |
| guests are sent to login | PASS |
| user without a fit out role is refused everywhere | PASS |
| daily report page and list open for admin | PASS |
| only fit out renovasi and pull out units are listed | PASS |
| inactive unit is not listed | PASS |
| checklist follows the type unit | PASS |
| retail checklist has exactly the agreed items | PASS |
| island retail has six items and only three statuses | PASS |
| unit without type has no checklist and says so | PASS |
| timeline numbers are sane | PASS |
| report needs progress between 0 and 100 | PASS |
| report needs at least one general photo | PASS |
| report date rules | PASS |
| photo over 5 mb and wrong file type are refused | PASS |
| photo of exactly 5 mb is accepted | PASS |
| selesai item needs a photo and unknown status is refused | PASS |
| full report is saved with items and photos and shows in history | PASS |
| storage and pushcart save with photo and notes only | PASS |
| item ids that are not in the checklist are ignored | PASS |
| only one report per unit per day | PASS |
| database itself refuses a second active report on a day | PASS |
| database refuses progress outside 0 100 | PASS |
| report can be edited and a photo removed | PASS |
| unknown report cannot be edited | PASS |
| the pic fo of the unit can write and sees only own units | PASS |
| another pic fo cannot see or write a unit that is not theirs | PASS |
| another pic fo cannot edit the report of a unit that is not theirs | PASS |
| mall admin sees every unit but cannot write | PASS |
| super admin can write any unit | PASS |
| cannot write when the unit is no longer fit out | PASS |
| photos are only served to people who may see the unit | PASS |
| unit without report is flagged and a fresh report clears the flag | PASS |
| a report two days old is flagged | PASS |
| history is newest first | PASS |
| history does not show reports of a previous tenant of the unit | PASS |
| weekly export pdf and excel | PASS |
| weekly export rejects bad input | PASS |
| excel export does not turn notes into formulas | PASS |
| export for a pic holds only own units | PASS |
| unit checklist master returns types and items | PASS |
| unit checklist matrix matches the agreed counts | PASS |
| unit checklist save validation | PASS |
| unit checklist save adds renames removes and ignores unknown types | PASS |
| mall map page and map data | PASS |
| mall map refuses a mall or floor that does not exist | PASS |
| mall map pin of the fit out tenant is there with a known colour | PASS |
| pin detail opens for the unit and tenant | PASS |
| pin validation and duplicate tenant | PASS |
| pin can be moved and put back | PASS |
| tenant search for pins skips tenants already pinned | PASS |
| mall map deep links open the right floor and panel | PASS |
| mall map picture is served only to fit out users | PASS |
| pic can cancel a report with a reason and the day is free again | PASS |
| mall admin and other pic cannot cancel | PASS |
| old reports are locked for the pic but not for super admin | PASS |
| mall admin comments and pic cannot | PASS |
| status can only change at 100 percent by the pic | PASS |
| unit that left fit out stays readable in the archive but not writable | PASS |
| backup pic can write only between the dates | PASS |
| single report pdf | PASS |
| new tenant can report on a day the old tenant already has | PASS |
| mall map pin carries progress and late flag of a fit out unit | PASS |
| fit out dashboard numbers and list | PASS |
| bell reminder for a unit without report | PASS |
| report detail menu page and access | PASS |
| general week numbers are taken from the last report of the week | PASS |
| general week without a report is flagged and stuck | PASS |
| tenant week day by day with carried progress and summary | PASS |
| tenant week needs a unit in fit out | PASS |
| pic week lists only the units of that pic | PASS |
| weekly report validation | PASS |
| saving makes versions and an old version stays as it was | PASS |
| weekly export pdf and excel for each view | PASS |
| weekly excel does not turn a note into a formula | PASS |
| every fit out unit has a tenant a lease dates a pic fo and a type | PASS |
| pic fo of every lease is a user who can log in | PASS |
| pic fo is a fit out user of the mall | FAIL |
| reports point to existing units | PASS |
| active pins point to existing tenants with a unit | PASS |
| unit status and pin colour agree for pinned units | PASS |
| checklist master has no duplicate names and every item is used | PASS |

## Not passing

### [FAIL] test_fit_out_log_menu_has_mall_map_and_daily_report_with_working_routes
```
Tests\Feature\Qa\FitOutLogQaTest::test_fit_out_log_menu_has_mall_map_and_daily_report_with_working_routes
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
 Array &0 [
     0 => 'TSDAILYREPORT',
-    1 => 'TSMALLMAP',
+    1 => 'TSFITOUTREPORT',
+    2 => 'TSMALLMAP',
 ]

D:\Project IT\HR-Job-Portal-\qa\fitoutlog\FitOutLogQaTest.php:173
```

### [FAIL] test_pic_fo_is_a_fit_out_user_of_the_mall
```
Tests\Feature\Qa\FitOutLogQaTest::test_pic_fo_is_a_fit_out_user_of_the_mall
TKK000001: bedriamaail is not a FITOUT user of site KK (the lease form would refuse this PIC)
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'TKK000001: bedriamaail is not a FITOUT user of site KK (the lease form would refuse this PIC)',
+]

D:\Project IT\HR-Job-Portal-\qa\fitoutlog\FitOutLogQaTest.php:1180
```
