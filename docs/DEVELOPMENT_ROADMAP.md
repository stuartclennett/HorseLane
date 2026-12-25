# HorseLane — Development roadmap and MVP sequencing

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D01–D20; foundation F09–F18 (master decision register).

## 1. Scope and status
Proposed dependency-led build sequence for Codex. Product scope is agreed at high level; detailed module drafts are not all approved. No implementation is authorised by the existence of these documents alone. User chooses milestone and approves unresolved dependencies. Stable filenames under docs/; root AGENTS.md. PHP/MariaDB, Bootstrap, GitHub, shared hosting initially and eventual AWS/RDS are fixed. Design for scale, pay only when justified. Do not build whole platform in one session.

## 2. Milestone sequence
| Milestone | Deliverable | Entry / exit criteria |
|---|---|---|
| M0-A Local readiness | Verify/configure local PHP/Apache/Composer/MariaDB, isolated dev/test/demo accounts, public roots and trusted HTTPS | Complete and owner-accepted 15 Dec 2026: 38 DB/140 web checks plus final audits/browser trust; see M0_ENVIRONMENT.md §8; subsequent explicit local M1 authorisation recorded in §9 |
| M0-B Hosted readiness | Verify selected hosting runtime, isolation, credentials, TLS, deployment/jobs/connectivity and recovery | Mandatory before any hosted deployment, including staging; remains independent of local M1; production/live-data safeguards additionally required |
| M1 Application shell | Minimal structure, shared PHP primitives, Country Estate reference, approved branding, configuration, migration infrastructure and isolated fixtures | Formally owner-accepted 16 Dec 2026 (F41); M1_REVIEW.md records actual evidence and carried-forward browser/accessibility checks. Branding/docs publication and main merge require passing CI/no unresolved conflicts; no hosted deployment or business schema |
| M2 Identity and organisation | Accounts/contact links, scoped roles, organisation/activity/location/facility onboarding, portal switch | D03 critical authority and security decisions, D04 minimal entitlement model; real MariaDB isolation tests and OM/ID scenarios |
| M3 Personal and livery foundations | Standard my. portal, horse identity/local records, residency, package/capacity, customer history | Formally owner-accepted for local development 17 Dec 2026 after focused UAT; M3_REVIEW.md records evidence/carried gates; no live billing |
| M4 Core Record Management | Approved complete core profiles, Directory, customers, private photographs, providers and existing-horse admissions | Owner-accepted after final UAT (F57), merged to main 4a2549d; both MariaDB CI jobs passed (50078514243) |
| M5 Horse Care and Extended Operations | Care histories/documents, appointments, shared calendar/reminders and simple staff rota | Formally owner-accepted 17 Dec 2026 (F59); merge/main CI authorised; M5_REVIEW.md §8 records acceptance and outstanding launch/testing gates |
| M6 Facilities and public hire | Location facility calendar, reservations, approval/bans, guest booking and public profile | Owner-accepted for local development 20 Dec 2026, including implemented UAT corrections (F67); regression/CI gates authorised main merge; M6_REVIEW.md records actual evidence and remaining launch gates |
| M6.5 Personal horse diary | Author-private journal, intentional condition/behaviour scores, adjustable single-horse graphs and direct PDF | Owner-accepted for local development 20 Dec 2026 with M6 and implemented UAT corrections (F67); M6_5_REVIEW.md records actual evidence; regression/CI gates authorised main merge |
| M7 Clubs, competitions and tuition | Instructor activity, memberships, teams, communications, event/venue reservations, classes/guest entries/results, private lessons and clinics | Owner-approved for complete local implementation (F68), on codex/m7-clubs-competitions-tuition from passing accepted M6/M6.5 main. M7_CLUBS_COMPETITIONS_AND_TUITION.md and M7_REVIEW.md govern current scope/evidence. No merge, deployment or M8 before owner authority. |
| M7.5 UX refinement | Existing first/second-pass application UX work | Further redesign paused by owner on 22 Dec 2026 to establish the M7.5A baseline; existing captures and acceptance history preserved. No automatic findings fixes. |
| M7.5A UX coverage audit | Development-only inventory, real HTTPS screenshots, offline review catalogue, findings/onboarding assessment and candidate baseline comparisons | Explicitly approved 22 Dec 2026. See UX_Audit.md and M7_5A_REVIEW.md for scope, reruns, executed coverage/exclusions. Owner visual acceptance precedes accepting a baseline; subsequent UX/onboarding remains separately scoped. |
| M7.5B Functional corrections | Guest verification and permitted details, rendering errors, booking review JavaScript/rider information, overdue classification | Explicitly approved 22 Dec 2026 (F75). Regressions and separate full audit/comparison required; preserve M7.5A. See M7_5B_REVIEW.md. No wider redesign, baseline promotion or M7.5C authority. |
| M8 Finance, payments and subscriptions | Financial foundations/manual transactions, recurring charges, invoices, external payments, entitlements, platform subscription income, reports/exports | D04/D08/D09/D10 and invoice/period/correction/tax/terms approval; provider sandbox, idempotency/refund tests; no real funds without launch approval |
| M9 Operational launch | Admin tools, Takeout/closure, backups/restore, monitoring, support, incident procedures | All relevant launch gates met; explicit owner sign-off; privacy/cessation and admin security tested |

The current milestone order is owner-approved under F57; delivery dates and unapproved future policy are not inferred. Build minimal admin, privacy, security and job infrastructure in earlier milestones whenever needed; do not postpone required safeguards to M9. M6/M7 manual-payment public flows can be exercised in synthetic environment before provider integration; live launch requires approved guest/approval/payment handling. M8 may move earlier only through a subsequent owner-approved sequencing change. Modules can be independently delivered but share core services.

## 3. Recommended first usable product slice
Candidate pilot: own livery yard, one organisation with one location, facility records and custom DIY/Part/Full packages, unregistered contacts, horse-specific residency including owner-owned horses, manual cash/bank bookkeeping, weekly/monthly charge preview, standard personal history, one public school with first-time approval, guest request/confirmation. This exercises common platform foundations without requiring competition scoring or advanced yard task automation. Candidate only: user has not selected launch MVP. Alternative early club pilot is premises-free membership, venue directory, team communications and events with manual settlement. Decide based on actual first pilot needs. Before real customer use, implement necessary Takeout, historical access, admin security, privacy, audit, recovery and approved subscription policy even if not all commercial modules exist.

## 4. Decision gates before starting
- Foundation review: F09–F14 direction confirmed in M0_RESPONSE.md; F15 runtime/host/deployment/provider/backup verification; F16 identity and authority; F17 privacy/retention; F18 module decisions. Update DECISIONS.md with explicit owner approval, date, rationale and affected specs. Do not silently mark approved.
- Master D01–D20 remain authoritative. Each module header references relevant IDs; resolve blocking subset, not every future feature. If a conflict exists, use latest explicit user decision, document supersession and update affected docs. Product requirements override speculative defaults.
- Before schema freeze: agree tenant isolation, contact/horse authority, IDs, activity cardinality, lifecycle and migration convention. Before billing: approve exact periods, numbering/tax, payments and correction rules. Before public: approval, guest proof, terms, privacy, capacity and cancellation. Before production: host, backups, incident handling, retention and access continuity.

## 5. Codex workflow
1. Read root AGENTS.md, master, UI, architecture, identity/data model, decisions and relevant module(s). Inspect existing repository status/code/migrations.
2. Produce scoped implementation plan, dependencies, assumptions, risks, acceptance IDs and explicit blocking decisions. Ask owner to approve material changes. Start only agreed independent tasks.
3. Implement small vertical slice with migrations, service layer, accessible UI and tests. Shared code not duplicated per portal. No unapproved framework/services. Keep development synthetic and local/test providers.
4. Run relevant tests (real MariaDB for DB/locking), report exact results, risks, gaps and migration/rollback plan. Update docs only for approved decisions. Keep Git commits meaningful; no push/deploy without permission.
5. Review UI against design-system page and product scenarios; obtain sign-off before next milestone. No bulk speculative feature generation.

## 6. Deferred scope inventory
Cross-organisation venue calendar sharing, external competition/governing body integration, advanced discipline scoring until rules defined, broader events directory, full website builder, custom scripts/domains, stock control/payroll, full accounting/general ledger, bank feeds/accounting APIs, native apps/offline synchronisation, GPS/veterinary integrations, microservices, automatic infrastructure scaling. AWS/RDS migration when demand and operational readiness justify it; S3 storage adapter candidate. Review deferred items separately; no implicit commitment to implement.

## 7. Suggested first Codex instruction
> Read AGENTS.md and docs/HORSELANE_SPEC.md, UI_Design.md, ARCHITECTURE.md, IDENTITY_AND_PERMISSIONS.md, DATA_MODEL.md, DECISIONS.md and DEVELOPMENT_ROADMAP.md. Do not implement yet. Inspect repository and identify M0 prerequisites, hosting checks, unresolved foundation decisions and a minimal proposed M1 plan. Use PHP/MariaDB and Bootstrap, respect fixed filenames, do not choose unapproved frameworks or deploy. Report blockers and proposed acceptance tests for owner review.

## 8. Exit and handover
Document launch acceptance, approved MVP scope, owner sign-off and remaining risks. No estimates or dates invented. Maintain progress in Git and decision register, not versioned copies of specs. Revisit this roadmap as approved decisions and pilot feedback arrive.

## 9. M0 disposition and explicit M1 gate

Owner response accepted the foundation recommendations, corrected the master filename to HORSELANE_SPEC.md and superseded Oracle MySQL with MariaDB 11.8 (11.8.9 reported), including future RDS for MariaDB. Composer/PDO, modular monolith without a mandatory full framework initially, explicit tenancy, private storage, CLI jobs as needed, compatible PHPUnit/GitHub Actions and Country Estate M1 defaults are confirmed.

M0 is split into M0-A (local) and M0-B (hosted) by explicit owner instruction. Codex verified physical-Windows CLI/web PHP 8.5.13, Composer 2.11.4 and MariaDB 11.8.10/PDO at 127.0.0.1:3307; The approved scoped dev/test/demo accounts, isolation tests, InnoDB default, loopback roots/vhosts and trusted HTTPS/session checks now pass M0-A. See M0_ENVIRONMENT.md §8 for exact results, protected backups/recovery and local limitations. M0-B remains open for actual hosting runtime/isolation/connectivity/permissions/deployment/scheduler/recovery checks. Hosted PHP 8.5.13 availability and MariaDB 11.8.9 are owner-reported; the 8.3.37 export is another domain.

M1 scope and M1-AC-01–08 are accepted, with MariaDB explicitly replacing MySQL test targets. M1 is minimal local/test structure, trusted routing/security primitives, design reference and fictional portal layouts, migration infrastructure and isolated fixtures only. M2 introduces relevant approved identity/organisation business schema. No production deployment, real mail/payments or customer data in M1. No speculative tables, generic workflow engine, scoring or premature integrations.

M0-A is complete and owner-accepted; the owner subsequently explicitly authorised local M1 following M0_ENVIRONMENT.md §6. The reference direction was reviewed and accepted for the four fictional portal layouts. The implementation follows that sequence; M1_REVIEW.md records actual evidence and remaining review gaps. M0-B is mandatory before any hosted deployment, including staging. Pricing/pilot selection, dependent authority, privacy, VAT/refund details and Stripe funds flow remain future milestone gates. M2 requires separate explicit authorisation; do not infer it from M1 implementation or design review. Production-specific checks and verified restore precede live use.

M1 remains **not formally accepted**. The separately approved Apache log-redaction change and browser form correction are recorded in M1_REVIEW.md §11. The owner subsequently approved baseline publication and follow-up corrections; codex/m1-baseline is pushed and actual PHP/MariaDB 11.8.9/11.8.10 CI passes (§13). Main is not merged and no deployment is authorised. Owner native-browser form/focus/200% zoom/keyboard feedback remains distinct from automated checks and remaining M1-AC-05 assistive/wider-browser coverage.

**Owner disposition, 16 December 2026 (F39):** CI results are satisfactory. Outstanding M1-AC-05 checks carry forward without blocking M1 acceptance; they remain unexecuted testing requirements. Continue browser/accessibility verification through subsequent development. Before formal M1 acceptance, introduce the approved HorseLane branding under its specific implementation instruction and complete the owner's final visual review. This disposition does not itself start branding work or grant acceptance. Finish remaining logging privacy review before introducing secret-bearing URL workflows. No merge, hosted deployment or M2 is authorised; M0-B remains open.

**Subsequent branding instruction (F40):** Supplied artwork is approved and locally integrated using the shared publisher/components, with the original ZIP and unused design exports excluded. Updated local previews and regression results are in M1_REVIEW.md §15. Owner visual approval of this integration is pending before any branding commit/push. Formal M1 acceptance, merge, system configuration, deployment and M2 remain unauthorised.

**Formal acceptance (F41), 16 December 2026:** The owner approved the branding integration/visual design and formally accepted M1, superseding the earlier pending checkpoints. Browser/accessibility gaps remain outstanding requirements carried forward by agreement. The owner authorised committing/pushing the accepted branch and merging/pushing main only after passing automated checks and no unresolved conflicts. The development-only design-system reference is canonical for future work. No deployment/M2 is authorised; M0-B and logging privacy before secret-bearing URLs remain mandatory.

## 10. Approved local M2 implementation sequence — F42–F47

Local M2 implementation is **authorised** under M2_DECISIONS.md §10, with unique verified email login, independent personal registration, 60-minute idle / 12-hour absolute sessions and approved logical model/criteria/deferrals. Physical schema review, security prerequisites and separate system-change approvals remain required. Preserve the accepted M1 modular PHP/MariaDB foundation, explicit InnoDB migrations, independent marketing and canonical design system; use local synthetic data and fake external transports until further approval. No new framework/service is proposed.

1. **Implement the approved decision subset after prerequisite review.** F42–F47 resolve the M2-critical subset of D03/D04/F12/F16: account/person/local-contact separation, shared-email/verification and invitation/claim authority, initial organisation creator/ownership/delegation, capability matrix, activity-instance cardinality and minimal entitlement semantics. Apply approved session/recovery defaults and deferred privileged-admin scope; no duplicate account across portals. Do not infer policy from the existing role templates. Complete the outstanding HTTP/error/proxy logging privacy review before verification/invitation/reset/claim links or any other secret-bearing URL workflow; record the result and obtain approval for any system changes.
2. **Review and migrate the minimal schema incrementally.** After documented technical review, introduce only the approved account/person, tenant-local contact/canonical-link, organisation/activity, optional location/facility, membership/grant and minimal entitlement records needed for the chosen M2 slice. Review IDs, constraints, lifecycle and indexes first. Use explicit InnoDB, composite tenant keys where appropriate, scoped PDO repositories, migration/checksum/recovery tests and isolated fixtures. Do not create finance, bookings, horse-authority or full subscription/billing schema prematurely.
3. **Implement approved identity/session workflows locally.** Use established PHP password/token APIs and narrowly scoped expiring hashed tokens, rate limits, CSRF, host-only sessions and revocation-aware server checks. Keep personal/organisation reauthentication and separate privileged admin context; no premature SSO or privileged login without its approved safeguards. Verification/recovery/invitation workflows require step 1's privacy/authority decisions and safe synthetic transport, not real mail/provider credentials.
4. **Add tenant context, capabilities and the minimum organisation flow.** Resolve organisation/resource scope from verified memberships and explicit grants, not URL IDs or role names; check applicable entitlements server-side. Implement the approved organisation/activity onboarding, optional locations (premises-free clubs), location-owned facilities, staff grants and personal/organisation portal switching. Reuse canonical M1 components and keep platform administration denied outside its approved privileged scope. Do not link/merge contacts automatically by name/email or turn a location choice into a residency/contract.
5. **Prove a small synthetic vertical slice before broadening.** Test two organisations and multiple memberships, including a club without premises, explicit authorised linking/invitations, expired/replayed/wrong-recipient tokens, revoked grants and cross-tenant resource/search/export/download attempts where implemented. Run real MariaDB isolation/transaction/concurrency cases and both CI patches; check browser/keyboard/assistive behaviour continuously and review the new screens against the canonical reference. Preserve historical access boundaries; no live customer use or destructive retention automation.
6. **Return for M2 review.** Report exact tests, migrations/recovery implications, open policy gates and synthetic demo evidence. Request separate approval for later milestones or hosting. M0-B remains mandatory before hosted deployment, including staging; M2 planning/implementation approval would not waive it.

**Amended entry/exit boundary:** No invitation or organisation is required for age-16+ personal registration. M2 identity is tenant-independent; horse/private/non-HorseLane location functionality remains later work with identity/history preserved on later yard association. Multiple same-type activities allowed; adding location creates neither activity nor subscription. Synthetic entitlements/private code delivery approved; convenient activation/recovery links retained as future requirements after logging privacy verification. Present the separate logging package before any system changes. No real data, mail, payment, hosting, direct main merge/push or later milestone is authorised. F48 authorises routine branch publication and reviewed local dev/test migrations. M0-B and carried accessibility requirements remain.

**Standing workflow (F48):** Within approved local M2, routine repository/code/docs/tests/tool use, reviewed dev/test migrations and designated synthetic fixtures, defect correction, milestone branch commits/pushes to existing origin and GitHub Actions run/repair are authorised without renewed owner confirmation. See AGENTS.md standing authorisation. Human approval remains mandatory for material product/architecture changes, new milestones, main merge/direct push, system/service/hosts/PKI/permissions/database-account changes, non-disposable destructive/genuine-data operations, unrelated projects, paid/substantial dependencies and hosting/live data/real mail/financial transactions. Tool approval is not owner approval. Consolidate restricted changes; retain tests/security/recovery and historical evidence. No Codex permission change.

## Current local M2 checkpoint — F49/F48

Implementation of the approved slice now includes reviewed migrations, standalone identity/recovery/email-change, tenant grants/contact confirmation, draft onboarding, synthetic entitlements and shared screens. M2_REVIEW.md records completed automated evidence and remaining acceptance tests; M2 is not formally accepted. F49 approved only the revised limited logging system package; native diagnostics remain and URL secrets/real data remain gated. Continue to review/finish M2 under F48, with no main merge/direct push, M3 or hosting. Earlier M1/pending-M2 statements in the chronological record do not supersede F41/F47–F49.

## M2 acceptance / M3 current authority — F50

Owner successfully tested M2 UAT and formally accepted local M2. Temporary synthetic mail/basic layouts and outstanding accessibility/browser/security/logging checks carry forward. Merge accepted passing M2 to main and verify main CI, then local M3 is explicitly authorised under F48. Deliver working personal/tenant horse/location/association/shared-loan/residency/package/admission/departure journeys; resolve genuinely open policy as one concise request while progressing independent approved scope. No M3 main merge, M4, real data/live billing/mail/payment or hosting authorised. M0-B remains mandatory before deployment.

## Current M3 delivery — F51

The consolidated authority/capacity/package policy is owner-approved with amendments recorded in DECISIONS.md F51. M2 was accepted/merged and main CI passed before M3 began. Basic personal/tenant horse journeys, private locations, consented sharing/linking, canonical identity, one primary residency, zero-cost quota, versioned weekly/monthly package terms and admissions/departures/transfers are delivered locally on codex/m3-horses-livery for UAT. See M3_REVIEW.md for exact executed evidence and remaining verification. This does not authorise M3 main merge, M4, real data/billing/mail/payment or hosting; M0-B and carried privacy/accessibility/security gates persist.

## Fundamentals-first sequencing review — owner review before any subsequent milestone

The original sequence places identity/organisation setup in M2, horse/livery foundations in M3 and operational finance in M4, but it does not explicitly gate later complexity on usable core record management. Owner reports all ten functional M3 scenarios passed; formal M3 acceptance is still pending refinement. Current M3 adds stable/registered names and scoped search, detail-first routine actions, contextual secondary relationships and shared presentation/form fixes. No subsequent milestone is started.

Recommended sequence before finance/advanced operations:

1. Finish/review the present M3 refinements, preserve functional/security/capacity/history tests and complete the targeted owner usability check.
2. Authorise a bounded **core-record management pass** before M4: personal locations currently have create/list/placement but lack dedicated detail/edit; organisation location/facility changes remain concentrated in setup rather than complete list/detail/edit flows; customer/person search and consistent contact management need review. Organisation horse details currently have less basic profile coverage than personal horses. Define required fields and authorised archive/deactivation behaviour before adding it; do not infer deletion/ownership-transfer authority.
3. Resolve the existing horse-photography delivery/security decision and implement approved basic photography when authorised; cards remain placeholders meanwhile. Do not postpone this foundational visual identification requirement to an unrelated advanced module.
4. Establish these routine workflows and usability acceptance before layering finance, booking, richer relationship/delegation or care automation onto them. Retain implemented sharing/loans/connections as secondary record actions, not replacement navigation for core management.
5. Schedule a concise care/health specification discussion (farrier, dental, veterinary, vaccination, worming and other care records, facts/providers/dates/visibility/history/reminders). This does not move care implementation into M3 or authorise M8 early.

These are reported gaps and sequencing recommendations for owner review, **not approval to expand M3 further, start M4 or rename/reorder existing milestone identifiers silently**. M0-B, privacy, security, accessibility and deployment gates remain mandatory. Sticky-footer work is recorded in UI_Design.md's backlog rather than silently added to this scope.

## M3 acceptance and proposed next milestone — owner review, 17 December 2026

**Confirmed:** the owner reports focused follow-up UAT passed and formally accepts M3 for local development. M3_REVIEW.md records acceptance and merge/CI evidence. The owner authorised this M3 merge only; it does not authorise the next milestone, deployment or real data/mail/payments. Carried browser/accessibility/security/privacy checks and M0-B remain open where not executed. Earlier M3 acceptance holds above are historical and superseded by this disposition.

### Proposed identifier and priority

Recommend **M3-C — Comprehensive core record management**, inserted before the existing **M4 Operational finance**. This working identifier/order is proposed for owner approval; existing M0–M9 identities and historical records are preserved. No implementation begins from this proposal. Core creation, viewing, finding, editing and safe ongoing management must be usable before finance or further advanced relationships.

### Confirmed owner objectives and feedback

- Comprehensive horse profiles/photographs, people, multiple contact methods, emergency contacts, next of kin, customers, organisations, locations and service providers.
- Responsive maximum widths for sign-in and other short forms on large screens; preserve useful full-width collections/operational tables.
- Clearing a search field restores results; conditional new-customer fields appear only when creating a customer.
- Both owner-initiated and yard-initiated admission of existing HorseLane horses, reusing existing horse identity/records with appropriate consent rather than requiring duplicate horse creation.
- Retain the sticky-footer improvement. Shared UK formatting, photograph-led cards, detail-first workflows, progressive disclosure and contextual secondary sharing/loans/connections remain binding.

### Proposed bounded deliverables

| Area | Proposed core scope |
|---|---|
| Horse profiles | Consistent personal/organisation create/list/detail/edit; stable/registered names, existing approved basic fields and reviewed optional identification fields; authorised owners/keepers/location/history; search and shared photo-led cards. No name-based matching or legal ownership verification. |
| Horse photographs | Primary photograph, replacement/removal and derived card/detail images through existing private storage and authorised delivery. Define format/size/pixel limits first; validate actual content, safely decode/re-encode, remove unnecessary metadata and use non-executable random storage names. Keep placeholders. No CDN, cloud account or new mandatory service assumed. |
| People/contact methods | Complete scoped contact management without requiring a login; multiple labelled email/telephone/address methods and explicit preferred/primary choices. One immutable account per person; verified login email remains distinct/unique, while contact emails may be shared and unverified. Explicit linking, no global directory or automatic cross-tenant synchronisation. |
| Emergency contacts / next of kin | Explicit scoped relationships to contact records, with useful contact details, correction/history and restricted visibility. Neither role automatically grants account access, guardianship, legal authority or horse control. |
| Customers | Consistent detail/edit/search/contact methods and horses from the customer record, including accountless customers; existing-customer selection hides/ignores creation-only fields server-side. Optional account connection remains separate from staff authority. |
| Organisations / locations | Complete ordinary profile and location management, including personal/independent locations and registered organisation sites. Keep activities, sites, facilities and subscriptions distinct. Complete basic location-owned facility record views where needed, without booking calendars or advanced physical-capacity enforcement. |
| Service providers | Private/tenant-local people or external business references with service categories and multiple contact methods. Farriers, dentists, vets and other providers need no HorseLane account, tenant subscription or public listing. No automatic appointments, clinical records or financial workflows. |
| Lifecycle / UX | Reviewed non-destructive archive/deactivation behaviour with dependency warnings and retained authorised history; no implied deletion authority. Shared short-form widths, reliable clear-search behaviour, contextual actions, conditional fields and footer in normal document flow without overlays. |

### Existing-horse admission proposal

**Owner initiated:** from the personal horse, choose an eligible/known yard or respond to its invitation; explicitly request the location/livery arrangement and consent to the scoped connection. Yard staff review/confirm the horse/customer and record arrival with the permitted package/capacity checks.

**Yard initiated:** from a registered customer/horse record, request access to the owner's existing horse or issue an addressed invitation. The owner selects/consents to the existing horse; the yard confirms/records arrival. Do not create a temporary independent horse merely to start this process, and do not expose all of a customer's private horses without authority.

Reuse the immutable physical-horse identity and existing authorised records. Any required yard-local operational view is a scoped association/projection, not another independent horse identity or a silent private-data copy. Preserve existing IDs/history, one confirmed current primary home, separate private/tenant data, explicit two-party authority, agreed package versions, quota locking and idempotency. An old yard/owner must explicitly end an incompatible current stay; the new flow cannot terminate another organisation's obligations. Combine only genuinely redundant UI steps; never replace consent with email/name similarity. No reservation/charge/contract settlement is implied.

### Proposed implementation sequence and acceptance

1. Review exact profile/contact fields, visibility, lifecycle rules and photo capability/limits; then review additive schema/migration/recovery changes before execution. No schema is approved or applied by this document.
2. Update shared components/reference for the four UX feedback items and footer; retain keyboard, native zoom and mobile review throughout.
3. Deliver people/contact methods, emergency/kin relationships and provider records; then organisation/location/customer record completion, reusing existing permissions and optional account links.
4. Complete horse-profile parity and the approved photograph pipeline; preserve synthetic/manual records and existing horse histories.
5. Deliver both existing-horse admission entry paths using those fundamentals, consent and server-authorised record reuse.
6. Run targeted checks during development, then the applicable complete regression/real MariaDB/CI checks and practical owner UAT with independent realistic scenarios.

Acceptance should demonstrate: usable create/view/edit/find flows for every included record; meaningful relationships/empty/error states; no duplicate account or physical horse on either admission path; denial of unauthorised person/horse/contact/photo access; contact-only relationships grant no staff/guardian powers; safe photograph content/size/private delivery; preserved histories/terms/capacity under repeats/concurrency; working search clearing/conditional fields/short-form widths/footer at narrow widths and native 200% zoom; reviewed migrations/recovery and clean test isolation. Never mark unexecuted manual checks passed.

### Decisions still required before implementation

Approve the proposed scope/working identifier; confirm exact optional profile/contact fields and sensitive emergency/kin visibility (including representation of minors); approve photograph formats/limits/retention and verify local/hosting image-processing capabilities before choosing a processor; agree archive/deactivation and provider-record sharing rules. Proposed UX default: clearing a keyword removes that keyword filter while preserving separately visible location/package filters; an explicit Clear all restores the full permitted collection. These details are proposals, not silently confirmed policy.

General care/health remains a separate upcoming specification discussion (farrier, dental, veterinary, vaccination, worming and other care). Provider contact records do not implement care history/reminders. Finance, payments, booking/events, legal ownership transfers/disputes, broad delegation, real email/customer data and hosting are excluded. M0-B stays mandatory before hosted deployment. **Planning only: await explicit owner implementation authorisation.**
## Current M4 implementation authority — F54, 17 December 2026

The owner approves M4_CORE_RECORDS.md for complete local implementation on codex/m4-core-records from accepted main ecdb08b (CI 50003711219 passed). This supersedes the historical M3-C proposal and all planning-only holds above. Current sequence is M4 Core Record Management → M5 Operational finance → M6 Facilities/public hire → M7 Club/events → M8 Payments/subscriptions → M9 Extended operations → M10 Operational launch. Deliverables and decision gates are retained; old milestone references in historical reports describe their original context. M4 ends with branch publication, passing CI and one private practical UAT desk. No M4 main merge, deployment or subsequent implementation is authorised before acceptance. Carried browser/accessibility/security/privacy and M0-B requirements remain mandatory.
## F55 future milestone clarification

The owner now identifies M5 as Horse Care and Extended Operations, including a reusable month, week and upcoming-event agenda calendar. This supersedes the prior current M5 finance identifier, not historical reports. Record the requirement only; no calendar/care implementation starts in M4. Preserve all finance and later operational requirements (including the earlier extended-operations inventory); their subsequent numbering/order must be reviewed before the next milestone is authorised rather than silently discarded or implemented now.
## Current sequence and local M5 authority — F57

The owner accepted M4, authorised its merge and approved M5_HORSE_CARE.md completely. Main 4a2549db0a750d91dbc299c69be3c805432dabad passed both MariaDB jobs in CI 50078514243 before M5 began. Current sequence is M5 horse care/calendar/extended operations → M6 facilities/public hire → M7 riding clubs/competitions → M8 finance/payments/subscriptions → M9 operational launch. This supersedes earlier forward numbering, not historical reports or retained requirements. Keep extended My Horse/personal reporting, deferred physical resources and other explicitly deferred module requirements in their relevant later scope; granular yard duties are not a version-1 requirement. M5 costs create no financial posting.

Implement one package on codex/m5-horse-care under F48; review additive migrations, preserve manual records, provide practical private UAT and M5_REVIEW.md, and stop before merge/M6. Carry centred approximately 1440px workspace content (wider calendars/tables allowed) and better personal-location summaries into M5. All security/privacy/accessibility/browser and M0-B launch gates remain; no live mail/data/payments/deployment or restricted system changes.

M5 implementation checkpoint: complete local package on codex/m5-horse-care, both MariaDB CI jobs passed (50098619399; 136 tests/973 assertions each), private six-scenario UAT and M5_REVIEW.md ready. Stop for owner acceptance before M5 merge/M6; unexecuted manual/launch requirements remain open.

## Current acceptance checkpoint — F59

M5 is owner-accepted for local development; its merge to main and CI verification are specifically authorised. Historical M5 UAT holds above are superseded only for this acceptance/publication. M6 implementation must not begin until its specification is approved. Preserve every outstanding launch requirement and deferred/future backlog item; acceptance does not waive M0-B, privacy/logging, browser/accessibility/security or production operational gates. No deployment is authorised.

## Current M6 checkpoint — F60

M6 facilities/public hire is approved as one complete local package on codex/m6-facilities-public-hire, from accepted/passing M5 main ff8f8f4. Follow M6_FACILITIES_AND_PUBLIC_HIRE.md and M6_REVIEW.md for delivered scope/evidence. This supersedes the prior M6 planning hold, not outstanding launch/backlog requirements. No M6 merge, deployment or M7 implementation before explicit owner acceptance/authority.

## M6.5 owner override — F62

Insert M6.5 Personal Horse Diary between M6 and M7. Complete M6.5_HORSE_DIARY.md locally on codex/m6-facilities-public-hire without waiting for M6 acceptance/merge. Preserve completed M6 and its evidence. Both milestones remain pending acceptance; do not merge, deploy or start M7. Marketing is independently maintained and excluded from application publishing/synchronisation.

## Accepted M6 / M6.5 and next gate — F67 (20 December 2026)

Owner reports successful UAT and accepts both milestones subject to the already implemented corrections. Complete normal regression and branch CI, publish the reviewed combined branch, merge to main and verify main CI. This supersedes their prior acceptance/publication/merge holds only. Do not deploy or begin M7 implementation until its specification is agreed and implementation is authorised. M0-B remains mandatory before hosting.

Defer minor usability/cosmetic polish to a comprehensive end-to-end review once HorseLane is feature complete; preserve that review/backlog before operational launch rather than expanding the current milestone. All required security, accessibility, browser, logging privacy and launch work remains applicable. Unexecuted checks remain outstanding, not passed. Earlier milestone checkpoints retain their historical context.

Publication completed: accepted M6/M6.5 merged to main as bed97e532dd504fda3f9238d0cf4b72d2e69103a; main CI 50665187600 passed both MariaDB versions (174 tests / 1,297 assertions each). A pre-test registry rate-limit failure cleared on the failed-job retry; see milestone reviews. No deployment or M7 implementation; outstanding launch/testing/privacy requirements and feature-complete review backlog remain.

## Current M7 implementation checkpoint — F68

The owner has approved M7_CLUBS_COMPETITIONS_AND_TUITION.md, including the instructor activity, clubs, competitions, private lessons and clinics. Earlier M7 specification holds are superseded for this local package. Implementation/evidence and the private grouped UAT reference are in M7_REVIEW.md. M7 still requires owner UAT acceptance before main merge; no deployment or M8 authority. Preserve the feature-complete end-to-end cosmetic/usability review and all launch/privacy/security/accessibility/browser/M0-B requirements.

M7 local delivery is ready for owner UAT: implementation ebdd94c passed branch CI 50677838654 on both MariaDB versions (192 tests / 1,475 assertions each). See M7_REVIEW.md for the private grouped walkthrough and actual verification. M7 remains unaccepted and unmerged; M8 and deployment remain gated.

M7 owner refinement F69 requires the permanent shared organisation dashboard/context/navigation and development account creation allowance before acceptance. This is part of the current M7 branch, not M8. See M7_REVIEW.md §7 and the focused opening section of the private grouped UAT guide. No acceptance/merge/deployment authority is inferred.

M7 owner UAT corrections F70 are part of the same unmerged branch; see M7_REVIEW.md §8. Privileged lookup administration remains explicitly pending owner approval of its MFA/provisioning prerequisites. No M7 acceptance or M8 authority is inferred.

## Current sequence and acceptance — F73 (21 December 2026)

M7 Clubs, competitions and tuition is owner-accepted after focused UAT, with minor usability/cosmetic work carried into UX/end-to-end review/beta. Acceptance does not close unexecuted accessibility, browser, security, logging privacy, admin activation or launch/M0-B gates. Final regression/CI, M7 main integration and main CI are authorised; see M7_REVIEW.md for evidence.

Insert **M7.5 UX redesign** before M8. Following successful M7 main CI, implement one coordinated package on `codex/m7-5-ux-redesign`: shared design/shell → application-wide terminology → personal portal → livery yard → clubs/shows/instructors → public booking/events → integrated responsive/accessibility/regression verification. `UX_Design.md`, `Terminology.md` and the supplied visual handover define the visual scope; functional specifications and accepted M7 decisions retain behavioural authority. Deliver real portal changes, a grouped private visual UAT and M7_5_REVIEW.md. No M7.5 main merge, LAN/hosted deployment or M8 authority.

Retain M8 finance/payments/subscriptions and M9 operational launch, all deferred module requirements, comprehensive end-to-end review and beta testing. Current M7.5 authority supersedes earlier next-milestone holds for this scope only.

M7 main integration completed as e101f05554b5ef9c156273d4403a70aadf299f3d; main CI 50917229256 passed both MariaDB versions before the M7.5 branch was created. M7.5 implementation is on codex/m7-5-ux-redesign and remains pending grouped visual UAT/owner acceptance. See M7_5_REVIEW.md for actual checks and the private guide. M8, privileged admin activation, launch/M0-B and all unexecuted manual/security/privacy checks remain gated; do not merge or deploy M7.5 without separate authority.

Owner-approved second UX pass stays within M7.5 on the same branch: five persistent account themes (Oak & Gold default), diary and comprehensive horse editors, and focused Home/profile navigation corrections. Preserve first-pass banner/sidebar improvements and accepted functional rules. See UX_Design.md and M7_5_REVIEW.md; no subsequent milestone or deployment is authorised.

## F76 — current M7.5C shared UX delivery

The approved immediate package is M7.5C Shared filters, mobile records and terminology, following the current M7.5B application work on a dedicated codex/m7-5c-shared-ux branch. Implement the three reference collections and directly shared variants, verify existing functionality/security and produce a fresh candidate audit compared with B. Preserve unrelated local diary/relocation work and previous audit packages. See M7_5C_REVIEW.md for delivery evidence. Stop before M7.5D dashboards/navigation; E editors, F public journeys, G onboarding and H final accessibility/regression remain separately gated. Infrastructure/hosting/relocation work is parked; no merge, deployment or baseline promotion follows from this authorisation.


## F77 — current UX sequence (24 December 2026)

M7.5C is accepted as a basis for continued UX development; remaining minor/manual checks carry forward, without baseline promotion. M7.5D dashboards/navigation, show-organiser workspace, venue day planner and named C refinements are now authorised on codex/m7-5d-dashboards-navigation. Deliver the package, regression/CI evidence and a new candidate audit compared with C. Stop before E. E editors, F public journeys, G comprehensive onboarding and H integrated/native/accessibility verification retain their requirements. Yard Jobs/Handover belong to M9 as independently optional, initially disabled features; do not implement their panels/settings/data in D. M8 finance/subscriptions and later launch requirements remain preserved. Infrastructure/deployment are paused. No main merge, promotion or subsequent milestone follows automatically.


## Active coordinated UX delivery — F78 (25 December 2026)

D is accepted as a continuing basis; its five P3 findings/manual gaps carry forward without baseline promotion. E Business data entry, F Public bookings/events and G New-account/organisation onboarding are authorised together on codex/m7-5e-g-editors-public-onboarding, with internal checkpoints and one final verification/catalogue/grouped UAT/report. Earlier separate E/F/G holds are superseded for this package. See M7_5_EFG_REVIEW.md.

Keep the accepted M7/M7.5A–D behaviour and all subsequent requirements. Jobs/Handover remain M9; no Avondale replacement. Consolidated UX/manual/accessibility/end-to-end/beta/launch requirements remain outstanding where unexecuted. Stop after G: no main merge, baseline promotion, infrastructure, LAN/hosted deployment, M8 or next milestone without owner acceptance.
