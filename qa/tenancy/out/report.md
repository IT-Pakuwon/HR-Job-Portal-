# Tenancy QA report - 2026-12-11 09:57

PASS 51 | FAIL 0 | ERROR 0 | SKIP 2 | total 53

| Suite | Test | Result |
|---|---|---|
| backoffice | all tenancy views can be read | PASS |
| backoffice | every active tenant has an existing unit | PASS |
| backoffice | tenant users point to existing tenants | PASS |
| backoffice | tenant user and link agree | PASS |
| backoffice | documents point to existing tenants | PASS |
| backoffice | every doc type has approval rules with active approvers | PASS |
| backoffice | site setup exists for every active site | PASS |
| backoffice | lists and data endpoints open | PASS |
| backoffice | exports open | PASS |
| backoffice | pages refuse a user without the role | PASS |
| backoffice | tenant created documents show up in the back office | PASS |
| backoffice | document detail pages open | PASS |
| backoffice | pending document cannot get a permit yet | PASS |
| backoffice | reject needs a reason | PASS |
| backoffice | back office message on a document | PASS |
| backoffice | approver can approve a sik | PASS |
| backoffice | complaint back office flow | PASS |
| backoffice | qa tenant master data is complete | PASS |
| backoffice | zz cleanup qa documents | PASS |
| wps | login page opens | PASS |
| wps | login with username | PASS |
| wps | login with email | PASS |
| wps | login wrong password is refused | PASS |
| wps | login unknown user is refused | PASS |
| wps | login empty fields are refused | PASS |
| wps | login inactive tenant user is refused | PASS |
| wps | login is rate limited after five failures | PASS |
| wps | logout | PASS |
| wps | guest is sent to login | PASS |
| wps | tenant user is linked to its tenant | PASS |
| wps | dashboard opens for tenant | PASS |
| wps | pages open for tenant | PASS |
| wps | create forms open for tenant | PASS |
| wps | tenant unit and floor are available for documents | PASS |
| wps | tenant sidebar and profile show the unit | PASS |
| wps | sik empty form is rejected | PASS |
| wps | sik dates are validated | PASS |
| wps | sik for another store is rejected | PASS |
| wps | sik blocked when tenant is warned or not allowed | PASS |
| wps | sik create show message print and cancel | PASS |
| wps | sik of another requester cannot be opened | SKIP |
| wps | documents of another user of the same store are not visible | SKIP |
| wps | sia empty form is rejected | PASS |
| wps | sia blocked when not allowed | PASS |
| wps | sia create show print and cancel | PASS |
| wps | simkb empty form is rejected | PASS |
| wps | simkb needs exit description for in and out | PASS |
| wps | simkb event fields are required when event | PASS |
| wps | simkb blocked per type | PASS |
| wps | simkb create show print and cancel | PASS |
| wps | complaint is validated | PASS |
| wps | complaint create and show | PASS |
| wps | complaint of another tenant cannot be opened | PASS |

## Not passing

### [SKIP] wps / test_sik_of_another_requester_cannot_be_opened
```

```

### [SKIP] wps / test_documents_of_another_user_of_the_same_store_are_not_visible
```

```
