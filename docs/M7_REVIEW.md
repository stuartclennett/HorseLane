# M7 — Clubs, competitions and tuition

**Status:** local implementation complete and published with passing branch CI; ready for owner UAT. **Owner UAT and acceptance remain pending.** Work is on `codex/m7-clubs-competitions-tuition`, authorised by F68. No main merge, deployment or M8 authority.

Baseline: accepted M6/M6.5 main `c59cdb92c85375556be4bd37066bedbd72dbd9c0`, with [final main CI 50665759303](https://github.com/stuartclennett/HorseLane/actions/runs/50665759303) passing both MariaDB versions. The approved scope is `M7_CLUBS_COMPETITIONS_AND_TUITION.md`; existing specifications/decisions and Country Estate design remain authoritative.

## 1. Delivered workflows

| Approved journey | Implementation |
| --- | --- |
| Premises-free clubs | Configurable annual/monthly membership types, exact zero/non-zero fees, snapshotted periods, manual enrolment/renewal, verified applications, confirmed guardian references and retained account history. No dummy location or duplicate login. |
| Teams and communication | Dated team membership, scoped manager, external/linked attendance, verified audience preview and deduplicated synthetic operational messages. Team management grants no wider Directory/finance/other-team access. |
| Events and venue hire | One common event/class/session model, public/private/unlisted visibility, independent eligibility, owned or reusable external venues, explicit venue confirmation and atomic multi-facility parent reservation with one whole-hire amount. External references never claim another tenant's availability. |
| Competition entry | Registered or verified guest entry, multiple horse/rider selections and combined review/terms, configured M6 approval/bans, capacity and duplicate checks, capped pending holds, explicit withdrawal/approval and immutable fee/terms snapshots. Booker, rider and payer remain distinct. |
| Event day and results | Contextual roster, manually maintained running positions/start times/attendance/results, protected corrections, CSV and dedicated print view. Public projection requires explicit adult consent and excludes declared/known juniors and protected represented riders. |
| Private tuition and clinics | Instructor activity/designation, 30/45/60-minute appointments, bounded recurring generation with breaks/gaps, readable preview/conflicts, individual/group sessions, explicit moves/price changes and own instructor blocking. Account-linked instructors cannot overlap across venues/organisations. |
| Owned lesson facilities | Ordinary availability creates no physical block. A confirmed/held private lesson reserves only its sold interval using the same M6 tenant mutex/conflict predicate. M6 hire versus lesson races cannot both win. Expiry/withdrawal releases only its generated reservation; separate clinic/event whole-area hire remains intact. |
| Shared identity, calendar and notifications | Existing personal/organisation month/week/agenda source projections; generated blocks are not duplicate calendar events. Existing verified guest sessions and durable queue/preferences/worker reused. Current designated staff can read only their own teaching roster and use app sessions for attendance/own unavailability; revocation is rechecked. |

Initial guest/account association uses existing two-party contact confirmation. Email equality alone grants nothing. Verified activation captures bounded historical entries/memberships; unlinking retains authorised history read-only and exposes no later guest records. History receipts do not grant original-booker cancellation rights. Active account-bound membership remains independent of an optional customer relationship.

No invoice, payment, refund, federation scoring, paid service, frontend framework, new mandatory infrastructure or real delivery was introduced. Expected GBP amounts are not payment confirmations. Public transactional pages remain application functionality, separate from the independently maintained marketing website.

## 2. Schema, preservation and recovery

- **0018:** instructor activity; club types/periods/guardians/teams/attendance; common events/items/orders/entries; instructor availability/blocks; operational messages/recipients and protected audit; existing notification-source extension.
- **0019:** explicit account/booking-contact reference without customer-profile-sharing authority.
- **0020:** bounded entry history receipts and optional local hirer contact.
- **0021:** optimistic instructor-block revisions.
- **0022:** source-linked ordinary lesson reservations. `event_items.reservation_block_id` links the interval; `hire_blocks.participation_order_id` identifies its authorised order. A block must have an actual creating account or a source order. Nullable `created_by` represents accountless guest provenance without falsely attributing an operator action. Generic M6 block editing cannot alter a generated lesson reservation.

Every new table explicitly specifies InnoDB. Composite tenant FKs, service authorisation, parameterised SQL and current locking reinforce isolation. Original migration files and historical prices/relationships are unchanged. No database-account privilege, service, Apache, hosts, certificate or global permission changes.

| Protected snapshot before dev execution | Original rows compared unchanged |
| --- | --- |
| Before 0018–0021: 72 tables; SHA256 `28b6193545abfae86147e50a9f1b16a59848b26643d4fde74ed9908a011e9847` | 1,937 |
| Before 0022, including established M7 demonstrations: 90 tables; SHA256 `8872f2e41bc964f0e216a32322cf1c42269a192fb2cacd53841a9f766879905f` | 2,226 |

Executed using the existing `bin/snapshot-local.php --dev`, scoped `bin/migrate.php --environment=dev --config=<private migration file>` and read-only `bin/verify-m4-preservation.php`. The existing snapshot/comparison utilities retain their filenames; protected snapshot files stay outside Git/web roots. Test rehearsals preceded each development application.

Recovery is reviewed additive retention/forward repair, not destructive automatic down/reset. MariaDB DDL may partially commit; an interrupted migration is not blindly rerun. Retain generated reservation/history rows and original protected evidence when reverting code. The designated fixture manifest refuses blind recreation of a partial phase.

## 3. Actual verification

| Executed check | Actual result |
| --- | --- |
| Full local `php -d xdebug.mode=off vendor/bin/phpunit` using isolated test credentials | Latest full checkpoint: **191 tests / 1,468 assertions passed**. The final identified-payer regression was then added and passed in the focused run below; final cold branch CI is recorded after execution. Earlier checkpoints 187/1,406 and 188/1,425 are superseded. |
| Focused MariaDB M6/M7 service/concurrency runs | Final combined M6/M7 run: **37 tests / 352 assertions passed**. The added explicit stale-price check then passed **1 test / 8 assertions**. Separate owned-reservation tests passed 2/23; instructor/activation tests 2/38; payer/represented-rider tests 2/14. Cold CI executes the complete final test set. |
| PHP lint and application asset consistency | **212 files passed**; four application asset roots consistent; marketing excluded. Subsequent focused syntax checks passed; final CI runs lint again. |
| Composer strict validation, platform requirements, locked audit | Passed; **zero advisories**; no new dependency/lock change. |
| Full headless Edge layout/interaction regression | **1,342 checks passed**, widths 320/375/768/1024/1440 and selected reflow approximations. This is not a native 200% zoom, assistive-technology or cross-browser certification. |
| Guarded HTTPS regression | M2 **111 checks**, M3 **87**, M4 **131**, M5 **2 tests/169 assertions**, M6 **2/178**, M6.5 **1/92** passed. Final M7 **3 tests/214 assertions passed**, including owned reservations, shared-calendar deduplication and public privacy. M6 was repeated on the final reservation implementation: **2 tests/178 assertions passed**. TLS/Origin/CSRF/cookies stayed strict and exact private application configuration was restored. |
| Established local synthetic worker | **26 in-app / 33 local-file email** outcomes, zero failures, retries, uncertain outcomes or skips in the executed run. Later fixture additions may enqueue further legitimate synthetic jobs; no real mail transport exists. |

Coverage includes real MariaDB last-place/instructor races, M6 hire versus atomic event and ordinary lesson reservations, duplicate/idempotent submissions, stale terms, protected history, guardian/member eligibility for the actual rider and event date, tenant/teacher/team negative access, public participant privacy, independent guest verification/approval and notification reauthorisation/deduplication.

The first HTTPS preflight used an incorrect public-CA filename and refused to run; the existing correct CA was used without weakening TLS. Running M2 and M3 back-to-back initially produced **HTTP 429** at M3 `link_offer_review`; redacted request metadata confirmed the expected POST limit. Pacing subsequent suites through normal 60-second windows passed. No counters/limits/security settings were cleared or relaxed. These transient verification issues are resolved, not concealed as initial passes.

## 4. Practical owner UAT

One private walkthrough: `C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m7-uat.html`. It lists all permanent fictional profiles/passwords first, with six grouped journeys, direct links and expected outcomes. Jamie's limited teaching and owned-school lessons are parts of the tuition journey, not additional prerequisite chains. Run `php bin/prepare-m7-uat.php --desk` to refresh private code retrieval; this does not reset records. Codes remain scoped, expiring, single-use and absent from public pages/URLs.

Prepared examples reuse Alex Morton, Olivia Banks, Jamie Cole and the other canonical identities. Bracken Vale Riding Club has current adult/junior/guardian/non-account members and a team; the Winter Show has classes, Olivia's established entries and a separate Nina pending request. Alex Morton Tuition has private lessons, clinic sessions with a break and a limited Jamie teaching assignment. Willowbrook has the separate two-ring hire and ordinary Indoor School lessons. Existing M1–M6.5 data, user-entered rules, canonical horses and non-demonstration records were not reset or consolidated again.

Working entry points:

- Club: `https://app.horselane.test/index.php/account/events?organisation=9&section=members`
- Winter Show: `https://book.horselane.test/index.php/events?organisation=9&view=detail&id=2`
- Tuition: `https://app.horselane.test/index.php/account/events?organisation=10`
- Jamie's own roster: `https://app.horselane.test/index.php/account/events?organisation=10&section=teaching&view=detail&id=13`
- Owned-school lesson: `https://app.horselane.test/index.php/account/events?organisation=8&view=detail&id=6`
- Personal participation: `https://my.horselane.test/index.php/account/events?section=personal`

Owner UAT concerns practical workflow and human visual/accessibility judgement. Do not manually repeat the automated security/concurrency suite. Memberships/invitations/entries needed for review are already established; fresh guest verification is the deliberate security step.

## 5. Boundaries and outstanding requirements

Owner acceptance and merge authority are outstanding. No deployment or M8 implementation. Preserve M0-B, production admin/MFA, logging privacy before secret-bearing URL/real-data use, retention/Takeout/closure, backup/recovery/operational-launch requirements and previously unexecuted browser/accessibility/security checks. None is marked passed by local UAT or headless automation.

Generation is bounded to the declared event horizon (maximum one year/500 generated sessions per operation); an operator explicitly extends future bounds and previews additional windows. No automatic travel optimisation, cross-organisation venue synchronisation, complex team scoring, automatic financial posting or specialist competition engine. Those remain the approved later gates. Minor cosmetic/usability refinement belongs in the comprehensive feature-complete end-to-end review rather than expanding M7.

## 6. Publication verification

File review staged **64 authorised files** and scanned **392 tracked files** against **10 actual protected password values**, with **zero credential/private-key hits**. Private configuration/registry/passwords, certificates, backups, uploads, runtime data and unrelated owner Ideas/Reference files are excluded. All 22 marketing files retain aggregate SHA256 `a171df4ceb1d26844d0efdd207ca2918a8f9e02cdf2aeb8d51e7721d5f87caf7`; no marketing change is staged.

Implementation commit `ebdd94c86854e63e13386c3c5aec1dbd6fcdfab0` is pushed to the milestone branch. [GitHub Actions 50677838654](https://github.com/stuartclennett/HorseLane/actions/runs/50677838654) passed on MariaDB **11.8.9 and 11.8.10**, each with **192 tests / 1,475 assertions**, plus lint, asset consistency, Composer validation/platform checks and dependency audit. The initial 11.8.9 container download hit the registry's `toomanyrequests: Data limit exceeded` before tests; a failed-job-only retry passed without configuration/test changes. This cold final suite supersedes the earlier local checkpoints above.

After the final fixture extension, the existing synthetic worker delivered a further **2 in-app / 2 local-file email** outcomes, with zero failures/retries/uncertain/skipped outcomes. The private grouped guide was regenerated without resetting data. Evidence-only documentation follows on the same branch; its final CI is verified separately. Main remains the accepted M6/M6.5 baseline until the owner separately accepts/authorises M7 merge.

## 7. Shared organisation shell refinement — F69 (21 December 2026)

Owner requests permanent organisation dashboards/context/navigation and account-level creation allowances before acceptance. Implemented on the existing M7 branch. Migration 0023 is additive metadata only, reviewed before development execution: explicit InnoDB, account/FK constraints, nullable preference and development-source allowance. Existing account transaction locks serialise allowance checks with creation; idempotent repeats remain stable. Existing creator provenance is counted, not employment/membership. Private local/test configuration fallback 25 is a reversible development setting, not a production plan. No privilege/service/system change or M8 billing.

Dashboard summaries and navigation combine configured non-archived activities, current capabilities and permitted sites. Existing draft setup remains labelled; no commercial activation is inferred. Last organisation is account-persisted and revalidated, with sole/chooser/eligible-onboarding fallback. Domain services retain their own authorisation. Existing event/member projection bounds (up to 1,000 source rows; teams up to 500) are disclosed in the dashboard; direct operational lists remain authoritative. M7 remains pending owner UAT/acceptance. Actual migration preservation, focused regression, HTTPS/headless and CI results follow execution below.

### F69 execution evidence

- Migration 0023 rehearsed in isolated MariaDB tests, then applied with scoped development migration credentials after protected snapshot SHA256 902f2daf8468189b75aa6572a4038d004787d230e64dcd949bf24bf943ab6b36 (90 original tables). bin/verify-m4-preservation.php compared **2,266 original rows unchanged**. No destructive migration/reset or source-record rewrite. Recovery retains additive metadata and uses reviewed forward repair.
- Focused php -d xdebug.mode=off vendor/bin/phpunit --filter OrganisationWorkspaceTest: **6 tests / 52 assertions passed**. Includes persisted preference across sessions, revoked access, sole/multiple/no organisations, per-account allowance/idempotency, real concurrent limit race, combined navigation, private-location negatives, login/open/select routing and genuinely open teaching availability. OrganisationTest plus the earlier four shell tests passed 12/154.
- Full local suite checkpoint executed 197 tests / 1,524 assertions with one obsolete view-fixture failure; the fixture now supplies the request-scoped shell, matching actual HTTP composition. Final Unit suite passed **93 tests / 436 assertions**. Final complete branch CI will record the updated test set below; the initial checkpoint is not recorded as a pass. The creation race initially exposed an RR snapshot issue and passed after changing usage to a locking current read under the account lock.
- Guarded bin/verify-m7.php: **4 HTTPS tests / 269 assertions passed**; bin/verify-m6.php: **2 / 178 passed**. Existing trusted CA, TLS verification, Origin, CSRF and host-only cookies retained; exact private application configuration bytes restored in finally. No Apache/PHP/service settings changed.
- Headless node bin/verify-layout.mjs checkpoint: **1,381 checks passed**, including three dashboard fixtures. After sidebar consolidation, focused --shell-only passed **59 checks**, 320/375/768/1024/1440 widths. One focused browser startup timed out at Page.enable; a single sequential retry passed. No physical desktop control, concealed overflow, TLS bypass or claimed native zoom/assistive-technology pass.
- PHP lint: **217 files passed**; application asset consistency passed, marketing excluded. CLI asset invocation emitted the existing Xdebug log-path diagnostic; no global/CLI INI changes were made.
- Canonical Alex account renders verified for existing organisation IDs **6 (Willowbrook livery), 8 (Willowbrook venue/instructor), 9 (Bracken Vale club), 10 (Alex Morton Tuition)**. Names/data are preserved. The chooser adds activity descriptions to distinguish the two existing Willowbrook records. Private grouped guide regenerated; its new opening section covers only this shell refinement before the unchanged operational journeys.

Owner visual/workflow UAT remains pending. No merge, deployment or M8; all existing manual/launch/privacy gates remain outstanding.

### F69 publication result

Implementation d5a7ea0128a5aa89446572b2e06bf59b35bcdfcb is pushed to the existing M7 branch. [CI 50760474208](https://github.com/stuartclennett/HorseLane/actions/runs/50760474208) passed both MariaDB 11.8.9 and 11.8.10 without retries: **198 tests / 1,527 assertions each**, lint, asset checks, Composer validation/platform checks and zero audit advisories. This is the complete final automated regression result, superseding the earlier local checkpoint failure. Reviewed 35 included files against 10 protected password values: zero credential/private-key or excluded-file hits. Private configuration, protected snapshots, uploaded/runtime data, marketing and unrelated owner files are excluded. Main remains c59cdb92c85375556be4bd37066bedbd72dbd9c0; M7 is unaccepted/unmerged. Evidence-only follow-up is published on the same branch, with its final CI checked separately.

Final context hardening clears organisation-scoped saved hire selection/rule previews, event review/return state and module notices only when the validated organisation changes. A focused switching test asserts these cannot carry into the new workspace. No account identity, personal state or permission grant is changed. The subsequent branch CI covers this final addition.

## 8. Owner corrections — F70 (in verification)

Membership contacts, independent show publication/status, simplified classes, automatic competition confirmation, inline organiser entry, public calendar links and full-height sidebar are implemented on the existing M7 branch. The owner explicitly keeps admin activation pending; lookup maintenance UI is therefore outstanding. Stable lookup data/retirement references are present without an unsafe writer or new dependency.

Reported reference 563b7c2e11ade6e3f0c8889fd48d12b4 correlates with the protected structured RuntimeException record. The approval transaction referenced an undefined organisation variable in its customer-approval insert; it now uses the validated tenant. Competition-specific legacy confirmation no longer changes hire/tuition customer approval. Real MariaDB regression covers both paths. Nina Ward's existing order **2**, In-hand showing, was independently verified still pending, revision 1, expiry 27 Dec 2026 19:32 UTC; it is deliberately not approved/declined by implementation work. Class editing failed to select its item row (wrong section branch); it now loads only the item in the authorised parent show and retains entered values on errors.

0024/0025 were rehearsed against isolated tests, then applied with scoped development credentials following protected snapshot c811577e8a42151b31b432acb3d8f62be9d5073acbb80479ba9693f342d93276 (92 original tables). Comparison verified **2,283 original rows unchanged**. New metadata columns/lookup rows are additive; original fields, identities, holds and snapshots remain. The normal checksum gate caught a draft 0024 edit after its first test rehearsal; the exact applied file was restored and the privacy correction added as 0025, rather than rewriting history/resetting tests. Recovery retains additive metadata and uses reviewed forward repair; no blind DDL retry or destructive down/reset.

Actual final verification and changed-only private UAT reference follow below. No merge, deployment or M8; all launch/privacy/accessibility/browser requirements persist.

New inline/member contact creation does not assert independent account-claim age eligibility (independent_claim_allowed=0 until the existing authorised eligibility process confirms it). No age is inferred from a name, membership label or email, and no new account/link is created. Existing verified links and contact flags remain unchanged. Generic legacy telephone values remain Other phone rather than being silently relabelled Mobile; explicit mobile-labelled methods populate Mobile phone.

### F70 verification and review handover

- Full applicable local suite: **206 tests / 1,582 assertions passed** at the consolidated checkpoint. Later focused checks passed for the final live-phone projection (1/9), show/phone projection together (2/21), and member/inline-participant validation (2/16). Final cold CI below executes the complete updated test set, including the additional assertions. The old competition-pending assertion was deliberately updated to confirmed under F70; tuition expiry/approval coverage remains and explicit legacy confirmation has its own test.
- Guarded M7 HTTPS: **5 tests / 321 assertions passed**, including inline errors/value retention, member summary fields, populated existing class editing and removal of redundant rider controls. TLS/Origin/CSRF/cookies remained strict; exact protected application configuration bytes restored. Existing M6 HTTPS regression also passed **2 tests / 178 assertions**; final CI is recorded after completion.
- Full headless Edge layout checkpoint: **1,924 checks passed**; final M7-focused layout run: **688 checks passed**, including full sidebar/shell-height background geometry, narrow widths and existing form controls. Native zoom/cross-browser/assistive technology remain unexecuted, not passed.
- PHP lint: **223 files passed**; four application asset roots consistent; marketing excluded. No Composer dependency change, admin activation, system/service/account-privilege change, destructive cleanup or real email.
- Actual canonical Alex views returned 200 for member creation, the existing In-hand class editor, Nina’s still-pending order and the show editor. Preparation regenerated the same private m7-uat.html with the permanent profiles/passwords at the top and **five changed-only groups**, direct links/expected outcomes and private guest-code retrieval. No previously successful unrelated UAT is requested. Nina’s resolution remains an owner action.

Outstanding: privileged lookup maintenance UI and remaining configurable-list adapters stay pending the owner's admin/MFA decision; this is not claimed implemented/verified. All established launch/privacy/manual testing gates remain. M7 awaits owner acceptance; no merge, deployment or M8.

### F70 publication result

Implementation e8840b2a620cf1b5b850924f93ec045c8b618d21 is pushed to codex/m7-clubs-competitions-tuition. [CI 50773163062](https://github.com/stuartclennett/HorseLane/actions/runs/50773163062) passed MariaDB **11.8.9 and 11.8.10**, each with **206 tests / 1,585 assertions**, lint, asset consistency, strict Composer/platform checks and zero dependency advisories. The initial 11.8.9 image download was registry-rate-limited before tests; its failed-job-only retry passed without code/test changes. This final complete suite includes the later focused assertions and supersedes checkpoint counts above.

The 41 included files were reviewed against 10 protected password values with zero credential/private-key/excluded-file hits. No private guide/passwords, snapshots, runtime logs, uploads, marketing or unrelated owner files are committed. The evidence-only follow-up remains on the same branch and its CI is checked separately. Main remains unchanged; M7 is pending owner acceptance, with admin lookup activation/adapters explicitly outstanding and all launch/manual gates retained.

The final terminology audit also removes composite class/session wording from validation and unavailable-record feedback. This text-only correction follows the passing implementation run above; final branch CI covers it separately.

## 9. Focused event/show editor correction — F71 (verification in progress)

Root cause: event-detail child entries do not carry event_kind. The view incorrectly used them to classify the parent; a show with entries therefore rendered show fields without constructing their values. Parent event kind now takes precedence. Dates and optional start/end times are populated; unchanged displayed minutes preserve exact original seconds and the stored event timezone. Independent entry-window instants are preserved as well.

One Venue section replaces activity/venue reference clutter. Existing locations/external records are reused; new external records use shared profile validation and the existing event transaction/setup-operation mechanism. Saved unlinked venue names remain valid without forced conversion. Private record addresses are never automatically copied into public visitor information. Existing venue relationships and own-facility reservations are retained; changing a reserved venue requires explicit resolution. Business Activity is internal, with old associations preserved and new ones inferred. No migration, reset, system change, new dependency, marketing modification or admin activation.

Targeted MariaDB tests passed **3 tests / 25 assertions**, covering exact timestamp/snapshot preservation with existing entries, atomic/reused/scoped external venues, and unchanged own-facility reservations/private-address boundaries. Actual HTTPS/layout/CI evidence follows. Existing unrelated UAT need not be repeated. All outstanding M7 acceptance/admin/launch/privacy/manual testing gates remain.

### F71 actual verification

- Focused real-MariaDB Event tests: **29 tests / 258 assertions passed**; the exact-instant regression also passed separately (1/9) after the final no-op preservation adjustment. No database migration was needed. Initial new-test teardown omitted external venue fixtures; fixture-scoped cleanup was corrected, and the targeted cases passed without resetting any database.
- Targeted guarded HTTPS form test: **1 test / 36 assertions passed**. It creates an existing-entry show, parses and submits its actual editor form with only description changed, compares all four timestamps plus venue ID/name, and exercises inline venue creation. Existing TLS, CSRF, Origin and secure cookie controls remained intact; exact private configuration bytes restored.
- Actual canonical Bracken Vale Winter Show edit returned 200 with **3 Jan 2027, 09:00–17:00**, opening date 20 Dec 2026 and closing date 2 Jan 2027 populated, no activity selector, and the business record unchanged by this read-only check. Owner records were not saved or reset.
- Focused headless M7 check: **952 checks passed** at widths 320/375/768/1024/1440. Added checks switch own/external/new venue modes and assert inactive fields are both hidden and disabled. This is no substitute for native browser/assistive-technology testing.
- PHP lint **225 files passed**; four application asset roots consistent, marketing excluded. No system setting, privilege, dependency, migration or live-delivery change.
- Private m7-uat.html now opens with the focused Alex editor check; earlier UAT groups are collapsed reference material and do not need repeating. All previous acceptance, admin activation, privacy, manual-testing and launch gates remain. Final branch CI is recorded after execution.

F71 implementation cbf299a8d8177042205c11e3babbb70f6f752023 is pushed to the existing M7 branch. [CI 50885956779](https://github.com/stuartclennett/HorseLane/actions/runs/50885956779) passed MariaDB 11.8.9 and 11.8.10, **209 tests / 1,610 assertions each**, lint/assets/Composer/platform checks and zero dependency advisories. No retries were needed. Reviewed 23 included files against 10 protected password values: zero secret/private-key/excluded-file hits. Existing untracked owner planning/Reference material is untouched. Evidence-only follow-up stays on the same branch; its final CI is checked separately. No merge, deployment, next milestone or admin activation.

## 10. Focused class editor and shared feedback correction — F72

Owner requests application-wide plain English for new/modified screens, correct Class versus Session wording/breadcrumbs, non-duplicated validation and practical editing of classes which already have entries. M7 remains unaccepted and unmerged.

**Investigation and correction.** The prior F71 parent-event classification fix also governs class time preparation; the actual authorised canonical class GET was independently checked again: class 1 under Winter Show 2 / organisation 9 returned 200, Edit Class, saved 10:00, and Organisation / Shows / Bracken Vale Winter Show / Edit Class. It did not require a demonstration-data rewrite. Breadcrumbs previously derived a collection target from the internal `items` section, giving an unsupported Session listing; they now explicitly target the Shows collection and named show detail. All breadcrumb destinations are exercised over HTTPS.

The remaining save restriction compared parsed timestamps and rejected any time amendment whenever entries existed. Class saves now preserve exact unchanged instants (including legacy seconds), preserve duration on a genuine move and accept confirmed, conflict-checked timetable amendments without withdrawing entries. An explicit checkbox beside the current timetable acknowledges participant updates only when a populated class actually changes day/time. Existing entry IDs/status/fee/terms snapshots survive. Linked facility reservations and capacity floors remain; competition type, entry conditions and booked resources stay protected. Ring conflicts are checked on new/genuinely changed timetables; existing unchanged descriptive edits do not acquire a new named-ring conflict restriction. Existing tuition amendment rules remain. Synthetic queued participant updates identify the class and current time; no real email delivery.

Validation duplicated the error in the page summary, a field link and a further JavaScript-generated link. The shared summary helper deduplicates distinct messages; shared JavaScript reuses server feedback. Empty general-error keys previously could match an unnamed form button; those keys and non-field controls are now excluded. General arrangement conflicts are no longer arbitrarily remapped to Start Time. Relevant fields retain inline messages, accessible highlighting and entered non-sensitive values. The same summary correction is applied to account screens; other shared form feedback benefits from the JavaScript correction.

**Executed verification (21 December 2026).**

| Check | Actual result |
|---|---|
| `php -d xdebug.mode=off vendor/bin/phpunit --filter 'EventsTest\|EventClassViewTest\|FieldFeedbackTest\|AccountViewTest'` | 47 tests / 392 assertions passed, including existing M7 entry, tenancy, conflict and concurrency coverage. |
| Two focused MariaDB class amendment tests after extending notification/facility assertions | 2 tests / 28 assertions passed; unchanged seconds, descriptive editing, confirmation, ring and linked-facility conflicts, capacity floor, authorisation, unchanged reservations/entry snapshots and synthetic notification payload verified. Overlaps with the earlier run; these are not an additional unique-test total. |
| `php -d xdebug.mode=off vendor/bin/phpunit --filter testM7HttpsClassTimetableAndValidBreadcrumbs tests/Http/EventsHttpsTest.php` | 1 test / 47 assertions passed using isolated test credentials: actual rendered form submission, saved start/time/type, valid breadcrumb targets, ordinary edit, field feedback and entered-value retention, rejected unconfirmed move, successful confirmed move with entry retained. Strict TLS, Origin, CSRF and cookies retained. Protected application test configuration backed up and restored byte-for-byte/hash-checked. |
| `php -d xdebug.mode=off bin/lint.php` | 226 PHP files passed. |
| `node bin/verify-layout.mjs --m7-only` | 1,246 checks passed at 320/375/768/1024/1440 CSS pixels, including client-side feedback deduplication and no erroneous field highlighting for general conflicts. Headless Edge only; no native zoom/assistive-technology/cross-browser claim. |
| `php -d xdebug.mode=off bin/prepare-m7-uat.php --desk` | Same private guide regenerated with current class-only follow-up; canonical profiles/passwords remain at its top. No reseed/reset or unrelated UAT repetition. |

Local detailed outputs remain private (`m7-f72-focused.log`, `m7-f72-https.log`). Code commit `38ad8eeb39c2acd665439a02a5f05fda9217a602` passed [GitHub Actions 50896139955](https://github.com/stuartclennett/HorseLane/actions/runs/50896139955) on both MariaDB 11.8.9 and 11.8.10: **214 tests / 1,659 assertions each**; lint, asset consistency, Composer/platform checks and audit passed, with zero vulnerability advisories and no retry. Evidence-only publication changes no application code; its final CI status is checked separately. No unexecuted manual check is passed. The final account-summary target refinement also passed 15 targeted unit tests / 99 assertions; asset consistency, JavaScript syntax and guide PHP syntax checks passed.

**Scope and recovery.** No schema migration, dependency, service/system configuration, marketing change, real email/payment or deployment. Canonical business records were read only; only the investigator's own temporary login/session metadata was used, then that session alone ended. Migrations and historic snapshots are unchanged. Code rollback is by Git; an authorised timetable amendment can be changed again through the same confirmed/conflict-checked editor, preserving audit history. UI_Design.md, active M7 specification, decisions and handover updated. The requested wording rule was appended narrowly to the owner-supplied, already-untracked UX_Design.md; its other proposals/source assets are preserved, not approved or swept into this correction's commit. The existing asset publisher also mirrors the owner's untracked banner source to the four application roots; these unreferenced copies are excluded from this correction's commit, with marketing untouched.

Owner follow-up is only the current three-item class-editing check in the private `m7-uat.html`: breadcrumb clarity, descriptive edit/populated time, and confirmed timetable change with entries retained. All previous unrelated UAT remains reference only. Admin activation, M0-B, logging privacy and outstanding launch/browser/accessibility/security requirements remain open. No merge, deployment or next milestone authority.
## 11. Owner acceptance — F73, 21 December 2026

The owner formally accepts M7 following focused owner UAT, including the implemented corrections. This is owner-reported practical testing of the supplied workflows and focused follow-ups, not evidence that every scenario, device, accessibility check, security review or launch check was manually executed. Remaining usability/minor cosmetic issues carry into M7.5, comprehensive end-to-end review and beta testing. Privileged lookup administration remains deferred under the explicit admin activation hold. Preserve all M0-B, logging privacy, security, browser/accessibility and launch requirements; unexecuted checks remain outstanding.

F73 authorises final regression/CI, publication and the M7 merge to main. M7.5 implementation is separately authorised only after successful main CI. No LAN/hosted deployment or subsequent milestone is authorised. Actual final verification/merge evidence follows below.

F73 publication complete: final local `composer check` passed (226 linted PHP files, 214 tests / 1,659 assertions, asset consistency, Composer validation and zero advisories). Accepted branch f4b0c3a passed CI 50916656610. Merged without conflicts as main `e101f05554b5ef9c156273d4403a70aadf299f3d`; [main CI 50917229256](https://github.com/stuartclennett/HorseLane/actions/runs/50917229256) passed both MariaDB versions. Owner testing remains the focused UAT disposition above; all unexecuted/manual/launch gates remain open. M7.5 begins from this passing baseline, without deployment.
