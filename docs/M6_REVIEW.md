# M6 — Facilities and public hire

**Status:** formally owner-accepted for local development on 20 December 2026 (F67), including implemented UAT corrections. Accepted M5 main ff8f8f44f58d60e4999e334e31b26e0de3a028c2 passed CI 50139457040. Authority: M6_FACILITIES_AND_PUBLIC_HIRE.md and F48/F60/F67. Specific commit/push and main merge authorised after regression/CI; no deployment, M7 or system changes.

## 1. Schema and implementation review

Reviewed additive migrations 0013–0015 introduce organisation booking/publication policy (existing organisations default First Time Customers, 24-hour hold, unpublished), opt-in facility publication, recurring rules, guest challenges/short-lived scoped sessions, Directory-linked customer permissions, bookings, atomic multi-facility blocks and private history. Tables explicitly use InnoDB; composite tenant/resource foreign keys and indexed interval/status lookups preserve scope. Extend the existing durable notification table for booking/guest/lifecycle sources rather than introducing another queue. Existing business rows and M5 events/attachments are not rewritten. Each migration was rehearsed successfully on the isolated test schema before development execution. 0014 provides bounded read-only historical person receipts; 0015 provides guest optional-reminder preferences, keeping essential messages enabled. No new queue or account type is introduced.

Writers lock the organisation mutex then facilities in ID order and use current reads; the initial real race test caught a stale REPEATABLE READ snapshot after waiting, now corrected without altering server/session isolation settings or weakening the exactly-one-winner assertion. Quotes/eligibility/bans/approval/rules/blocks are rechecked transactionally. Whole bookings are idempotent and price/terms snapshots remain fixed. Expired holds cease blocking even before the worker; worker and normal queries materialise expiry/history.

Private guest codes are single-use, 15-minute, five-attempt, rate-limited challenges; guest grants are organisation-scoped, one hour, host-only secure native sessions. Never use URL capability secrets or booking references as authority. Verified guests get tenant-local Directory contacts, not accounts or automatic links to existing people. Later existing two-party customer activation can expose rightful history. Public business/facility information is explicitly published from dedicated safe fields, not unrestricted profiles. Existing organisation draft state is not a subscription/activation gate; explicit publication and operational facility/location state are required, archived organisations are denied. No M8 entitlement policy is invented.

Engineering defaults: bounded daily resource calendars and 365-day forward horizon, zero extra minimum notice beyond a future slot; expose these limits in the UI. 30/60-minute grid must divide opening hours. Ambiguous/nonexistent DST slots are omitted deterministically. One-hour guest access and manual cancel/rebook; no payments or automatic refund/charges. Preserve all outstanding launch/privacy/browser/accessibility/security and M0-B gates.

## 2. Migration preservation and recovery

Before development migration, take a protected complete schema/data snapshot outside the repository/public roots and compare all original columns/rows immediately afterwards. No destructive down migration. Recover by reverting code while retaining added rows/history, or a reviewed forward repair after partial non-transactional DDL. Restore of a non-disposable database requires separate owner approval. Never reset owner/manual data. Runtime uploads, credentials, guest codes, mailbox files and backups remain private and excluded from Git.

## 3. Verification and UAT

Executed on PHP 8.5.13 and local MariaDB 11.8.10, port 3307, with isolated test credentials:

| Check / command | Actual result |
|---|---|
| Targeted M6 integration/unit and real-process concurrency tests | Passed; included exactly-one-winner booking/block/guest races, expiry/approval, negative tenant/site/privacy cases. |
| Guarded HTTPS bin/verify-m2.php / bin/verify-m3.php / bin/verify-m4.php | Passed: 111 / 87 / 131 checks. |
| Guarded HTTPS bin/verify-m5.php | Passed: 2 tests, 169 assertions. |
| Guarded HTTPS bin/verify-m6.php | Passed: 1 test, 82 assertions; guest verification, retained selection, approval/cancellation, registered return, public privacy and Origin/CSRF rejection. |
| node bin/verify-layout.mjs | Passed: 728 headless checks, including M6; 320/375/768/1024/1440 widths and automated reflow approximation. This is not native browser 200% zoom or an assistive-technology pass. |
| bin/care-worker.php, local synthetic transport | Passed: 3 in-app and 4 synthetic email outcomes; zero failed, uncertain or retry outcomes. |

Guarded HTTPS windows restored the exact private application configuration in finally blocks; no Apache/service configuration changed. A latent M5 collection-location rendering defect surfaced during M4 HTTP regression: undefined field-helper locals were replaced with the shared explicit feedback API and a focused render regression added (1 test / 2 assertions passed). The entire affected M4 HTTPS check then passed. The earlier transaction snapshot defect and its real-process regression are recorded in §1. No failed assertion was weakened.

Final consolidated suite, dependency checks and branch CI results are recorded at the completion checkpoint below. Owner usability and wider manual checks remain outstanding.

## 4. Delivered acceptance scope

| Criterion | Delivered implementation |
|---|---|
| M6-01 | Dedicated recurring rule create/edit, inclusive dates/weekdays, 30/60-minute grid, zero/exact GBP, preview and overlap/reserved-slot validation; historical agreed versions remain fixed. |
| M6-02 | Explicit business/facility publication, derived organisation logo, daily multi-resource public calendar, private/internal redaction, safe event publication and responsive shared component/reference. |
| M6-03 | Existing registered account and verified guest journeys, retained validated selection, consecutive-slot review, manual administrator customer booking and secure own-booking management; no horse/account prerequisite for guests. |
| M6-04 | None/First Time Customers/All Bookings, default first, organisation-wide recognised customers/bans, configurable hold default 24 hours capped at start, automatic non-reserving expiry. |
| M6-05 | One transactional reservation interval, idempotency, current reads after deterministic organisation/facility locks, atomic multi-facility blocks, adjacent intervals, real-process conflict races. |
| M6-06 | Permission-filtered paginated booking collection, pending queue/detail actions, contextual facility/customer entry, same-source private calendar and optional internal hire without public publication. |
| M6-07 | Shared durable lifecycle/reminder queue and CLI, verified recipients, cancellation/expiry suppression, guest/account optional preferences, final delivery rechecks, safe non-secret management links. |
| M6-08 | Exact per-slot/total/access/terms/contact snapshots; note edits audited without repricing; no payment/refund or attendance claims. |
| M6-09 | Existing M2–M5 regression, migration preservation, public/tenant/guest/staff negative cases, actual HTTPS, responsive/headless and both MariaDB CI targets; executed results below distinguish outstanding manual/launch checks. |

Application permission mapping is deliberately restrictive: facility.manage grants operational booking customer-data access at the site; foundation readers gain no customer history. Organisation.manage controls policy/manual bookings and guest recognition/bans. Unverified shared tenant-contact email is not identity proof; bans follow explicitly identified contacts and verified booking channels. Existing private internal customers/staff can book eligible unpublished resources, without publishing them or gaining other sites. Historical link receipts remain read-only after withdrawal; direct account/guest ownership and current links govern cancellation/editing.

## 5. Migration preservation evidence

| Migration | Original tables / rows compared unchanged | Protected snapshot SHA-256 |
|---|---|---|
| 0013 | 57 / 1,400 | 4db6f4a199a0d0086116c4bea2533c534373ec089865c4117082a04924b02ea0 |
| 0014 | 68 / 1,408 | 5be3b592008c844980d59556d5e5241916aa15436d6af49e02d96c6f5abb3eaf |
| 0015 | 69 / 1,607 | 1b8039a42ecbde95bc7305268ba0afd3a9149b44402f32873647a176acddfb6d |

Snapshots are under the existing protected AppData HorseLane backups directory (pre-m6, pre-m6-history and pre-m6-guest-preferences, dated 18 December 2026). Comparison used every original column/row as a multiset, allowing additive rows/columns but detecting modified originals. Counts differ because later snapshots include the newly created schema and M6 fiction/authentication state. No owner/manual record was reset. A narrowly guarded check for an early M6 Maya fixture missing role metadata affected zero rows; it could not overwrite a non-empty profile.

## 6. Practical UAT and retained gates

Private guide: C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m6-uat.html. Private state/credentials stay in m6-uat.private.json outside Git/public roots. --desk regeneration is non-destructive and shows only designated fictional guest codes/booking previews. The original one-time --create preparation is complete; do not reset it. Fiction: Alex Morton (owner), Olivia Banks (registered customer), Jamie Cole (Willowbrook Yard manager), Maya Ellis (guest); optional Nina Ward tests a fresh first-time request. Credentials are in the private guide only. Venue: Willowbrook Equestrian, organisation 8; Willowbrook Yard 11 and Cedarfield Arena. Prepared calendar date: 26 December 2026. Holds expire normally; a stale pending fixture needs a fresh request, never a database reset.

Six independent grouped scenarios cover public privacy/calendar, rule management, registered consecutive bookings, guest approval/repeat/cancellation, operational modes/scopes, blocks/events/notifications. Existing relationships plus pending/confirmed records avoid onboarding prerequisites. Optional guest reminders are controlled from authenticated management; existing registered reminder preferences remain in Notifications. Owner checks clarity, narrow screens, keyboard/native zoom and flow; automated abuse/concurrency checks need not be manually repeated.

M0-B, real-data/logging privacy, real mail/payments, production load/abuse, scanning/recovery/admin/MFA/Takeout/closure and unexecuted wider browser/assistive/accessibility checks remain open. No unexecuted check is a pass; local M6 is not production readiness. All existing future backlog (including owner Ideas/Reference material, care/PWA/offline/social/WhatsApp and later commercial/event requirements) is preserved. No M6 merge, deployment, M7, desktop control or system configuration changes.

## 7. Completion checkpoint

Complete local package is ready for owner UAT, not accepted or merged. Final consolidated command: HORSELANE_TEST_CONFIG=<protected test JSON> php -d xdebug.mode=off vendor/bin/phpunit — **161 tests / 1,186 assertions passed**. Trusted local bin/verify-m6-uat.php --ca=<protected public CA> passed **44 checks**. PHP lint passed **170 files**; published asset consistency, Composer strict validation and platform requirements passed. Composer audit --locked passed with **zero advisories** after rerunning with network access; the sandbox attempt could not contact Packagist and was not treated as a pass. Existing CLI Xdebug settings were not changed.

Reviewed staging: **65 files**, zero matches against nine protected credential/password values and no private-key material. No private guide, credentials, mailbox, upload, backup, original branding archive or unrelated owner Ideas/Reference material is included. The original approved M6 specification is included under its fixed filename. Implementation commit 442e5435591a35a8113c4c4a0ac6f1b358937c8a passed [GitHub Actions 50253056500](https://github.com/stuartclennett/HorseLane/actions/runs/50253056500): both MariaDB 11.8.9 and 11.8.10 jobs passed, each with 161 tests / 1,186 assertions, 170-file PHP lint, asset consistency, Composer validation/platform checks and zero dependency advisories. This evidence update is documentation-only; its own CI is checked separately before handover.

## 8. First owner M6 UAT refinements — 19 December 2026 (F65), local only

Rule collection now displays effective start/end, Ongoing (no end date) and weekdays. Preview uses a dated slot/status/price/access/conflict table plus blocking-conflict summary, including overlaps beyond the seven-day sample. Existing reservations and facility blocks are shown with clear detail; they never silently lose their times or agreed snapshots. Initial primary Preview slots and conflicts leads to explicit Save availability rule; final Save is visible but disabled before a valid preview. Long results provide Save above/below. Changes invalidate readiness on the client and the server-session preview fingerprint; actual Save rechecks current rules/permissions/reservations. Consuming preview readiness prevents a repeated create-submit from inserting another rule. No schema/migration/system changes.

Investigation: the matching saved Indoor School rule is ID **10**, name **Cheap evenings**, revision **3**, effective **18 December 2026**, ongoing, weekdays **Monday–Thursday**, **17:00–21:00**, 30-minute slots, public £5, active. The venue and facility are published, hire enabled, and the underlying facility permits visitors. The guide’s 26 December date is Saturday, so omission is correct. Anonymous availability on **21 December** contains eight evening slots and ends **21:00**; **26 December** ends **17:00**. The generator/rendering already iterate every applicable rule, with no fixed 17:00 clipping. A derived per-facility range label now makes that explicit; early/late regression covers 07:00–21:00 as well. No weekday, publication, rate or rule-row change was made.

A read-only actual-owner HTTPS preview and public Monday/Saturday check passed **16 checks**. Saved rule row serialisation and total rule count matched the protected before-snapshot exactly: no owner rule was altered and no duplicate rule created. All mutating regression scenarios use horselane_test only; development records were not reset.

Targeted real MariaDB BookingTest/BookingFields regression: **22 tests / 221 assertions passed**, including existing concurrency/privacy and three new rule-preview/early-evening cases. Guarded HTTPS M6 suite: **2 tests / 143 assertions passed**, including initial primary action, read-only preview, stale/no-preview/replay rejection, final Save, ongoing/start-date display, conflict-table blocking and public weekday/hour output. Private application configuration restored exactly after the test window. Initial headless rules/tables/calendar regression: **326 checks passed**; final stale-save UI checks recorded below. Nine changed PHP files linted successfully; application asset consistency and whitespace checks passed. Existing marketing files remain untouched and excluded from publishing.

Combined private m6-uat.html regenerated with existing primary credentials still at its top, updated Preview → Save instructions and direct links to the saved rule and Monday/Saturday comparison. These are focused follow-up checks; no need to repeat unrelated owner UAT. Existing M0-B/accessibility/browser/privacy/launch gates remain open. No commit/push/remote CI, merge, deployment or M7 under the current owner hold.

Final focused headless `--rules-only` run passed **72 checks**, including fresh-preview Save readiness and invalidation after field changes. The added state check initially followed the harness’s intentional checkbox-click test, which correctly invalidated readiness; reran it on a fresh document without weakening assertions. Native browser/assistive checks remain owner requirements, not inferred passes.

## 9. Approval default and guest confirmation UAT — 20 December 2026 (F66), local only

Owner-approved default is now None; all three modes remain. Reviewed migration 0017_booking_approval_default_none changes only the SQL column default. Lazy policy creation explicitly inserts none without overwriting an existing row. The historical 0013 migration/checksum and earlier evidence remain unchanged. Rehearsed on isolated MariaDB before development application. Protected full schema/data backup SHA-256 **439fd64ceec2ee39628d078cb54ad346d39ed2e689d9929a7e0e98ff96e56f45**, under AppData HorseLane backups/pre-m6-approval-none-<timestamp>. Existing policy rows compared unchanged immediately after migration. Only primary demo organisation **8** was separately set to None through its owner’s audited policy service; other policy rows and all booking rows compared unchanged. No service/global/schema-engine/account-privilege configuration changes. Recovery uses reviewed forward default DDL or a scoped owner-approved policy correction, not a blind database restore.

Verified-guest reminder saves validate ownership of the booking used for return context, update only optional preferences, show success and redirect to its public venue/facility/location/local-date calendar. Guest session/eligibility are retained. No reminder preference controls change reservation status/revision/snapshot; cancellation remains an explicit secure POST. Removed the preference form’s Cancel link only. Added Return to Bookings immediately before Cancel booking, with responsive wrapping. Current verified guest name is read from the scoped server guest context and escaped beside End guest access; no posted/query name is trusted. No guest-verification bypass is introduced by None.

Targeted default/guest test: **1 test / 9 assertions passed**; complete focused BookingTest/BookingFields regression: **23 tests / 230 assertions passed**, including concurrency and explicit First/All policies. Guarded M6 HTTPS: **2 tests / 178 assertions passed**, including preference on/off redirects, success feedback, current guest identity/session, exact unchanged booking-row comparison, navigation/cancellation ordering and no preference Cancel. Exact private configuration restoration completed. Headless M6 regression: **331 checks passed** before adding dedicated authenticated-guest fixtures; final guest-specific result follows below.

The combined private UAT guide is regenerated with unchanged canonical credentials at the top, ordinary None booking flow, explicit guest verification, reminder/return checks and optional First/All scenarios that restore None afterwards. --desk does not change policy or reset data. Explicit first-time fixture preparation now refuses while None is selected, asking the owner to deliberately choose the approval scenario first rather than silently changing the ordinary setting. No new UAT account pool, live email/payment, deployment, merge or M7. The existing no-push hold remains; current remote CI is not claimed for these uncommitted changes.

Final authenticated-guest headless `--guest-only` check passed **40 checks** at 320/375/768/1024/1440 widths, including the preference form, guest identity and adjacent return/cancel controls; this is not a native zoom/assistive pass. Nine changed PHP files passed targeted lint; published application assets and whitespace checks passed. The prior 331-check M6 run remains a separate executed checkpoint. No remote CI was run for the current local-only changes.

## Formal acceptance — 20 December 2026 (F67)

Owner reports successful UAT and formally accepts both milestones, including already implemented corrections. Prior pending-UAT/no-push/main-merge holds above are historical and superseded for the accepted package by this explicit instruction. Final regression, reviewed branch publication and passing branch/main CI are required before closing publication. Verification evidence follows below; do not infer unexecuted passes. Minor cosmetic/usability items carry to the feature-complete end-to-end review; no new milestone scope. M0-B, logging privacy, outstanding browser/accessibility/security/launch checks remain open. No deployment or M7 implementation authority.

### Final local acceptance verification

Executed on PHP 8.5.13/local MariaDB 11.8.10 using isolated test credentials: full PHPUnit **174 tests / 1,297 assertions passed**; PHP lint **189 files passed**; full headless layout/interaction regression **869 checks passed** (including narrow/reflow approximations, not native zoom or assistive-technology certification). Application-only asset check, strict Composer validation, platform requirements and locked dependency audit passed, zero advisories. No marketing files changed during acceptance preparation.

Final guarded HTTPS regression passed: M2 **111 checks**, M3 **87**, M4 **131**, M5 **2 tests/169 assertions**, M6 **2 tests/178 assertions**, M6.5 **1 test/92 assertions**. Every window restored the exact private application snapshot. Automatic permission review timed out before the first HTTPS command started; the permitted single retry ran successfully. No action was inferred unsafe, no system configuration changed, and no guard was bypassed.

Current private guide acceptance wording was regenerated without resetting owner demonstration data. Review/staging excludes owner Ideas/Reference material, credentials, registry/passwords, private mail/certificates/configuration/backups/uploads and generated runtime files. Branch CI and subsequent main publication results are recorded after actual execution below. Existing dated counts/holds above remain historical checkpoints, superseded only by F67 for this accepted package.

### Accepted branch CI and main integration

Acceptance commit **f1cfd9275a95da87ddf3fa5a85e0170e874cd3ab** passed [GitHub Actions 50664863968](https://github.com/stuartclennett/HorseLane/actions/runs/50664863968) on MariaDB **11.8.9 and 11.8.10**, each with **174 tests / 1,297 assertions**, 189-file lint, asset/Composer/platform checks and zero dependency advisories. Reviewed acceptance commit: 38 files; complete tracked-tree scan: 367 files against eight actual protected credential values, zero secret/key hits. Private registry/passwords/configuration/runtime and unrelated owner files excluded. Main integration uses a temporary checkout to preserve the served checkout and marketing files. The merge contains the verified application tree plus documentation evidence; main CI is checked after publication, not assumed passed.

### Completed main publication — 20 December 2026

Merge **bed97e532dd504fda3f9238d0cf4b72d2e69103a** was pushed to main without conflicts. [Main Actions 50665187600](https://github.com/stuartclennett/HorseLane/actions/runs/50665187600) passed on MariaDB 11.8.9 and 11.8.10: **174 tests / 1,297 assertions each**, lint/assets/Composer/platform checks and zero dependency advisories. The first 11.8.10 job failed before testing because the public image registry returned `toomanyrequests: Data limit exceeded`; rerunning only that failed job succeeded (attempt 2). No application/check/configuration changes or weakened assertions were needed. The merge application tree matched the passing branch; only acceptance evidence differed. Final evidence-only publication is also checked by CI; its result is reported at completion rather than presumed here.

Accepted for local development. Preserve carried browser/accessibility/security/logging privacy and M0-B requirements, and the feature-complete end-to-end cosmetic/usability review. No deployment or M7 implementation.
