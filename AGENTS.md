# HorseLane — repository instructions for Codex

## Read before working

- Product authority: `docs/HORSELANE_SPEC.md` (the current PHP/MariaDB baseline; retain this fixed filename).
- Visual authority: `docs/UI_Design.md`.
- Foundation design: `docs/ARCHITECTURE.md`, `docs/IDENTITY_AND_PERMISSIONS.md`, `docs/DATA_MODEL.md`.
- Read the relevant module specification and `docs/DECISIONS.md` when present. Do not assume an absent document has been approved.
- Confirmed product decisions are binding. Proposed engineering defaults are candidates, not silently approved requirements. A later explicit owner decision supersedes an earlier one; update the affected documents and record why. Flag contradictions or missing decisions before implementing affected behaviour.

## Delivery and repository discipline

- PHP, MariaDB, Bootstrap, GitHub and initial shared hosting are fixed. Preserve migration to AWS/RDS for MariaDB without rewriting business logic. Do not introduce a new framework, mandatory service, production build tool or paid dependency without approval.
- Work on the requested milestone only. For substantial work, state scope, dependencies, migration impact, security risks, acceptance tests and proposed assumptions first. Do not start the entire product at once.
- Inspect repository status and only the code/schema relevant to the task before editing; preserve unrelated changes. Keep stable filenames; Git is the revision history. Do not create numbered copies of specifications or commit secrets, customer data, dumps or uploaded files.
- Prefer small, coherent changes; reuse shared domain services and UI components. Follow existing conventions, or the approved architecture for new code. Document new configuration/dependencies. Use the standing authorisation below for routine milestone work; preserve unrelated owner changes and never expose secrets.
- Add versioned migrations and appropriate tests for changed behaviour. Use real MariaDB for database integration and concurrency tests, not SQLite as a substitute. Every HorseLane table migration, including infrastructure tables, must explicitly specify ENGINE=InnoDB regardless of server defaults. Run the relevant checks and report exact commands, results and anything not run. Do not claim passing tests without execution.

## Public marketing website — independently maintained

- Cease development of the public marketing website. The owner maintains it independently and deploys it manually to Plesk.
- Do not modify, delete or replace any existing marketing website files, including published shared-asset copies within its directories. Shared asset publishing must respect this boundary.
- Exclude the marketing website from all future deployment packages, deployment scripts and synchronisation operations. Do not run existing operations that would write to its directories; scope application operations accordingly first.
- Continue the authorised HorseLane application milestone, including personal and organisation portals, administration, shared services and database functionality.
- Public-facing application functionality remains in scope, including facility bookings, event listings and competition entries. Public application routes are distinct from the independently maintained marketing website.
- Flag any future requirement for integration with the marketing website for owner discussion before implementation.
- These standing instructions supersede earlier marketing development or publishing instructions. They do not authorise deployment or alter existing milestone, security or approval gates.

## Standing development authorisation

Within an explicitly approved milestone, proceed autonomously without further owner confirmation for:

- Reading/modifying repository files; implementing approved functionality; routine engineering decisions; documentation/test updates; defect investigation and correction.
- Running PHP, Composer, Git and other established development tools; automated tests, browser checks, linters, dependency audits and regression suites.
- Creating and executing **reviewed** versioned migrations against designated local development/test databases with the appropriate scoped credentials. Create/modify/clean up synthetic fixtures only in their designated disposable environments. Preserve test isolation, migration review/recovery, explicit InnoDB and existing security boundaries; never use test credentials against dev/demo or genuine data.
- Creating milestone branches, making reviewed local commits, pushing those branches to the existing GitHub origin, and running/monitoring GitHub Actions and correcting failures. Verify intended files exclude secrets/private configuration/runtime artefacts before committing. This never authorises merging into or directly pushing main.

Explicit **human owner approval remains mandatory** for:

- Material changes to confirmed product requirements/architecture or starting any new milestone.
- Merging into main or pushing directly to main.
- Windows/WampServer/Apache/MariaDB service configuration, hosts files, certificates/trust, system permissions or database-account privilege changes.
- Destructive operations affecting non-disposable databases or genuine user data; access to/modification of unrelated projects.
- New paid services or substantial architectural dependencies; existing restrictions on unapproved frameworks/mandatory infrastructure remain.
- Hosted deployment, live customer data, real email delivery or actual financial transactions.

Automatic tool approval/sandbox escalation is **not owner approval** for a restricted action. Do not change Codex's own permission configuration. Consolidate related restricted changes into one concrete scoped proposal with impact, backup/recovery and verification, rather than ask for each command. Continue unaffected authorised work while approval is pending; no elapsed time or preselected answer counts as approval.

Report concise meaningful checkpoints or genuine blockers; keep detailed commands/results/failures/manual limitations in the relevant milestone review. Preserve historical reports/acceptance records. Standing authority supersedes older routine commit/push/migration-confirmation holds in active workflow documents; it does not waive product decisions, testing, application security, system-change gates or hosted readiness.

## Permanent working practices — efficient use of the usage allowance

These instructions supplement all existing project requirements. Conserve the limited ChatGPT Plus allowance through focused work, without compromising code quality, security, reliability or required verification. Routine browser-check authority above does not authorise desktop control.

### Computer use

- Do not take control of the owner's desktop, mouse or keyboard unless explicitly requested by the owner.
- Prefer command-line tools, scripts, HTTP requests and headless browser automation.
- When manual visual verification is necessary, provide concise instructions and let the owner perform it. Retain the distinction between owner-reported and independently executed checks.
- Do not repeatedly attempt unsuccessful browser automation; investigate a reasonable alternative or report the blocker.

### Focused development

- Work only on the current authorised milestone or task. Read only relevant documentation and source files; the authorities listed above identify applicable requirements, not a requirement to reread every specification for each small task.
- Reuse established project patterns and infrastructure. Avoid unrelated exploration/refactoring, speculative improvements and premature optimisation.
- Do not create additional work beyond the agreed specification without discussing it with the owner first. Routine engineering decisions within approved scope remain authorised.

### Testing and verification

- During development, run targeted tests appropriate to the changes. Avoid repeating the entire regression suite after individual minor changes.
- Run the complete applicable verification suite at milestone completion, or earlier when the changes warrant it.
- Do not repeat successful checks unless subsequent changes could invalidate their results. Do not reduce test coverage simply to conserve usage.
- Preserve all security, data-isolation, accessibility and acceptance requirements. Report actual results and unexecuted checks accurately.

### Documentation and session continuity

- Keep documentation accurate, concise and proportionate; consolidate updates where practical.
- Avoid repeatedly rewriting existing documentation or generating lengthy reports that duplicate recorded information. Preserve historical reports and acceptance records.
- Maintain enough current project state in the repository for a new Codex session to resume without extensive investigation: current branch/milestone, implemented scope, relevant evidence, outstanding issues and next authorised work.

### Handling problems

- If an approach repeatedly fails, stop retrying it and investigate a reasonable alternative.
- Avoid lengthy troubleshooting loops without meaningful progress. If still blocked, report the specific problem, recommended solution and any owner decision required.

### Communication

- Keep progress updates and completion summaries concise: changes, test results, outstanding issues and decisions required.
- Do not reproduce lengthy command output unless relevant to a failure or requested by the owner. Keep necessary detailed evidence in the appropriate repository record without duplicating it.

### Milestone management

- Architecture, requirements and milestone planning remain separate from implementation. Codex primarily implements, technically reviews and verifies work against the agreed requirements.
- Flag architectural concerns or specification inconsistencies before implementing affected functionality.
- Never automatically start the next milestone; explicit owner authorisation is required. Preserve every existing safety, security, deployment and project-specific restriction.

## Product invariants

- `my.` is the free personal portal plus optional full My Horse activation; `app.` is organisation management; `admin.` is internal HorseLane operations. Marketing is independently hosted. Public booking/entry must work for guests; `book.` is a proposed hostname.
- A person is not a login, a role or a subscription. One person has one immutable account identity using a unique verified email login; separate secure portal sessions never require duplicate accounts. Registration is available independently from age 16 without invitation or organisation. Organisation customer/staff/membership associations are optional. Tenant-local contacts can share email and exist without accounts; email/name similarity is not proof of identity or ownership.
- Standalone My Horse supports private and non-HorseLane locations without an organisation account/subscription; later authorised yard association preserves horse identity/history. Horse management remains a later milestone. M2 identity must not require a tenant, horse, location, membership or commercial entitlement.
- Organisation activities (livery, club, venue), locations, facilities, people and commercial entitlements are distinct. Multiple same-type activity instances are allowed. Adding a location creates no activity/subscription automatically. Clubs may have no location; facilities remain location-owned and reusable by activities. Horse residency is independent of billing. Preserve authorised historical relationships/data after departure.
- Visitor approval and bans are organisation-wide. Ban prevents new public bookings and entries throughout that organisation, not elsewhere. Internal-only facilities stay restricted. One responsible booker reserves a facility for a period; max riders is informational, not individual slot inventory. Events may reserve multiple facilities, with a single negotiated hire charge; entry fees go to the organiser.
- Livery packages, capacities, rates and supply policies are configurable. Weekly/monthly livery, annual/monthly club billing; retain historical prices. Cash and bank transfer are manual; online payments via external providers. Never collect card details. No full general ledger/accounting package.

## Security and implementation rules

- Deny by default. Enforce actor, tenant, resource, action and applicable entitlement on the server for every request, job, export and attachment. Never authorise by URL ID, UI visibility, role label or unverified tenant input alone. No global contact or horse search exposing private data.
- Use parameterised SQL, output escaping, server-side validation, CSRF protection, HTTPS, host-only secure session cookies, rate limits and scoped expiring tokens. Keep secrets and private attachments outside public roots. Use established authentication/cryptography APIs; no homemade encryption or token signing.
- Use transactions and consistent locking for capacity, booking, claims and settlement; prevent duplicate jobs, payments and invoice generation. Money uses exact arithmetic, not floats. No historical invoice repricing. Audit sensitive changes without logging passwords, tokens or unnecessary personal data.
- Protect admin with separate privileged sessions and MFA before production. Do not grant ordinary organisation admins platform-wide access. No unrestricted support impersonation.
- Preserve lawful history and provide Takeout without requiring My Horse. Do not treat account closure as deletion of organisation financial records or cancellation of real-world contracts. Do not build destructive retention automation until policy is approved.
- Build responsive Bootstrap screens from the Country Estate theme and shared component library; create the design-system reference page first. No unapproved frontend framework; accessible forms, keyboard support, readable contrast and mobile layouts.

## Definition of done

Acceptance criteria are met; tenant and permission boundary tests cover negative cases; migration and rollback/recovery implications are documented; relevant automated and manual checks are run or explicitly reported unavailable; UI states and errors are handled; docs and decision register reflect approved changes. Report blockers, assumptions and remaining work. If a material product or security decision is missing, implement only independent agreed work and surface the decision for review.

## Confirmed M0 decisions and current gate

- Read `docs/M0_RESPONSE.md` and `docs/DECISIONS.md` for confirmed owner decisions; preserve `docs/M0_REVIEW.md` unchanged as historical evidence.
- MariaDB 11.8 supersedes the original Oracle MySQL requirement; local 11.8.10 is verified and hosted 11.8.9 remains owner-reported. Use InnoDB and PDO `pdo_mysql`, with real MariaDB integration/concurrency tests across development, CI, staging and production. Oracle MySQL compatibility is not a release requirement. Future AWS migration targets RDS for MariaDB; verify availability at migration time.
- Confirmed foundation: modular monolith, Composer, PDO, server-rendered templates, vanilla JavaScript and Bootstrap 5.3; no mandatory full PHP framework initially. Shared-schema explicit tenancy and tenant-local canonical links are approved; detailed authority workflows remain gated.
- Host-only secure sessions, separate privileged admin context and production admin MFA are required. Initial reauthentication is accepted; seamless SSO is deferred. MFA mechanism, enrolment and recovery remain open.
- Private storage boundary, scheduled PHP CLI, versioned migrations, compatible PHPUnit, GitHub Actions CI, lint and dependency checks are approved. Add durable jobs/outbox only when workflows need them; do not promise exactly-once email delivery.
- M0-A and M1 are owner-accepted; accepted M1 includes local/test shell, design reference, migration infrastructure and isolated fixtures. See docs/M1_REVIEW.md for historical evidence/gaps. Local M2 was subsequently authorised (F47) and now uses standing routine authority (F48); no real customer data/mail/payment or hosting is authorised.
- PHP 8.5.13 is available on Freethought/Plesk according to the owner. The supplied PHP 8.3.37 export relates to another domain currently configured for that version; it does not establish HorseLane's selected web or CLI runtime. Verify each separately. Keep raw phpinfo evidence out of Git and public roots.
- WampServer and Composer are installed on physical Windows, not the VM. Codex verified PHP 8.5.13 CLI/web, Composer and MariaDB 11.8.10/PDO on 127.0.0.1:3307. Dedicated accounts/schema isolation/loopback roots/hosts/trusted HTTPS/session capability pass M0-A; see docs/M0_ENVIRONMENT.md §8. Reverify affected runtime capabilities when needed. M0-B remains open; local authority never authorises hosting.
- Multiple owners/loans and independent account age 16 are confirmed. Under-16 participants use parent/authorised-guardian representation; participation itself has no platform minimum age of 16. Private sharing, verification, transfers/disputes and transition policies remain gated.
- VAT support is confirmed; rounding is delegated with exact calculation examples still to be defined. Provider-controlled cancellation/refund policies include an editable 48/24-hour template; see finance/booking specs. Stripe is preferred; Connect/funds flow is unapproved. Subscriptions are required, pricing remains open; scoring is deferred.

## Local and hosted readiness gates

- M0-A is local readiness; M0-B is hosted readiness. M0-B is mandatory before any hosted deployment, including staging, but does not block local M1 after M0-A passes and M1 is explicitly authorised.
- See docs/M0_ENVIRONMENT.md for baseline and completed M0-A evidence; the coordinated local package was explicitly approved and applied. Obtain approval before database-account, global Apache, Windows hosts, certificate-trust, listener/service or other system-level changes. No approval is inferred from an unsubmitted option.
- Use isolated horselane_dev, horselane_test and horselane_demo schemas and dedicated credentials. Tests receive only a test-scoped account and cannot modify dev/demo through that account; never supply root/dev/demo secrets to automated tests.
- Local MariaDB 11.8.10 and hosted 11.8.9 remain within the approved 11.8 target; verify actual hosting compatibility in M0-B. Always select the verified local MariaDB port 3307 explicitly rather than the alternate service on 3306.
- M1/branding were formally accepted (F41) and merged to main after verified CI. That one-time main merge approval does not grant future main publication. Local M2 authority is F47/F48. Keep the five approved HTTPS access-log protections and strict Origin/CSRF/cookie/TLS controls; remaining logging privacy work precedes URL-secret workflows.
- Outstanding M1-AC-05 browser/accessibility requirements carry forward as tests, never invented passes. Continue assistive/browser verification against the canonical development-only design-system reference using permitted automation or concise owner-led manual checks; desktop control requires an explicit owner request. Original acceptance/checkpoint records remain in M1_REVIEW.md.
- Approved HorseLane marks remain unchanged in centrally published assets/branding; exclude original archive/unused design exports. UI_Design.md §15 governs variants and future limited organisation branding. No system configuration or hosting authority is inferred from branding approval.

## Current M2 authority — supersedes earlier M2 holds

- Owner approved docs/M2_DECISIONS.md as amended (DECISIONS.md F42–F47) and authorised **local M2 implementation**, subject to documented schema review/security prerequisites. Read its §10 disposition before original proposal wording. Unique verified email login replaces username; idle timeout 60 minutes, absolute 12 hours; remaining auth defaults/two-party claims/capabilities/synthetic entitlements and transport approved.
- Independent personal signup/use has no organisation prerequisite. Current M2 excludes horse functionality/schema, co-owner/ownership transfers, advanced delegation and privileged admin actions. Keep admin denied; future privileges attach to the same identity with separate sessions/MFA, never another account.
- Convenient email activation/recovery links remain future requirements; use synthetic fixed-page codes in M2. F49 approves only scoped HTTP/default logs, Apache-specific startup Xdebug off/removal of ineffective overrides, HorseLane startup-display off and the associated protected backup/restart/verification. Retain protected native PHP/Apache logs and useful %M diagnostics; no global/unrelated-site diagnostic suppression. Further system changes need separate approval. Structured error/audit logging and boundary tests are required; URL-secret and real-data privacy gates remain open.
- Current local M2 continues under the standing authorisation, including reviewed dev/test migrations, fixtures, branch commits/pushes and CI. No real customer data, live email/payment, hosting, direct main merge/push or later milestone is authorised. M0-B remains mandatory before any hosted deployment. Approval of the logical model/acceptance targets is not execution evidence or formal M2 acceptance.

## Current milestone — owner-accepted M2; authorised local M3

M2 is formally owner-accepted for local development (F50; M2_REVIEW.md §19). Synthetic email remains temporary and operational layouts will evolve. Its passing branch may be merged to main under the specific owner instruction; main CI must pass before M3 implementation. Thereafter local M3 is authorised under F48 for personal/tenant horses, independent locations, explicit associations, shared/loan arrangements, residency, packages/quotas and admissions/departures/history. Do not infer approval of unsettled authority or capacity policies: consolidate material decisions and continue independent work. M3 merge to main still requires approval. Retain all outstanding accessibility/browser/security/privacy checks, M0-B and no live billing/real data/mail/payment, desktop control, deployment or M4 restrictions.

## M3 approved local slice — F50/F51

M2 acceptance/main merge complete; main commit 4c52c28913f172b4ab6f615e8c9c0bedef160f69 passed both MariaDB CI jobs (run 49801930263). M3 branch codex/m3-horses-livery uses F48 after that pass. F51 resolves the consolidated M3 authority/capacity/version questions. Apply its amendments: links do not grant private/restricted access, one confirmed primary residency, zero-cost packages consume quota, and existing agreed versions remain fixed. Future physical constraints, transfers/disputes, commercial activation, uploads and real billing remain deferred. All prior security/accessibility/privacy/hosting restrictions persist; M3 main merge still requires approval.

## Current checkpoint — accepted M3; next milestone planning only (F53)

On 17 December 2026 the owner reported focused follow-up UAT passed, formally accepted M3 and explicitly authorised recording acceptance, merging the passing codex/m3-horses-livery branch into main and verifying main CI. This specific merge approval supersedes earlier M3 merge holds; it is not standing permission for future main publication. Preserve historical review/acceptance records and all unexecuted accessibility/browser/security/privacy requirements. See M3_REVIEW.md and DECISIONS.md F53 for evidence/disposition.

The earlier planning-only hold is superseded by the owner's explicit M4 authorisation below. M0-B remains mandatory before hosted deployment; no real customer data/mail/payments or physical Computer Use is authorised.

## Current checkpoint — authorised local M4 Core Record Management (F54)

The owner approves the entire docs/M4_CORE_RECORDS.md package on codex/m4-core-records, starting from accepted M3 main ecdb08b. M4 Core Record Management replaces the former M4 finance slot; retain subsequent deliverables and historical records. Under F48 implement reviewed additive migrations, scoped services, reusable UI, private media, synthetic fixtures and tests autonomously; commit/push the milestone branch and verify CI. Consolidate genuine material blockers; continue unaffected work. Do not merge M4, push main, deploy or begin the next milestone before separate owner acceptance/authority. No system configuration/account-privilege changes or physical desktop control. Retain carried security, accessibility, browser and logging privacy gates and accurate executed-test evidence.

## Current M4 owner UAT refinement authority — F55

M4 remains unaccepted on codex/m4-core-records. The owner authorises the consolidated refinements in M4_CORE_RECORDS.md §14 and UI_Design.md F55 under F48, including additive provider lookup migration, comprehensive forms/media and live field-limited current customer information. F55 supersedes F54 manual current-contact snapshots and wider photo controls; preserve existing uploads/history and all consent/tenant/site/security gates. M5 is now owner-identified Horse Care and Extended Operations with a month/week/upcoming agenda calendar requirement; record only, do not start it. Subsequent finance/roadmap sequencing remains for review. No main merge, deployment, real data/mail/payments, system changes or physical desktop control.

## Current authority — accepted M4; complete local M5 (F57)

The owner accepts final M4 UAT and specifically authorises merging the passing M4 branch into main, pushing and verifying main CI. After main passes, implement docs/M5_HORSE_CARE.md completely on codex/m5-horse-care under F48. Carry the centred approximately 1440px workspace and improved personal-location summary into M5. Preserve all data, privacy/consent/tenant/site/history boundaries and existing infrastructure; review additive InnoDB migrations before dev/test execution. Deliver a private practical UAT guide, docs/M5_REVIEW.md and passing branch CI. No M5 main merge, M6, deployment, live email/data/payment, physical desktop control or restricted system change. Earlier M4/M5 holds are superseded only by this explicit instruction; M0-B and unexecuted testing/logging gates remain.

## Current handover — M5 ready for owner UAT, not accepted

Accepted M4 main 4a2549db0a750d91dbc299c69be3c805432dabad passed CI 50078514243. Complete local M5 is on codex/m5-horse-care; final code 62d0e96 passed CI 50098619399 on MariaDB 11.8.9/11.8.10 (136 tests/973 assertions each). See docs/M5_REVIEW.md for actual evidence, additive migrations 0011/0012, preservation, 2 MiB/plain-PDF limits and remaining checks. Private practical UAT: C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m5-uat.html; regenerate via bin/prepare-m5-uat.php --desk without database changes. M5 is not owner-accepted: do not merge, push main, deploy or start M6 without explicit owner approval. Preserve private fixtures/media and unrelated Reference material; do not reset them. Carried accessibility/browser/security/logging privacy and M0-B gates remain open. No live email/data/payment, physical desktop control or restricted system changes.

## Current M5 UAT refinements — F58

Owner requests six usability refinements on the existing M5 branch, not acceptance/merge. See UI_Design.md F58, M5_HORSE_CARE.md and M5_REVIEW.md §7. Private changed-only guide: C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m5-follow-up.html; regenerate with bin/prepare-m5-uat.php --desk without resetting fixtures. Retain field-specific validation, explicit all-permitted collection defaults, staff site checks and single-organisation navigation. Historical counts above remain checkpoints; use §7 for current evidence. No M5 merge, main push, M6, hosting, live data/mail/payment, physical desktop control or system-change authority.

## Current authority — accepted M5; M6 specification gate (F59)

The owner formally accepts M5 for local development and specifically authorises recording acceptance, merging codex/m5-horse-care into main and verifying main CI. This supersedes earlier M5 acceptance/merge holds only. See M5_REVIEW.md §8, DECISIONS.md F59 and the roadmap. Preserve every outstanding launch requirement, unexecuted browser/accessibility/security/privacy check and future development backlog item; M0-B remains mandatory before hosting. Do not begin M6 implementation until its specification is approved. No deployment, live email/data/payments, physical desktop control or restricted system changes are authorised. Preserve untracked owner backlog/Reference material without staging or editing it.

## Current authority — complete local M6 (F60)

Owner approves the complete docs/M6_FACILITIES_AND_PUBLIC_HIRE.md for local implementation from accepted M5 main ff8f8f4 (CI 50139457040 passed), on codex/m6-facilities-public-hire under F48. Earlier M6 specification/implementation holds are superseded for this scope only. Prioritise straightforward booking and public availability, with first booking as the approval request. See M6_REVIEW.md for schema/preservation/evidence/current work. No M6 main merge or M7 before owner acceptance; no system changes, real data/mail/payment, hosting or physical desktop control. Preserve all outstanding launch/backlog material, including unrelated untracked owner files.

## M6 handover — local package ready for UAT

Local M6 is implemented on codex/m6-facilities-public-hire; see docs/M6_REVIEW.md for migration preservation, actual tests and CI. Private practical guide: C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m6-uat.html; regenerate with bin/prepare-m6-uat.php --desk without resetting records. Final local regression: 161 tests/1,186 assertions; 44 exact UAT-screen checks; remaining manual/launch gates stay open. M6 is not accepted: do not merge, deploy or begin M7. Preserve unrelated owner untracked files and all existing private synthetic fixtures.

M6 implementation 442e543 passed CI 50253056500 on both MariaDB 11.8.9/11.8.10 (161 tests/1,186 assertions each). Documentation-only evidence follows on the same branch. Owner UAT/acceptance remains pending; no main merge or M7 authority.

## Current authority — local M6.5 alongside pending M6 (F62)

Owner approves docs/M6_5_HORSE_DIARY.md on the existing codex/m6-facilities-public-hire branch, explicitly superseding its original M6 acceptance/main prerequisite and dedicated-branch suggestion. Preserve M6 functionality/evidence. Implement only personal author-private diary, subjective scores, graphs and direct PDF under F48. Owner separately approved dompdf/dompdf via Composer; no remote generation or system changes. Both M6 and M6.5 remain pending owner acceptance; no merge, deployment or M7. Use one private combined UAT guide; existing fixture/history must not be reset. See docs/M6_5_REVIEW.md for current evidence. Marketing-file protections above remain binding.

M6.5 handover: see docs/M6_5_REVIEW.md. Combined private guide remains C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m6-uat.html; regenerate via bin/prepare-m6-5-uat.php --desk (or existing M6 --desk). Olivia Banks uses horses Willow 15 and Bramble 16. Migration 0016 was rehearsed and applied with protected backup/original-row preservation. Marketing publication is excluded in bin/publish-assets.php; never run an operation that writes its files. Both milestones are ready for owner UAT, not accepted/merged; retain all launch/privacy/browser/accessibility gates.

M6.5 implementation 896c052 passed GitHub Actions 50351437686 on both MariaDB 11.8.9/11.8.10: 167 tests/1,240 assertions each, lint/assets/Composer/audit passed. See M6_5_REVIEW.md for exact HTTPS/PDF/headless evidence and unexecuted manual gates. Evidence-only follow-up remains on the same M6 branch; both milestones await owner acceptance.

## Current owner UAT hold — F63

M6/M6.5 remain unconfirmed. Owner requests diary fixture/UI refinements recorded in M6_5_HORSE_DIARY.md and M6_5_REVIEW.md; keep both milestones’ UAT items unchanged. Do not push these local changes before further owner authority; this supersedes routine F48 push permission for the current work. No merge, deployment or M7. Private Olivia fixture cleanup is backed up and author-scoped; do not reset or recreate it.

## Permanent owner-UAT identities — F64

Use the private canonical registry C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/uat-profiles.private.json for every future milestone. Load bin/support/UatProfiles.php in local CLI fixture/guide preparation and reuse its account(role), rather than registering milestone-specific users. Primary roles: Alex Morton (organisation owner), Olivia Banks (personal owner/customer), Jamie Cole (location-scoped staff), Robin Hayes (reader), Sophie Bennett (borrower). Guests Maya Ellis/Nina Ward use verified guest codes, not accounts/passwords. Customer/personal and manager/staff are role aliases, not duplicate identities. Maintain distinct actors where consent/negative permission tests need them.

Owner explicitly authorises consolidating useful demonstration records and overwriting conflicting manual UAT edits within the designated dataset with fictional profile information. Twelve superseded demonstration logins are closed, not deleted; original business/horse IDs, history and existing scoped grants are retained. The separate non-demonstration account/records and isolated generated automated fixtures remain untouched. Never load this registry or its passwords into automated tests, source control, public pages or production. Do not reseed/reset it; future fixtures extend existing data.

Combined private guide: runtime/dev/m6-uat.html under that AppData root; regenerate via php bin/prepare-m6-5-uat.php --desk. All primary profiles/passwords belong at its top. This owner request supersedes F63’s unchanged-UAT-items hold for regeneration only; the no-push, no-merge/deployment/M7 hold remains. See M6_5_REVIEW.md for consolidation/backup/verification evidence.

Current M6 owner-UAT refinement (F65): rules now show effective dates/weekdays and readable preview/conflict tables with explicit Preview → Save readiness. Saved Indoor School rule 10 was verified unchanged; its public 17:00–21:00 slots apply Monday–Thursday, not the Saturday guide date. See M6_REVIEW.md §8 and regenerated private guide for exact tests/links. Keep all current work local: no commit/push, acceptance, merge, deployment or M7 authority is inferred.

Current M6 guest UAT refinement (F66): new booking policies default to None; preserve existing deliberate choices. Primary demo organisation 8 explicitly uses None. Guest verification remains required; preference saves return to its calendar with guest identity/session retained and do not cancel bookings. See M6_REVIEW.md §9 for default-only migration 0017, preservation and targeted evidence. Keep the existing publication hold and pending acceptance of both milestones.

## Current authority — M6 / M6.5 accepted; publication and main merge (F67)

Owner reports successful UAT on 20 December 2026 and accepts M6/M6.5 including implemented corrections. Run final applicable regression and CI; commit/push the reviewed outstanding combined-branch work; merge into main only after passing checks and verify main CI. This specific instruction supersedes the earlier no-push/merge/acceptance holds for this package, not future milestones. Keep minor usability/cosmetic work in the feature-complete end-to-end review backlog; do not expand current scope. Do not deploy or begin M7 implementation until its specification is agreed and implementation authorised. Preserve M0-B and all outstanding security/privacy/browser/accessibility/launch requirements without inventing passes.

Accepted M6/M6.5 branch f1cfd92 passed CI 50664863968 on both MariaDB versions (174 tests/1,297 assertions each). Main integration is authorised by F67; see both milestone reviews for actual subsequent main CI. Do not deploy or start M7 without an agreed specification and owner implementation authority.

Publication completed: accepted M6/M6.5 merged to main as bed97e532dd504fda3f9238d0cf4b72d2e69103a; main CI 50665187600 passed both MariaDB versions (174 tests / 1,297 assertions each). A pre-test registry rate-limit failure cleared on the failed-job retry; see milestone reviews. No deployment or M7 implementation; outstanding launch/testing/privacy requirements and feature-complete review backlog remain.

## Current authority — complete local M7 (F68)

Owner approves docs/M7_CLUBS_COMPETITIONS_AND_TUITION.md as one complete local milestone, including instructor activities, clubs, competitions, private lessons and clinics. Implement on codex/m7-clubs-competitions-tuition from accepted main c59cdb9 (final CI 50665759303 passed both MariaDB versions). Use F48 routine migration/commit/push/CI authority and existing canonical demonstration profiles/data. Deliver one grouped private UAT walkthrough and docs/M7_REVIEW.md. No merge, deployment, M8, system changes, live mail/payment/data or physical desktop control. Earlier M7 specification holds are superseded for this approved scope only.

M7 implementation handover: dedicated branch codex/m7-clubs-competitions-tuition; schema 0018–0022 rehearsed/applied with protected snapshots and original-row preservation. See docs/M7_REVIEW.md for current actual verification/publication status and limits. One private grouped UAT guide at C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m7-uat.html, regenerated with bin/prepare-m7-uat.php --desk without resetting data; credentials remain only in that private guide/registry. Canonical users are reused, including Jamie's limited instructor designation. M7 remains unaccepted/unmerged; no deployment or M8. Preserve all launch/privacy/browser/accessibility/M0-B requirements and owner untracked Ideas/Reference material.

M7 publication checkpoint: implementation ebdd94c passed branch CI 50677838654 on MariaDB 11.8.9/11.8.10 (192 tests / 1,475 assertions each). Ready for owner UAT; see M7_REVIEW.md and the private grouped guide above. No M7 acceptance, merge, deployment or M8 authority is implied. Evidence-only follow-up stays on this branch.

## Current M7 owner refinement — F69

Before acceptance, deliver the shared named organisation dashboard, persistent/revalidated last organisation, account-level development creation allowance and activity/capability-aware combined navigation. See M7_REVIEW.md §7, UI_Design.md and ARCHITECTURE.md. Migration 0023 is additive account metadata; preserve all existing data and scoped security. The private M7 guide now starts with a focused shared-shell walkthrough using the permanent profiles. Work remains on codex/m7-clubs-competitions-tuition; no merge, deployment or M8 authority.

## Current M7 owner corrections — F70

Complete the member contacts, Shows → Classes → Entries, independent publication/status/eligibility, automatic competition confirmation, inline organiser participant entry, public-calendar links and shared sidebar coverage on the existing M7 branch. See M7_REVIEW.md §8 for evidence and the changed-only private m7-uat.html guide. Migrations 0024/0025 preserve original fields/history. Owner explicitly keeps privileged admin activation pending; do not add TOTP, grant Alex admin rights or bypass E07. Stable lookup data is not an activated admin maintenance UI; that requirement remains outstanding. No merge, deployment or M8 authority.

## Current focused M7 editor correction — F71

Correct populated event/show dates with existing entries; preserve exact timestamps on unrelated saves. Replace the event editor's Business Activity and scattered venue controls with inferred internal activity and one own/existing-external/new Venue section, including atomic inline external venue creation. Use everyday equestrian/business labels; see UI_Design.md and M7_REVIEW.md §9. No schema/system changes or wider redesign. Existing M7 branch, acceptance/admin holds and no merge/deployment/M8 restrictions remain.

## Current focused M7 class correction — F72

Apply plain English to every new/modified screen; comprehensive wording/design review remains future work. Class means show competition; session means facility hire or tuition. Use Organisation → Shows → Show → Edit Class breadcrumbs. Keep saved class times/exact unchanged instants, permit descriptive edits and confirmed/conflict-checked timetable amendments with existing entries retained and synthetic participant updates. Preserve capacities, resources, eligibility and historical fee snapshots. Shared feedback deduplicates problems and never assigns general conflicts to unrelated fields. See M7_REVIEW.md §10 and the same private changed-only UAT guide. Owner-supplied UX_Design.md has a narrowly appended F72 rule; its other proposals and unrelated untracked UX assets are not automatically approved. Existing M7 branch/admin/acceptance holds remain; no merge, deployment or new milestone.

## Current authority — F73: M7 acceptance and M7.5 UX redesign

Owner accepts M7 following focused UAT, authorises final regression/CI and its main merge, and requires passing main CI before starting M7.5. Preserve unexecuted manual accessibility/security/browser/launch requirements and the deferred privileged-admin activation. Then implement all seven UX_Design.md workstreams on a dedicated `codex/m7-5-ux-redesign` branch, using the supplied ZIP README/specification/Terminology/mock-ups/screens/assets. Visual authority is the handover; accepted functionality/security/data authority is unchanged. Reasonable visual/implementation choices are delegated, material choices recorded. Preserve all accounts/data/photos/history and existing shared services. Marketing remains excluded. No physical desktop control, restricted system changes, LAN/hosted deployment, M7.5 main merge or later milestone without separate authority.

## M7.5 handover — F73

M7 is accepted and integrated as main e101f05554b5ef9c156273d4403a70aadf299f3d (CI 50917229256 passed) before codex/m7-5-ux-redesign began. The coordinated UX package uses active UX_Design.md / Terminology.md and actual shared application services; see M7_5_REVIEW.md for decisions, coverage and exact verification. Local consolidated regression: 244 PHP files, 221 tests / 1,757 assertions; guarded HTTPS: 8 journeys / 488 assertions; all-milestone headless: 4,779 checks, with expanded eight-width UX verification. No new schema/dependency/system configuration or demo-data reset. Private grouped guide: C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m7-5-uat.html; regenerate via bin/prepare-m7-5-uat.php --desk. Same canonical profiles/passwords only in the private guide. Source ZIP/offline references and unrelated owner documents stay out of Git; marketing stays untouched. M7.5 awaits owner visual UAT; no merge, LAN/hosted deployment or M8. Preserve unexecuted manual/device/accessibility/security/privacy/M0-B and privileged-admin gates. Publication evidence belongs in M7_5_REVIEW.md.

## M7.5 second-pass handover — 22 December 2026

Owner approves the separate HorseLane-UX-Pass-2 handover, extracted/inspected outside the repository, on the same UX branch under F48. Implemented five account-persisted themes (Oak & Gold default), shared diary and comprehensive horse editors, and focused Home/profile chooser corrections. Preserve all first-pass banner/sidebar changes, full fields, Unknown sex/date precision, staged private photos and existing permissions. Migration 0026 is additive workspace preference metadata, applied with protected snapshot and original-row preservation; retain its column on code reversion. No dependency, system configuration, marketing or demo-data change. See M7_5_REVIEW.md for final actual checks, corrections and CI, rather than the older checkpoint counts above. The same private guide now has four changed-only groups. M7.5 still needs owner visual acceptance; no main merge, LAN/hosted deployment or next milestone. All outstanding human/device/accessibility/security/logging/admin/M0-B gates remain.

## Current authority — M7.5A visual audit, 22 December 2026

The owner pauses further UX redesign and explicitly authorises the development-only M7.5A inventory, real local HTTPS capture engine, isolated fictional fixtures, offline review catalogue, findings/onboarding reports, candidate baseline comparison and packaging. Work on `codex/m7-5a-ux-audit`; preserve the pre-existing uncommitted diary refinements and unrelated owner documents. Do not fix findings, alter production-facing behaviour, implement onboarding or start another milestone. No marketing, hosting, LAN/system change or deployment. See `docs/UX_Audit.md` for reruns/recovery and `docs/M7_5A_REVIEW.md` for actual evidence and limitations. Generated output is ignored under `UX-Reviews/`; private fixture/cache/authentication material stays outside the checkout. Manual visual acceptance remains the owner's decision.

## Current authority — M7.5B functional corrections, 22 December 2026

The owner explicitly authorises correcting UXA-GUEST-001, UXA-HTTP-001, UXA-FUNC-001, blank maximum-rider summaries and business-dashboard overdue classification. Use `codex/m7-5b-functional-corrections`, preserve unrelated working changes/manual UAT and the original M7.5A catalogue/ZIP, add negative and populated regressions, exercise normal isolated browser journeys and produce a separate full audit/comparison package. Routine commits/branch publication are authorised; no main merge or automatic baseline acceptance. This supersedes M7.5A's no-fixes hold only for the listed functional scope. Wider redesign, filtering/tables/forms/terminology/theme/onboarding work, new functionality, M7.5C, marketing, hosting/LAN/system changes and deployment remain excluded. See `docs/M7_5B_REVIEW.md` and `docs/UX_Audit.md` for current evidence and reruns.


## Current authority — F77: C accepted as a basis; M7.5D authorised

On 24 December 2026 the owner accepts M7.5C as the basis for continuing UX development, carrying minor issues/manual checks forward without promoting its visual baseline. Implement HorseLane-M7.5D.zip's nine dashboard/show/planner reference states and directly shared variants on codex/m7-5d-dashboards-navigation under F48, including carried C labels/breadcrumbs/calendar spacing/sort sizing/customer cards. See M7_5D_REVIEW.md for current evidence. Preserve original assets, saved themes, functionality, existing authority and all canonical demonstration data. Show/planner views reuse existing protected operations; no new roles, schema or parallel reservation system. First-action links derive from existing records; comprehensive onboarding is M7.5G. Yard Jobs/Handover are M9, omitted entirely here. Preserve unrelated local edits and previous audits. Branch commits/publication/CI and a fresh D candidate catalogue/ZIP compared with C are authorised. Infrastructure/relocation/hosting/deployment remain parked; marketing is untouched. No main merge, baseline promotion or M7.5E without explicit authority. All outstanding security/privacy/native-device/accessibility/admin/M0-B gates remain.


## Current authority — F78: D accepted as a basis; coordinated M7.5E–G

The owner accepts M7.5D as the continuing UX basis, carrying five P3 findings and unexecuted manual requirements into the consolidated review without baseline promotion. Implement E business data entry, F public transactional journeys and G optional/resumable onboarding as one authorised package on codex/m7-5e-g-editors-public-onboarding, with internal commits and no routine stage approvals/UAT pauses. Use established visual references, themes, terminology and shared services. Prioritise practical functioning workflows, targeted checks during work and one final applicable regression/responsive review; do not regenerate unchanged audit material. See M7_5_EFG_REVIEW.md for actual evidence and the one grouped private guide. Preserve all canonical users/data/photos/history and unrelated working edits; no Avondale dataset replacement. No new authentication, payment/commercial enforcement, roles or mandatory infrastructure. Jobs/Handover remain M9. Infrastructure/relocation/deployment stay parked; marketing is untouched. Branch publication/CI are authorised, but no main merge, baseline promotion, LAN/hosted deployment, M8 or later stage without owner acceptance. Native-device/assistive/security/privacy/admin/M0-B/launch gates remain open where unexecuted. This supersedes E/F/G approval holds above only for this delivery.


## Permanent record-list convention — M7.5 owner refinement

- Tables and their mobile record cards use native links on meaningful identifying information. Remove columns/cards slots whose only purpose is View, Open, Details or Edit navigation. Prefer detail with an authorised Edit action there; use the editor directly when it is the existing primary destination. Preserve independent related-record links and valid filter/pagination/organisation context.
- Explicit operation controls (approval, rejection, cancellation, deletion where already supported) retain their permissions, CSRF, confirmation and business safeguards. Prefer record details where suitable; never add a delete capability for this convention.
- Use content-aware table widths: give identity/contact/description fields room and keep short status/numeric fields compact. Mobile cards use the same record/action source with readable long values. Shared tables never require or automatically add an Action column.
- Shared search controls should provide approximately 320–420px of input width on desktop where space permits, shrink to their container on smaller screens, and keep native GET/no-script, Enter, labels and visible keyboard focus. Fix shared causes rather than page-specific overrides.
- Never make a whole row/card clickable over independent links or controls. Preserve normal hyperlink behaviour, keyboard access and server-side scope. These rules supersede conflicting earlier mock-up examples; see docs/UI_Design.md and docs/UX_Design.md.


## Permanent sidebar navigation convention — M7.5 owner correction

Apply docs/SIDEBAR_NAVIGATION.md to every shared sidebar section and subsequent milestone; it supersedes conflicting old mock-ups. All permitted nonempty groups, including single-link/future sections, use independent accessible disclosures. Fresh business login opens only Overview and one permitted primary activity group. Scope remembered choices to the signed-in session and organisation/activity, reset on fresh login, reveal newly entered destinations and respect a subsequent deliberate collapse. Resolve current links by stable route identities: Horses includes horse records/details/editors; Dashboard is current only on Dashboard. Use non-directional leaf ornaments, natural desktop document flow and reachable mobile drawers without clipping. Preserve routes/permissions/personal destinations/themes/width and native no-script/keyboard/focus/forced-colour behaviour. Maintain SidebarNavigationTest, shared sidebar behavioural checks and the navigation audit scenarios; screenshots alone do not prove correctness.
