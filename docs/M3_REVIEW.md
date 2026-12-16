# HorseLane — M3 local implementation and UAT

**Status:** Ready for practical synthetic UAT, not owner-accepted. Branch: `codex/m3-horses-livery`. No M3 merge, M4, live billing/data/mail/payment, desktop control or hosted deployment. M0-B and outstanding privacy/accessibility/security requirements remain.

## 1. Accepted baseline and approved decisions

Owner formally accepted M2 after successful practical UAT (M2_REVIEW.md §19, F50). Acceptance documentation commit `47df549f0b5c950086d8f99de7bde64ca6bae805` passed branch checks; accepted M2 was merged without conflict to main `4c52c28913f172b4ab6f615e8c9c0bedef160f69`. [Main CI 49801930263](https://github.com/stuartclennett/HorseLane/actions/runs/49801930263) passed on MariaDB 11.8.9 and 11.8.10 **before M3 implementation**. Synthetic mail is temporary and operational layouts need later refinement. Earlier unexecuted checks remain unexecuted.

F51 records the single consolidated M3 decision request and owner approval/amendments: context control is not verified legal ownership; recipient-consented basic-profile sharing; two-sided explicit canonical association without data sharing; one primary residency; no silent cross-yard termination; zero-cost packages count against quota/occupancy; immutable agreed price/frequency/inclusions until explicit amendment. Advanced physical capacity, waitlists/reservations, uploads/agreement documents, ownership disputes/transfers/overrides and commercial activation remain deferred. No settled requirements were reopened.

## 2. Working scope and boundaries

- Standalone personal horses with optional basic profile fields, independently owned private/non-HorseLane locations, explicit placement/moves/endings and retained location history. No organisation/account duplication or tenant subscription dependency.
- Separate tenant customer/horse records, including unregistered customers. Local contact corrections retain canonical person/account links; optimistic revisions prevent lost contact edits. Local horse edits retain original records and admission name snapshots.
- Co-owner/loan records with dates/descriptive responsibilities; unregistered parties gain no access. Addressed offers show scope before consent. Explicit optional basic-profile editing, immediate grant ending/withdrawal and retained offered-arrangement history; ended/expired grants cannot read later private profile updates. No automatic financial split or daily rota.
- Personal-controller consent plus current organisation-owner confirmation associates immutable original record IDs through canonical aliases. No name/email/passport matching, destructive merge or automatic private/tenant permissions. Personal yard projection contains only authorised residency/place/time history, not package prices, private contact data or other yard records. Two active primary placements block association until resolved explicitly.
- One canonical primary pointer across private and organisation stays. Owner/site-manager admission, departure and atomic same-organisation transfer/new-terms periods enforce current scope, destination authority and quota. Cross-yard admission cannot override another yard/private primary stay. An explicit departure releases quota without deleting history or settling obligations.
- Location-specific custom packages, zero-inclusive exact GBP pence, weekly/monthly frequency, descriptive services and configurable quota. New versions affect future admissions; selected existing versions remain fixed. Non-paying residents are included in quota and occupancy. No invoice/charge/payment generation, physical stable/grazing enforcement, clinical records, uploads or full subscription schema.
- Existing secure sessions, explicit tenant IDs, server validation/escaping, CSRF/Origin/TLS, expiring hashed codes, scoped persistent throttling and structured ID-only auditing are reused. Current locking reads prevent stale snapshot authorisation/quota checks; bounded pre-delivery transaction retry remains. Unknown/unauthorised horse errors are equally opaque. Only two new operational pages; no framework/service/system configuration added.

## 3. Schema, migration and recovery

DATA_MODEL.md contains the pre-execution review. `0005_horse_livery_foundation.php` adds thirteen explicit-InnoDB tables for identity/context records, private stays, shares/links, packages/versions, organisation stays, canonical primary pointers, idempotency and audit. Composite owner/tenant FKs and restrictive deletes retain scope/history; old migration files unchanged. Approved M3 owner/location-manager capabilities use version-2 templates/snapshots; reader receives no implicit future-module rights.

Initial isolated test rehearsal failed at the first CREATE: MariaDB disallows the proposed AUTO_INCREMENT comparison in a CHECK. Verified no M3 tables existed, cleared only that failed unapplied test-history row with its exact failed checksum, removed the unsupported check and rehearsed successfully. Canonical root/cycle safety is enforced by the locked service protocol and bounded resolver, not that rejected SQL CHECK. No applied migration checksum was edited and no dev/demo data was involved in this repair. A negative test initially expected false where the service correctly denied another person's record; corrected the expectation. One PowerShell replacement failed parsing before edits and was corrected. These failures are not counted as passes.

After guarded test success, protected consistent synthetic dev backup: `C:/Users/Stuart/AppData/Local/HorseLane/backups/m3-before-20261216-131958.json`. Applied 0005 with existing `hl_dev_migrate`; no account privileges/service settings changed, demo untouched. Final dev/test metadata: **37 tables, all InnoDB**, 0005 applied with SHA256 `9f003b105704b2f28891843f202222f031c6531794ea356abfb841b81b890026`. Dev has two personal/four organisation horse profiles from the explicit UAT seed; test has zero accounts, profiles and primary stays after own cleanup.

DDL can implicitly commit. Preserve applying/failed status, inspect partial objects, and use reviewed forward repair or separately authorised restore; never edit applied checksums or automatically reset dev. The private JSON backup contains synthetic table definitions/rows, not a production attachment/restore rehearsal. Disabling the local identity opt-in can hide workflows while retaining additive data. No automatic destructive down migration. Raw native diagnostics remain protected/enabled; fixed-code leakage tests do not clear whole-stack/hosting privacy gates.

## 4. Actual verification

| Check | Executed result |
|---|---|
| Completion `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit` | **88 tests / 540 assertions passed**, real MariaDB 11.8.10, including independent-process quota exclusion and atomic transfer rollback. |
| Final targeted `--filter 'HorseTest\|HorsePriceTest'` | **5 tests / 79 assertions passed** after adding cross-organisation primary/departure/privacy coverage. This follow-up adds tests, not new application functionality. Final branch CI checks the full final test set; do not relabel the earlier local full-suite total. |
| `bin/lint.php`, `bin/publish-assets.php --check` | **94 PHP files passed**; published assets consistent. Final small non-enumerating error wording and CLI help received focused lint/HTTP verification; no asset/dependency/schema changes followed. |
| Composer `validate --strict`, `check-platform-reqs`, `audit --locked` | All passed; no advisories or dependency/lock change. |
| Trusted local HTTPS `verify-m2.php` | **111 checks passed**, retained M2 journeys and boundaries. |
| Trusted local HTTPS `verify-m3.php` | **51 checks passed**, final targeted run includes standalone/private placement, accountless customer/horse, zero quota, offer review/consent, canonical association/conflict, immutable agreed terms, departure/return, sharing/edit/revocation/privacy, anonymous/method/CSRF/sibling-Origin denial and opaque resource errors. |
| `verify-http.php`, `verify-access-logs.php` | **235/235** and **12 sinks × 4 = 48/48** passed. No TLS bypass. Access/native diagnostic scope remains as previously approved. |
| Isolation | HTTPS harnesses each select only guarded test credentials, require environment=test before writes, use fresh cookies and restore exact private config in finally. Final environment local/no pending test state. Native session folders remain existing protected per-host folders; only recorded test IDs cleaned. Tests never receive dev/demo credentials. |

Targeted checks were used during implementation, followed by the full applicable completion run. Test/mail/password markers were absent from new observed diagnostic tails; raw logs are not committed. This is not complete malformed/native/proxy/provider log redaction. PHP/MariaDB/browser load capacity is not certified. Main remains accepted M2; M3 branch CI/publication evidence is supplied only after execution.

## 5. Practical UAT

URLs: [My horses](https://my.horselane.test/index.php/account/horses), [Horses and livery](https://app.horselane.test/index.php/account/livery) after organisation selection; canonical [design reference](https://app.horselane.test/index.php/design-system) unchanged.

`php bin/seed-m3-uat.php --create` explicitly creates additive **dev** fixtures; rerun preserves them/passwords and existing M2 data. Four verified accounts at `@m3-uat.example`: `owner` (Oakbrook/Rivergate), `personal` (Willow/Juniper), `borrower` (pending Juniper loan), `manager` (Oakbrook North only). Generated passwords only in protected `C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m3-uat-accounts.private.json`, never Git/chat/logs. Separate browser/private windows help compare people.

1. Personal: view Willow's retained home/Oakbrook history and Juniper at independent Fern Hollow; register/edit another horse and private location without an organisation.
2. Borrower: retrieve `--email=borrower@m3-uat.example --purpose=horse-sharing` using `php bin/synthetic-mail.php`, review/accept the offered loan, edit only the basic profile, then withdraw. Private locations/other arrangements remain hidden; the controller can also revoke.
3. Owner/Oakbrook: Copper occupies the one-place £0 package. Attempt to admit Moss there: quota denial. Create custom package versions; Willow keeps its original £85 weekly/services until explicitly amended. Non-paying residents remain counted.
4. Transfer Willow North→South with explicit current Full Care terms; inspect both periods and one primary stay. North manager cannot access or transfer into South; owner can. Departure leaves all authorised history and does not settle obligations.
5. Personal: review the latest `--email=personal@m3-uat.example --purpose=horse-link` (Rivergate), select existing Willow and consent. Owner confirms in Rivergate. Original IDs stay; canonical identity matches. Rivergate admission remains blocked until Oakbrook explicitly departs; then admit under Rivergate's £0 package and inspect personal history across both yards. No duplicate horse creation or private data sharing.
6. Create/correct an unregistered customer/local horse; later account invitations remain optional. Check narrow layout, 200% zoom, keyboard/focus and assistive announcements manually.

## 6. Remaining gates

M3 awaits owner UAT/acceptance; no permission to merge M3 or start M4. Precise responsive/wider-browser/device and screen-reader/full focus traversal, expanded security/fault/load coverage, genuine-data retention/legal authority and whole-stack logging privacy remain outstanding. Existing module scenarios involving physical stable/grazing constraints, real bills/payments, contract/legal ownership transfer/disputes, care/clinical records and uploads are deferred, not passed. UTC timestamps/date-only periods and basic operational layouts are documented engineering defaults, not commercial/legal policy. M0-B remains mandatory before any hosted deployment.

Publication review: 24 candidate paths inspected; zero actual scoped database or M2/M3 UAT credential matches, no private/runtime/key artefacts, all eleven vendor hashes unchanged. Original M0/M1 reports, public/static assets, Composer files and applied 0001–0004 migrations unchanged. Final 0005 bytes match the reviewed dev/test checksum. Working branch publication is authorised under F48; main remains accepted M2. Exact final branch CI is verified and supplied in the completion report after execution, not pre-claimed here.
