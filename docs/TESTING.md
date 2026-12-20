# HorseLane — Testing and release assurance

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D01, D03, D08–D20 (master decision register).

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Purpose and status
Proposed test strategy supporting confirmed product invariants. Tests are acceptance targets, not claims that implementation exists or has passed. Read root AGENTS.md and module acceptance IDs; test changes against actual approved decisions. Production readiness requires evidence of security and data isolation, operational recovery and appropriate privacy/payment policy, not merely attractive screens.

## 2. Test layers
| Layer | Coverage |
|---|---|
| Unit | Date period calculations, money arithmetic, pricing selection, state transitions, permission evaluation |
| Integration | Real MariaDB constraints, migration, transaction rollback, tenancy, jobs, financial allocation |
| Concurrency | Separate DB sessions/processes for booking/class/package capacity, duplicate webhooks and charge generation |
| HTTP/end-to-end | Portal contexts, guest forms, invitations, account linking, approval/bans, history, export |
| UI/manual | Responsive Bootstrap reference page, keyboard/focus, contrast, errors, slow connection, accessible forms |
| Operational | Cron failure/retry, provider sandbox, backup restore, deployment rollback, privacy request |

Compatible PHPUnit and GitHub Actions CI are confirmed; exact versions/commands and browser tools await runtime verification. Development, integration, staging and production use MariaDB 11.8 through `pdo_mysql`; client version is not server-version evidence. Do not use SQLite as proxy for InnoDB concurrency/constraints. Test only against explicitly configured isolated database/provider sandboxes; block test run against production, use synthetic fixtures, fake mail transport. No live charging, real personal data or real customer email by default.

## 3. Synthetic fixture baseline
Tenant A: two locations, livery and venue, 10 stables at first site (8 DIY, 2 Full), ring 1/2 and indoor arena, private school. Tenant B: unrelated yard with same display names for some facilities/contacts. Tenant C: premises-free club, external venue records, two teams. Person P owns horses at A and B, member C and former member of another fixture club; separate owner/operator identity as appropriate. Guest G unregistered, approval at A and ban at B; guest H first-time. Include staff scoped to one location, finance-only treasurer, team manager, operator admin, unregistered livery contact, distinct persons with similar names/email candidate. Historical invoice, £100 partial payments, private £85 cash vet expense, external venue hire and multi-class show. No real person names/contact details. Seed deterministic data and clock; isolate tests and clean only test-owned records.

## 4. Cross-module release scenarios
| ID | Scenario and expected outcome | Related specs |
|---|---|---|
| T01 | Guest outsider books public school, first-time approval across sites, confirmed after approved payment policy; no login required | BK-01/02, PW-01 |
| T02 | Ban at tenant A denies new bookings and entries all locations; B unaffected; old history remains | BK-03, EV-07 |
| T03 | Parallel private/event/maintenance reservation conflicts; multi-facility operation all-or-none | BK-04/06/07 |
| T04 | Public non-member enters several classes with horse/rider/payer distinct; fees organiser not venue | EV-02/03/06/08 |
| T05 | Tenant A and B use same-looking resource IDs/names; every read/write/export/attachment/async action scoped | OM-06/08, MH-04 |
| T06 | Unregistered livery claims after verification, activates full without duplication; existing customer history visible | LV-08, MH-02/06 |
| T07 | Horse moves between sites and organisations; capacity enforced, no duplicate horse or old-yard access to new notes | LV-01/05/07 |
| T08 | Owner horse housed without rent; compulsory hay charged, included service not charged again | LV-02/04, FB-02 |
| T09 | Weekly/monthly and annual/monthly rules, rerun billing, rate changes, partial payment and refund | FB-01/03/05 |
| T10 | Provider replay, out-of-order event, invalid signature, wrong account and late settlement; exception without double allocation | FB-06, BK-08 |
| T11 | Cash expense without receipt, split locations, event margin and personal linked payment not doubled | FB-04/07/08/09 |
| T12 | Premises-free club team communication to unregistered contacts, no leaking addresses/other teams | RC-01/04, CM-01/02/06 |
| T13 | Free historical access after leaving, full deactivation and organisation cancellation; Takeout and closure per policy | MH-07/08, SU-05/07 |
| T14 | Public publishing and user-supplied branding can't leak private fields or execute script | PW-04/05 |
| T15 | Platform admin separate MFA and session, scoped audited support, no tenant admin access | PA-01/02/03 |
| T16 | Retry job after crash and restore database/files in isolated environment; no duplicate charge or external send | PA-04/07, TC-02/07 |

## 5. Security negative cases
Test unauthenticated, logged-in wrong tenant, wrong role, ended relationship, expired entitlement, banned guest, guessed IDs, stale session, invalid token, CSRF, injection, stored XSS, unsafe file upload/download, public/cache leakage, duplicate claim, identity enumeration, provider replay and mass assignment. Verify both rejection and absence of side effects. Exercise background jobs and exports separately from UI. Test role and permission revocation with existing browser tabs; never rely on hidden menu. Admin actions require privileged session. Verify audit without secrets or unnecessary personal content. Use approved secure code review and dependency scanning before live release.

## 6. UI and resilience
Test narrow mobile (including 320 CSS px where practical), tablet and desktop, keyboard only, visible focus, labels and error summaries, status not colour alone, contrast target WCAG 2.2 AA, large touch targets. Confirm Country Estate palette and accessible organisation accent; no horizontal clipping of forms. Test slow request, double-tap, reload after submission, expired auth and provider return. Show accurate pending/confirmed status, no false success, safe retry. Test British date/currency formatting and DST boundaries including repeated local hour. Verify public pages without login and no account creation coercion.

## 7. Release checklist and evidence
For each milestone record commit, environment, migrations, exact commands, outcomes, skipped tests/blockers, manual screenshots if useful and acceptance IDs covered. CI confirmed for lint, compatible PHPUnit, real MariaDB tests, dependency and migration checks; no automatic live deployment without permission. Before real customers: shared host readiness, verified auth/tenant controls, backup/restore, payment sandbox and approved policy, privacy/retention/Takeout, monitoring and admin MFA, mail delivery/suppression, accessibility and incident procedure. A failed critical test blocks affected release; do not waive silently. Codex reports gaps rather than claiming test success without running them.

## 8. Open
M1 selects PHP 8.5, PHPUnit 13.5.2 and exact commands in README.md/composer.json; the lock pins the resolved dependencies. Remote CI execution, recovery objectives, full browser/assistive-technology matrix, load/concurrency thresholds, retention scenarios and launch sign-off remain open. Performance targets should be measurable after host verification; no invented traffic SLA. Keep acceptance IDs stable; add tests as decisions are approved.

## 9. M0-approved M1 evidence and conditional policy tests

M1 scope and M1-AC-01–08 in historical M0_REVIEW.md are accepted, explicitly substituting real MariaDB for MySQL. Preserve the review unchanged. The owner subsequently authorised M1; actual evidence and failures/outstanding checks are in M1_REVIEW.md. Acceptance covers reproducible setup; host/protected-route rejection; validation/escaping/CSRF; private file boundaries; responsive/keyboard/contrast reference UI; migration repeatability and deliberately mismatched tenant test fixtures; target-allowlisted tests without real mail/payments; and marketing assets without operational credentials. Do not infer a complete accessibility certification or remote CI pass from local tests.

M1 includes migration infrastructure and isolated fixtures only; M2 adds approved business schema. No real customer data, real mail, live provider calls or production deployment in M1. PHPUnit must match the verified PHP runtime; pin dependencies and commit Composer lock. GitHub Actions uses MariaDB, not SQLite or an untested Oracle MySQL substitute.

EV-05 depends on approval of class-capacity/holds; FB-04 depends on receipt-optional expense approval; TC-03 and linked LV-10/T08/T09 cases depend on completed-service/inclusion/billing policies. Cross-module scenarios inherit their source policy gates. No acceptance wording independently approves proposed behaviour.

Future approved-feature tests must cover multiple owners/loans without duplicate horses or private-data leakage; under-16 guardian participation without child login and independent access from 16 under approved transition rules; VAT registered/non-registered and effective-dated codes; delegated rounding examples for inclusive prices/discounts/splits/credits; and accepted refund-policy snapshots at 24/48-hour boundaries after cutoff semantics are defined. Scoring tests await discipline/workflow review.

CM-04/PA-04/T16 distinguish local idempotency from ambiguous email-provider acceptance. Restore tests suppress external sends/jobs until reconciliation; do not promise exactly-once email.

Physical Windows WampServer/Composer and Codex CLI/web/database execution access are verified at baseline: PHP 8.5.13, Composer 2.11.4, MariaDB 11.8.10 on port 3307. Dedicated account isolation, InnoDB rollback/FK checks and HorseLane vhost/HTTPS/session checks now pass M0-A; see M0_ENVIRONMENT.md §8 for exact evidence, counts and limitations. M0-A precedes explicit local M1 authorisation; M0-B precedes any hosted deployment without blocking local M1. The hosting 8.3.37 export remains evidence for another domain, not hosted HorseLane verification.

## 10. Readiness evidence and credential boundary

M0-A must independently prove that hl_test (or the explicitly approved equivalent) has access only to horselane_test, cannot read/write/create/alter/drop objects in horselane_dev or horselane_demo, and has no global/admin/role escape. Test runner configuration is allowlisted and receives no dev/demo/root credentials. Use scoped disposable fixtures and clean only test-owned objects; no destructive database-drop denial probes. InnoDB transaction rollback/FK checks run on the real MariaDB endpoint, explicitly port 3307.

Verify HTTPS trust without insecure bypasses, actual vhost PHP/PDO, private-root and inherited Wamp-alias denial, and secure host-isolated session capability before M0-A sign-off. Temporary environment probes must be removed. These readiness probes do not constitute authentication implementation. M0-B must pass before hosted deployment but is not a prerequisite for authorised local M1 after M0-A. M0-A is complete; subsequent local M1 was authorised and implemented: see M0_ENVIRONMENT.md §§8–9 and M1_REVIEW.md. Migration checks verify explicit ENGINE=InnoDB on every created table rather than relying on the server default.

## 11. Implemented M1 harness

`phpunit.xml` separates Unit and Integration suites and fails on warnings, risk and deprecations. PHPUnit integration uses PDO against real MariaDB only. Test configuration is separate from application configuration: `HORSELANE_TEST_CONFIG` or an ignored test-only pointer, canonical path checked before reading credentials, exact local/CI host/port/schema/account allowlist and actual database grants. No app/dev/demo/root credential is loaded by the test bootstrap. Missing configuration fails instead of skipping. Temporary fixture tables are removed in `finally`; inspect interrupted tests before scoped cleanup.

Negative tests cover malformed/mismatched hosts, remote/production development-page denial, protected-route denial across four surfaces, CSRF expiry/type/origin, escaped values, invalid scalar/length/period input, generic errors/log redaction and wrong database targets. Real integration proves composite-tenant-FK mismatch rejection, transaction rollback, dev/demo denial, migration idempotency/checksum/engine/status handling and two-connection lock exclusion. These demonstrate foundation boundaries, not complete product permissions or booking concurrency.

`bin/verify-http.php --ca=<local-public-CA.pem>` verifies only fixed loopback HTTPS hostnames with certificate/hostname checking. `bin/publish-assets.php --check` checks shared-copy hashes. README.md lists exact commands. GitHub Actions defines PHP 8.5 and MariaDB 11.8.9/11.8.10 service jobs, pins checkout/setup-php commits, uses a disposable scoped test credential, and has no deploy job. `bin/ci-database.php` refuses non-GitHub-CI execution. Remote jobs are not claimed as run until actually executed; CI and browser limitations are reported separately in M1_REVIEW.md.

The M1 follow-up adds `bin/verify-access-logs.php --ca=<local-public-CA.pem> --logs=<private-log-directory>`: synthetic fixed-loopback HTTPS requests prove new access records contain only timestamp/method/status/bytes, excluding path/query and sensitive-header markers. Tests also retain opaque Origin rejection, assert compatible same-origin Referrer-Policy, and parse actual validation HTML to verify alert focus target, associated labels/error descriptions, summary links and unique IDs. DOM assertions are not screen-reader execution. M1_REVIEW.md §11 distinguishes the owner-confirmed native-browser form/zoom/keyboard results from independent automated evidence and residual manual checks.

## 12. Continuing browser/accessibility requirements — owner disposition, 16 December 2026

The owner considers the CI results satisfactory and permits the remaining M1-AC-05 gaps to carry forward rather than block M1 acceptance (F39; M1_REVIEW.md §14). Retain the distinction between Codex-executed checks, owner-reported checks and unexecuted work. Screen-reader announcements, broader native keyboard/overlay traversal, wider portal/browser/device/text-enlargement coverage and post-fix in-app testing remain outstanding, not passed. Browser/accessibility testing continues throughout development, including branding/component changes and later workflows. This is a sequencing decision, not a reduction in the accessibility target or a formal M1 sign-off.

Approved HorseLane branding and the final visual review precede formal M1 acceptance. The remaining HTTP/error/proxy logging privacy review is a prerequisite for secret-bearing URL workflows and is not deferred merely because M1-AC-05 checks carry forward. M0-B and the no-merge/deploy/M2 boundaries remain intact.

**Subsequent formal acceptance (F41):** On 16 December 2026 the owner approved the branding/visual design and accepted M1 with the documented browser/accessibility gaps carried forward. Those checks remain outstanding; acceptance does not turn unexecuted checks into passes. Continue verification throughout development against the canonical design-system reference. The owner authorised branch commit/push and main merge/push only after automated checks pass with no unresolved conflicts. Record actual branch/main CI separately from local HTTPS checks; no hosting or M2 is authorised. The remaining logging privacy review still precedes secret-bearing URL workflows.

## 13. Approved M2 acceptance slice — F42–F47

M2_DECISIONS.md §6/§10 criteria M2-AC-01–12 and scenarios S01–S08 are approved as amended; they remain **unexecuted** until actual implementation/results are recorded. Local M2 is authorised after schema/security prerequisites. Use real MariaDB/scoped test-only credentials; no production or dev/demo secrets in tests. No new framework/service or system change is authorised by test requirements.

Revise identity cases to unique verified email login with immutable account ID and 60-minute idle/12-hour absolute sessions. Test standalone signup/verification/my. login with zero organisations, no invitation, membership, horse/location or entitlement; app. requires optional grants while admin denies ordinary sessions. Later invitation acceptance must reuse that identity. Test duplicate canonical email registration/email-change races, verified-email change preserving identity and revoking stale sessions, and shared tenant-contact email without auto-link/merge. S02 uses different account emails and shared local contact email, not username/shared-account-email recovery.

Test adding location creates no activity/subscription, multiple same-type activity instances, location-owned shared facilities, two-party contact consent/approval with current issuer scope, negative permission/entitlement combinations and independent revocation/customer-history authority. Direct HTTP/UI tests never substitute SQLite, skip target guards or infer authorisation from menu visibility. Full guardian/horse/finance/booking/commercial/MFA scenarios remain deferred; MH-09/10 standalone/private/non-HorseLane location/yard-association continuity are later-milestone targets, not M2 tests passed.

Code-entry synthetic delivery remains initially approved; convenient activation/recovery links are future requirements blocked until whole logging scope verifies safe. The separate logging package requires owner approval before system edits. Re-run applicable automated/local HTTPS checks after changes and record exact commands/results/limitations in M2 evidence. Browser/screen-reader/native focus/200% zoom/device checks continue from M1; approval of scenarios is not execution or WCAG certification. M0-B remains open before any hosting.

## 14. Standing execution authority — F48

Run appropriate approved-milestone tests, browser checks, audits, lint and regressions without renewed permission. Review and execute local dev/test migrations; use only designated synthetic fixture cleanup and test-scoped credentials. Routine milestone branch commits/pushes/Actions repair are authorised after file/secret review. Main merge/direct push, system/account/permission changes, real data/mail/payment, non-disposable destructive operations or deployment still require human approval. Tool auto-approval is not owner approval. Do not confuse test execution authority with passing results; report exact evidence in the milestone review and continue browser/accessibility verification.

## 15. Current M2 execution and limits — F49/F48

M2_REVIEW.md is the current evidence record; §§11 onward supersede earlier incomplete-backend checkpoints. Guarded real MariaDB tests now include recovery/email change, recent authentication, setup/claim independent-process races, current issuer authority, scope/revocation, last-owner denial, synthetic transport/maintenance and safe structured fatal reporting. MariaDB 11.8 snapshot conflict 1020 was reproduced and corrected through at most three whole-transaction attempts for 1020/1205/1213 before any synthetic delivery attempt. Server isolation unchanged. No arbitrary driver/commit-error retry or exactly-once transport claim.

The explicit HTTPS harness uses only test credentials and verifies environment=test before writes; its configuration snapshot is restored in finally. Native Apache session paths remain the verified per-host private paths, with fresh test cookies and recorded-ID-only cleanup. It does not test against development/demo schemas. Fixed-page code flows inspect only new diagnostic tails in memory; do not publish raw logs or credentials. `verify-access-logs.php` now checks five HTTPS, five HTTP redirect and two deny-default access sinks, keeping TLS validation for the HTTPS connection even where a mismatched Host exercises default rejection. It does not prove malformed/pre-request/native-error/hosting redaction.

Native Vivaldi testing observed registration labels/help, empty-submit 422 alert/summary link, visible summary focus and readable 200% zoom. No automated age declaration or new account was submitted through the native UI. Exact 320/390/768 viewports, complete keyboard/offcanvas focus traversal, screen-reader announcements and wider browsers/devices remain outstanding. Prior owner-reported M1 checks are historical, not newly executed M2 checks. No WCAG certification or formal M2 acceptance is claimed.

## M6 verification entry points — F60

Use targeted BookingFieldsTest / testM6 during development, then the complete applicable PHPUnit/MariaDB, lint, asset, Composer/platform/audit and branch CI checks. BookingTest reuses the extracted CareFixture trait, avoiding duplicate execution of all M5 tests. Concurrency workers run only with guarded test credentials and designated synthetic references; guest/account, reservation/block and approval/expiry races use separate real MariaDB processes. Never substitute SQLite or supply development credentials to these tests.

bin/verify-m6.php runs the actual public/registered/guest HTTPS forms only in the established guarded test application window with a trusted CA; exact private application configuration must be restored in finally. It changes no Apache/service settings. bin/verify-m6-uat.php non-invasively checks the exact local prepared fiction; it never resets business records. bin/verify-layout.mjs --m6-only checks synthetic rendered components/headless responsive reflow; the full invocation covers the accepted earlier screens too. These are not native zoom, assistive-technology, production load or penetration-test passes.

One-time bin/prepare-m6-uat.php --create creates designated new fiction only. --desk regenerates the private walkthrough and selected synthetic guest-code previews without business writes. Private credentials/codes/fixtures/mail/backups stay outside public roots/Git. Keep owner UAT focused on workflow clarity and the explicitly outstanding manual checks, not repetition of automated abuse cases. See M6_REVIEW.md for executed evidence and remaining gates.

## M6.5 personal diary — F62

M6.5: targeted phpunit --filter Diary tests real MariaDB author/horse/share/history/stale/duplicate/filter/pagination and DST boundaries, escaped multi-page PDF generation. bin/verify-m6-5.php requires guarded isolated test-web mode and trusted CA; covers actual forms, Origin/CSRF, author/export and portal rejection. bin/prepare-m6-5-uat.php --create appends fiction once; --desk regenerates combined private guide without reset. Headless layout fixtures include list/new/edit/detail/removal. Native zoom/assistive verification remains separately outstanding.

## Canonical owner-UAT dataset — F64

All future local owner-UAT preparation reuses bin/support/UatProfiles.php and its protected AppData runtime/dev/uat-profiles.private.json. Do not register a new set of accounts per milestone. Role aliases yard/owner, personal/customer and manager/staff resolve to one primary identity; reader and borrower remain distinct for negative/consent checks. Never use these credentials or copy owner-UAT data into automated tests. Automated fixtures remain independently generated against horselane_test using TestTarget.

Regenerate the combined private guide with bin/prepare-m6-5-uat.php --desk; its first section lists all canonical credentials, followed by scoped scenarios and the protected guest-code desk. bin/verify-uat-profiles.php --ca=<private public CA path> checks canonical logins, cross-milestone records and permission denial; it does not reset business records. bin/refresh-uat-booking.php --first-time explicitly prepares Nina’s first-time synthetic visitor state through existing authorised services while preserving earlier bookings. No automatic refresh on ordinary --desk. Old same-name horses/organisations remain separate original IDs; use precise scenario links.

The one-time CLI consolidation tool is not a web/application identity-merge facility. It checks explicit private fixture identities/passwords, snapshots the designated development schema privately, preserves business record IDs, retires superseded login sessions/challenges and remaps approved typed references. Its connection-only FK suspension supports composite ownership-key updates inside the transaction; all 175 actual foreign keys are checked before commit and checks restored on success/failure. No global/schema/service configuration or runtime permission changes. Isolated UatConsolidationTest rehearses composite links/history/denial and rollback; never rehearse by copying development/owner data into tests. Existing registry prevents blind repeat; only a recorded incomplete profile phase can be resumed.
