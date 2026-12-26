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

## Permanent scope and preservation governance

These rules apply to every milestone, fix, enhancement and refactor; preserve all other applicable instructions.

- Implement only the owner's requested outcome and technically necessary supporting changes. Do not independently redesign, simplify, reorganise, refactor, add/remove features, investigate infrastructure or change architecture/unrelated behaviour. Record unrelated opportunities as recommendations; await explicit authority to implement them. Editing part of a screen does not authorise redesigning it.
- Protect completed/approved work by default: functionality, components/positions/layouts, heroes/seasonal art, photos/placeholders, branding/typography/colours, themes/preferences, navigation/actions, forms/validation, collection search/filter/sort/pagination, responsive/accessibility behaviour, permissions/business rules, relationships/history and records. Absence from a later mock-up/specification/prompt is never permission to remove it. Earlier approvals stand until explicitly superseded; do not reopen completed milestones without instruction.
- Make the smallest coherent change satisfying the outcome. Reuse existing components/styles/templates/services/patterns; do not replace entire pages/controllers/stylesheets/shared components merely for convenience. Avoid unrelated formatting/churn. Review shared consumers and preserve their unrelated behaviour/appearance.
- Before editing, assess the requested outcome, affected components, necessary support, protected behaviour/design and cross-screen effects internally and proportionately. Proceed autonomously for routine decisions; no lengthy plans or routine approval requests. Preserve out-of-scope approved features when a genuine conflict arises, report it and continue independent authorised work.
- Use focused tests and existing regression/audit tools. Reserve full regression/application-wide visual audits for milestone boundaries or justified shared impact; do not repeat costly passing checks without a meaningful reason. Do not introduce parallel testing frameworks, unnecessary tools or documentation.
- Done means the outcome is implemented, applicable regressions pass, unrelated work and approved UX remain intact, unexpected changes are resolved and necessary docs are current. Report changes, verification, unavoidable supporting work, genuine issues and future recommendations concisely; no extensive routine reports.
- Apply docs/UX_Design.md permanent preservation requirements and tools/ux-audit/presentation-requirements.json. New screens inherit/declare relevant screen-family requirements and explicit exceptions. Missing mandatory components are regression failures even with successful HTTP/functional tests. Never weaken requirements or replace approved baselines to get a pass; record intentional owner-approved changes. See docs/UX_Audit.md for existing tooling.

## Current authority and historical checkpoints

- Accepted milestones, product decisions and unresolved gates remain binding: consult docs/DECISIONS.md, applicable module/review documents and docs/DEVELOPMENT_CHECKPOINTS.md (the preserved historical instruction text). Do not reopen completed milestones or begin another without explicit owner authority.
- Current authorised task: permanent development governance, UX preservation, Horse list/detail correction and reusable regression protection on the existing M7.5 sidebar branch. Commit/push only scoped changes; no main merge, deployment, baseline promotion, subsequent milestone, infrastructure/LAN/hosting work or desktop control. Earlier scope/publication holds are superseded only for this task.
- Preserve canonical UAT identities in the private registry and existing Avondale records/photos; never print credentials or reset/recreate fixtures. Use isolated test fixtures for writes. Preserve unrelated working changes and owner Reference/backlog material without staging or editing it.
- M0-B, manual native-device/assistive/browser checks, security/privacy/logging gates and privileged-admin activation remain open where unexecuted. Historical passing counts are not current verification.

## Permanent record-list convention — M7.5 owner refinement

- Tables and their mobile record cards use native links on meaningful identifying information. Remove columns/cards slots whose only purpose is View, Open, Details or Edit navigation. Prefer detail with an authorised Edit action there; use the editor directly when it is the existing primary destination. Preserve independent related-record links and valid filter/pagination/organisation context.
- Explicit operation controls (approval, rejection, cancellation, deletion where already supported) retain their permissions, CSRF, confirmation and business safeguards. Prefer record details where suitable; never add a delete capability for this convention.
- Use content-aware table widths: give identity/contact/description fields room and keep short status/numeric fields compact. Mobile cards use the same record/action source with readable long values. Shared tables never require or automatically add an Action column.
- Shared search controls should provide approximately 320–420px of input width on desktop where space permits, shrink to their container on smaller screens, and keep native GET/no-script, Enter, labels and visible keyboard focus. Fix shared causes rather than page-specific overrides.
- Never make a whole row/card clickable over independent links or controls. Preserve normal hyperlink behaviour, keyboard access and server-side scope. These rules supersede conflicting earlier mock-up examples; see docs/UI_Design.md and docs/UX_Design.md.


## Permanent sidebar navigation convention — M7.5 owner correction

Apply docs/SIDEBAR_NAVIGATION.md to every shared sidebar section and subsequent milestone; it supersedes conflicting old mock-ups. All permitted nonempty groups, including single-link/future sections, use independent accessible disclosures. Fresh business login opens only Overview and one permitted primary activity group. Scope remembered choices to the signed-in session and organisation/activity, reset on fresh login, reveal newly entered destinations and respect a subsequent deliberate collapse. Resolve current links by stable route identities: Horses includes horse records/details/editors; Dashboard is current only on Dashboard. Use non-directional leaf ornaments, natural desktop document flow and reachable mobile drawers without clipping. Preserve routes/permissions/personal destinations/themes/width and native no-script/keyboard/focus/forced-colour behaviour. Maintain SidebarNavigationTest, shared sidebar behavioural checks and the navigation audit scenarios; screenshots alone do not prove correctness.
