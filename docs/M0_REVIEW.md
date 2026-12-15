# HorseLane — M0 specification review

**Review date:** 15 December 2026  
**Status:** Review findings and implementation proposals; not approval to implement.  
**Scope:** M0 readiness review and proposed M1 application shell, as requested in `DEVELOPMENT_ROADMAP.md`.  
**Change boundary:** This report adds no application code and changes no existing specification filename or content.

## 1. Outcome, authority and evidence

**M0-001 — Overall outcome.** The specifications support a coherent foundation, but M0 cannot yet be signed off. Hosting capabilities, development runtimes and several foundation choices remain unverified or unapproved. The document review is complete; environmental readiness is not demonstrated. Reference: `DEVELOPMENT_ROADMAP.md` §§2, 4, 7; `ARCHITECTURE.md` §§10, 12.

**M0-002 — Documents reviewed.** The review covered root `AGENTS.md` and all 20 documents in `docs/`: `ARCHITECTURE.md`, `COMMUNICATIONS.md`, `DATA_MODEL.md`, `DECISIONS.md`, `DEVELOPMENT_ROADMAP.md`, `EVENTS_AND_COMPETITIONS.md`, `FACILITIES_AND_BOOKINGS.md`, `FINANCE_AND_BILLING.md`, `HORSELANE_SPEC.md`, `IDENTITY_AND_PERMISSIONS.md`, `LIVERY_MANAGEMENT.md`, `MY_HORSE.md`, `ORGANISATION_MANAGEMENT.md`, `PLATFORM_ADMINISTRATION.md`, `PUBLIC_WEBSITES.md`, `RIDING_CLUB_MANAGEMENT.md`, `SUBSCRIPTIONS.md`, `TASKS_AND_CALENDAR.md`, `TESTING.md` and `UI_Design.md`.

**M0-003 — Authority qualification.** `AGENTS.md` and companion specifications identify `HORSELANE_SPEC_v1.md` as the product authority. That file was absent; the existing PHP/MySQL baseline was `HORSELANE_SPEC.md`, headed version 1.1. It was read for this review without silently resolving the filename/authority mismatch. References below identify the file actually read. No filename has been changed.

**M0-004 — Repository evidence at the original review.** The repository contained specifications and instructions, with no application, schema, migrations or test harness. `git diff --stat` showed no tracked working-tree changes. The roadmap, testing document and 12 module drafts were untracked: all documents listed in M0-002 except the master, architecture, identity, data model, UI and decision register. They were available locally but were not then preserved in Git history. Latest commit observed during that review: `6410ee0`, message `- updated spec - new spec files - new agents.md file`. This is historical inspection evidence, not a claim that their Git status remains unchanged.

**M0-005 — Status when saving this report.** A fresh `git status --short` before creating this report returned no changes. The previously untracked status in M0-004 therefore describes the original review only. `docs/M0_REVIEW.md` did not exist before this task. Existing specifications were not edited to reconcile any findings.

**M0-006 — Verification limits.** Git and GitHub CLI were discoverable on `PATH`. PHP, Composer and the MySQL client were not discoverable on `PATH`; that does not establish that they are absent elsewhere. No database connection or hosting capability was verified. No application tests, database tests, hosting probes, restores or browser checks were run because implementation and the required verified environments did not yet exist. No test pass or production-readiness claim is made.

**M0-007 — Inspection commands.** Commands executed for the original review included `Get-Location`, `git status --short`, `git diff --stat`, `git ls-files`, `git log -1 --format='%h %s'`, `rg --files` with Markdown/instruction filters, targeted `rg -n` searches, `Get-ChildItem docs -File`, `Get-Content` with section ranges where needed, and `Get-Command php,composer,mysql,git,gh -ErrorAction SilentlyContinue`. They established document contents, repository state and tool discovery only. Exact runtime versions, support lifetimes and hosting products were not selected or independently researched.

## 2. Confirmed requirements

The following are requirements, not new engineering approvals.

**M0-008 — Fixed platform and portability.** PHP, MySQL, Bootstrap and GitHub are fixed; shared hosting is the initial target and AWS/RDS migration must remain viable. No new mandatory service, production build tool, framework or paid dependency is implicitly authorised. References: `AGENTS.md`, Delivery and repository discipline; `HORSELANE_SPEC.md` §16.0; `DECISIONS.md` F01.

**M0-009 — Application surfaces.** `my.` is the personal portal, `app.` is organisation management and `admin.` is privileged platform administration. Marketing must be independently isolated. Public transactional functionality is confirmed; `book.` is a proposed hostname. References: `HORSELANE_SPEC.md` §§2, 16.1; `ARCHITECTURE.md` §2; `DECISIONS.md` F02–F03.

**M0-010 — Personal access and guests.** Standard personal access is free; full My Horse is optional activation on the same account and portal. Public booking and entry support guests. Authorised historical access and Takeout must not require paid My Horse. References: `HORSELANE_SPEC.md` §§3, 6, 11, 13; `MY_HORSE.md` §§1–2, 6; `SUBSCRIPTIONS.md` §1.

**M0-011 — Distinct identity and authority concepts.** People, accounts, relationships, roles/permissions and subscriptions are distinct. Unregistered contacts are valid. Name/email similarity does not establish identity or ownership, and canonical links do not grant broad cross-tenant access. References: `HORSELANE_SPEC.md` §§3, 5; `IDENTITY_AND_PERMISSIONS.md` §§1–2, 4–5; `AGENTS.md`, Product invariants and Security rules.

**M0-012 — Organisation and horse model.** Activities, locations, facilities, horse residency and commercial agreements are distinct. Clubs may have no premises. Facilities are configured per location and need not be duplicated by activity. Horse residency is independent of billing, including owner-owned horses without self-invoices. References: `HORSELANE_SPEC.md` §§4, 6.3–6.4, 7.2; `ORGANISATION_MANAGEMENT.md` §§1–4; `LIVERY_MANAGEMENT.md` §§1–3.

**M0-013 — Visitors and reservations.** Approval and bans are organisation-wide; facility-specific restrictions still apply. A responsible booker reserves a facility for a period; rider capacity is informational rather than individual slot inventory. Multi-facility event hire can carry one negotiated charge. References: `HORSELANE_SPEC.md` §9; `FACILITIES_AND_BOOKINGS.md` §§1–5.

**M0-014 — Finance.** Level 2 operational bookkeeping is the scope. Use exact arithmetic and historical prices. Cash and bank transfer are manual; online payments use external providers. HorseLane must not collect card details or become a full general ledger. References: `HORSELANE_SPEC.md` §§7.1, 8, 12; `FINANCE_AND_BILLING.md` §§1, 3–5; `AGENTS.md`, Product invariants and Security rules.

**M0-015 — Security, privacy and UI.** Server-side actor/tenant/resource/action/entitlement checks, private attachment delivery, secure host-only sessions, CSRF protection, parameterised SQL, output escaping, lawful history and Takeout are mandatory under the repository instructions. Production privileged administration requires MFA. Bootstrap and Country Estate branding are confirmed; accessible forms, keyboard support, readable contrast and mobile layouts are required. Detailed UI tokens and targets remain proposed where the UI specification says so. References: `AGENTS.md`, Security and implementation rules; `UI_Design.md` §§1, 9, 12.

**M0-016 — Proposed architecture is not approved architecture.** Modular monolith, Composer, PDO, shared-schema tenancy, detailed session mechanisms, local storage adapter and MySQL jobs/outbox are sensible candidates, but their proposal status must remain explicit. References: `ARCHITECTURE.md` §1; `DECISIONS.md` F09–F14.

## 3. Contradictions, status ambiguities and documentation gaps

**M0-017 — Broken product-authority references.** The missing `HORSELANE_SPEC_v1.md` reference appears in root instructions and companion documents. Proposed response: confirm the existing `HORSELANE_SPEC.md` filename as authoritative and correct references, preserving filenames as requested. This requires owner confirmation; this report does not make that decision. References: `AGENTS.md`, Read before working; companion-document authority/header references; M0-003.

**M0-018 — Stale module-document statement.** `DECISIONS.md`, Next review, says module specifications remain to be written. They now exist as detailed planning drafts. Update that statement after review, without treating document existence as approval.

**M0-019 — Admin MFA status conflict.** `HORSELANE_SPEC.md` §16.2 and `IDENTITY_AND_PERMISSIONS.md` §3.2 describe mandatory admin MFA as proposed. Root `AGENTS.md` requires MFA before production, and `PLATFORM_ADMINISTRATION.md` §3 repeats the mandatory production baseline. The supplied repository instructions already settle the requirement; older status wording should be aligned. MFA mechanism, provisioning and recovery remain open.

**M0-020 — M1/M2 schema sequencing mismatch.** `DATA_MODEL.md` §10 begins with migrations for accounts, organisations, contacts, locations, facilities and grants. `DEVELOPMENT_ROADMAP.md` §2 assigns the application shell and migration harness to M1, with identity/organisation functionality in M2. Proposed clarification: follow the requested roadmap and establish migration infrastructure in M1 without creating the M2 business schema prematurely. Record the clarification before dependent work.

**M0-021 — Mixed security and mechanism status.** F12 combines host-specific sessions, separate privileged context, MFA and an unresolved SSO design under one proposed entry. Split mandatory security properties from implementation choices so approving SSO is not confused with approving basic protection. References: `DECISIONS.md` F12; `AGENTS.md`, Security rules; `IDENTITY_AND_PERMISSIONS.md` §3.

**M0-022 — Proposed behaviour embedded in acceptance criteria.** Some criteria state candidate behaviour without repeating proposal status: class capacity (`EVENTS_AND_COMPETITIONS.md` EV-05), receipt-free expenses (`FINANCE_AND_BILLING.md` FB-04), and completed-service charging (`TASKS_AND_CALENDAR.md` TC-03). Their surrounding text identifies the underlying proposals. Acceptance IDs must not independently promote proposals into requirements. Link each affected test to the decision that approves its policy.

## 4. Outstanding architectural decisions and recommendations

Every recommendation in this section remains proposed unless it restates a confirmed requirement.

| Finding | Decision and recommendation | Implementation gate | References |
|---|---|---|---|
| M0-023 | **D01/F09 — Structure:** modular monolith, server-rendered PHP, vanilla JavaScript, Composer and PDO; no additional framework initially. Use mature libraries for security-sensitive capabilities. | Before M1 | `ARCHITECTURE.md` §§1, 3–4; `DECISIONS.md` F09 |
| M0-024 | **D01/F15 — Platform:** select exact PHP/MySQL versions and extensions from verified local and host compatibility evidence. Do not silently substitute MariaDB. | Before dependency selection and database harness | `ARCHITECTURE.md` §§5, 10; `DATA_MODEL.md` §2 |
| M0-025 | **F10 — Tenancy:** shared MySQL schema, explicit tenant keys and composite tenant foreign keys where appropriate; personal authority separate. MySQL application isolation needs negative tests. | Before tenant repositories/schema | `ARCHITECTURE.md` §5; `DATA_MODEL.md` §§2–3 |
| M0-026 | **F11/D03 — Identity:** tenant-local contacts and horses with explicitly authorised canonical links. | Before M2 schema | `IDENTITY_AND_PERMISSIONS.md` §§2, 4; `DATA_MODEL.md` §§5–6 |
| M0-027 | **F12 — Authentication:** host-only sessions; initial reauthentication between portals is a candidate. Defer SSO protocol selection. Admin has separate privileged context. | Before authentication implementation | `IDENTITY_AND_PERMISSIONS.md` §3; `ARCHITECTURE.md` §8 |
| M0-028 | **F13 — Storage/jobs:** private local storage and scheduled PHP CLI; add durable jobs/outbox when concrete workflows require them. | Verify feasibility in M0; approve implementation before use | `ARCHITECTURE.md` §§6–7, 10 |
| M0-029 | **F14 — Data conventions:** integer minor-unit totals, fixed-precision quantities/rates, UTC instants, local business dates and half-open intervals. Financial rounding remains open. | Before relevant schema | `DATA_MODEL.md` §§2, 7.1, 8 |
| M0-030 | **D17 — UI:** approve proposed tokens, typography, navigation and accessibility targets. | Before M1 reference page | `UI_Design.md` §§1–5, 9, 12 |
| M0-031 | **D01/D18 — Delivery:** approve test runner, CI checks, migration runner and release procedure. | Before M1 harness | `TESTING.md` §§2, 7–8; `ARCHITECTURE.md` §9 |

**M0-032 — Identity decisions beyond M1.** Shared household email, minors/guardians, co-ownership, loans, transfers, disputed claims, delegation and recovery remain material. Do not encode guessed authority or irreversible merges. These need not block an isolated shell, but block dependent identity/schema/workflows. References: D03/F16; `IDENTITY_AND_PERMISSIONS.md` §§3–5, 9; `MY_HORSE.md` §§3, 8.

**M0-033 — Commercial access decisions.** Activity instance cardinality, location counting, standard/full boundaries, expiry, grace periods and downgrade behaviour remain open. Preserve historical access and avoid hardcoded prices/thresholds. References: D04–D05/F18; `SUBSCRIPTIONS.md` §§1–3, 7; `ORGANISATION_MANAGEMENT.md` §8.

**M0-034 — Finance decisions.** Billing anchors, advance/arrears, pro-rata, VAT, precision/rounding, invoice numbering, corrections, refunds and report basis need approval before dependent billing. References: D07–D10; `FINANCE_AND_BILLING.md` §§3–5, 8; `DATA_MODEL.md` §8.

**M0-035 — Public transaction decisions.** Guest proof, approval/hold/payment sequence, expiry, cancellation, price precedence and ban reconciliation remain open. References: D11–D12/D19; `FACILITIES_AND_BOOKINGS.md` §§2–5, 8; `PUBLIC_WEBSITES.md` §§4–5, 7.

**M0-036 — Privacy and continuity decisions.** Define record-level historical visibility, retention, closure, controller responsibilities and organisation cessation. A live pilot needs the required protections before processing real records, regardless of milestone label. References: D16/D20/F17; `IDENTITY_AND_PERMISSIONS.md` §7; `PLATFORM_ADMINISTRATION.md` §§4–7; `DEVELOPMENT_ROADMAP.md` §§2–3.

**M0-037 — MVP choice remains open.** The proposed own-yard livery pilot is a candidate, not the selected release scope. A premises-free club pilot is an alternative. Decide from actual first-pilot needs; do not let the document's example become an implicit commitment. References: D18/F18; `DEVELOPMENT_ROADMAP.md` §3.

## 5. Development and shared-hosting requirements

The following are evidence to obtain, not claims about the available host.

| Finding | Area | Required verification | References |
|---|---|---|---|
| M0-038 | Development | Approved PHP runtime/extensions, Composer, real MySQL, synthetic test database and repeatable local setup. Local containers may be considered as an optional development choice; they are not a production requirement. | `ARCHITECTURE.md` §§9–10; `TESTING.md` §2 |
| M0-039 | Web isolation | Separate subdomain document roots; source, dependencies, secrets, logs and private files outside every public root. Verify filesystem/account isolation from marketing. | `ARCHITECTURE.md` §§2–3, 10 |
| M0-040 | Database | Actual product/version, InnoDB, foreign keys, strict modes, connection limits and runtime/migration privileges. | `ARCHITECTURE.md` §§5, 10 |
| M0-041 | Scheduled work | CLI PHP path, cron frequency, execution limits and overlap prevention. No public HTTP cron runner by default. | `ARCHITECTURE.md` §§7, 10 |
| M0-042 | Connectivity | TLS renewal, outbound HTTPS/mail, webhook ingress and secure deployment access. | `ARCHITECTURE.md` §10 |
| M0-043 | Resource limits | Memory, execution time, request/upload sizes, disk/inodes, database/storage quotas and concurrent request limits. Check required PHP extensions, including selected libraries' requirements. | `ARCHITECTURE.md` §10 |
| M0-044 | Recovery | Database and attachment backups, protected backup location, restoration access and demonstrated isolated restore. Agree recovery point/time objectives. | `ARCHITECTURE.md` §§9–10; `PLATFORM_ADMINISTRATION.md` §5 |
| M0-045 | Environments | Separate development/test/staging configuration, credentials and storage; sandbox providers and fake development mail. No production data in fixtures. | `ARCHITECTURE.md` §9; `TESTING.md` §§2–3 |
| M0-046 | Delivery | Reproducible artefacts, migration coordination, documented release/rollback procedure. Host-side Composer is optional if dependencies are built before upload. | `ARCHITECTURE.md` §9 |

**M0-047 — Selection limits.** Exact runtime versions and providers should be selected after verification. No current support lifetime or hosting package was assumed or recommended without research. Shared hosting must satisfy the security baseline; inadequate capabilities call for a suitable hosting alternative rather than weakened privacy controls. References: `ARCHITECTURE.md` §§10, 12.

## 6. Security concerns requiring explicit treatment

The documented baseline is strong. These are unresolved implementation risks, not findings of vulnerabilities in an existing application.

**M0-048 — Shared-host physical trust.** Separate hostnames and cookies do not isolate applications sharing filesystem access and credentials. Verify execution, file and credential isolation, particularly from corporate marketing. References: `ARCHITECTURE.md` §§2–3, 10; `HORSELANE_SPEC.md` §16.1.

**M0-049 — Historical authorisation.** Current membership alone cannot authorise former-customer history. Define resource policies and authorised projections; canonical links must not grant broad access to source organisations. References: `IDENTITY_AND_PERMISSIONS.md` §§5.1, 7; `DATA_MODEL.md` §3; `HORSELANE_SPEC.md` §13.

**M0-050 — Guest identity and ban limits.** Verification cannot guarantee ban enforcement against changed identifiers. Disputed or ambiguous matches need approved manual review without automatic merging or a platform-wide blacklist. References: `IDENTITY_AND_PERMISSIONS.md` §6; `FACILITIES_AND_BOOKINGS.md` §5; `PUBLIC_WEBSITES.md` §5.

**M0-051 — Cross-workflow transaction order.** Booking, placement, cancellation, revocation and settlement need consistent locking and revalidation rules where they interact. A protocol documented for one writer is insufficient if another path bypasses it. References: `DATA_MODEL.md` §§6, 7.1, 8; `FACILITIES_AND_BOOKINGS.md` §4; `TESTING.md` §§2, 4–5.

**M0-052 — Email retry ambiguity.** An outbox alone cannot guarantee exactly-once email delivery. A crash after provider acceptance but before local acknowledgement can cause a retry. Define provider-supported deduplication where available and honest queued/sent/delivered states; do not promise guarantees unsupported by the transport. References: `ARCHITECTURE.md` §7; `COMMUNICATIONS.md` §§2–3, CM-04/CM-07; `PLATFORM_ADMINISTRATION.md` PA-04.

**M0-053 — Restored side effects.** Restoring a database may restore pending jobs and outbox records. Recovery procedures must prevent resending messages or repeating external operations, reconcile provider state and coordinate schedulers. References: `ARCHITECTURE.md` §§9, 11; `TESTING.md` T16; `PLATFORM_ADMINISTRATION.md` PA-07.

**M0-054 — Security configuration.** Trusted hosts/proxies, shared-host session storage, persistent rate limits and secret-redacted logging need explicit configuration and verification. They cannot rely on incidental server defaults. References: `ARCHITECTURE.md` §§8–10; `IDENTITY_AND_PERMISSIONS.md` §3.1; `TESTING.md` §5.

## 7. Unnecessary complexity to avoid

**M0-055 — Premature schema and scaffolding.** Do not create every conceptual table or empty module skeleton in M1. The data model is a vocabulary and proposal, not approved DDL. Create domain directories and schema when required by an approved slice. References: `DATA_MODEL.md` §1; `ARCHITECTURE.md` §3; `DEVELOPMENT_ROADMAP.md` §§1–2, 5.

**M0-056 — Premature abstraction.** Avoid a bespoke framework, generic workflow engines and broad polymorphic repositories. Keep storage and clock boundaries small. Introduce mail, payment and job abstractions with their first concrete use, while preserving the portability direction. References: `ARCHITECTURE.md` §4; `DATA_MODEL.md` §9.

**M0-057 — Deferred infrastructure and features.** Defer SSO implementation, custom domains, advanced scoring, elaborate calendars and AWS infrastructure. Do not add a mandatory queue service or persistent workers to fit speculative future scale. References: `DEVELOPMENT_ROADMAP.md` §6; `ARCHITECTURE.md` §§7, 11; `UI_Design.md` §11; `EVENTS_AND_COMPETITIONS.md` §8.

## 8. Proposed M1 implementation plan for owner review

**M0-058 — Scope.** Deliver a local/test application shell and reviewed design-system reference page. Identity, organisation onboarding, billing, booking and production deployment remain later work. This plan is review material, not implementation authorisation. References: `DEVELOPMENT_ROADMAP.md` §§1–2, 5; `UI_Design.md` §12.

| Finding / step | Deliverable | Relevant specification |
|---|---|---|
| M0-059 / 1 | Establish the approved baseline: resolve the authority reference, record approved foundation choices and document verified environment requirements. | `DECISIONS.md`, Next review; roadmap §4 |
| M0-060 / 2 | Create minimal repository structure: configuration, shared bootstrap, public entry points, templates/components, assets, CLI directory, migrations and tests. Create domain directories when needed. | Architecture §§3–4 |
| M0-061 / 3 | Add core request infrastructure: trusted surface/host resolution, routing, safe errors, request IDs, escaping, validation and CSRF for demonstration forms. Protected routes deny access until identity exists. | Architecture §§4, 8; `AGENTS.md`, Security rules |
| M0-062 / 4 | Build the design reference first: Country Estate tokens, typography, buttons, forms, tables, navigation, statuses and representative error/empty/read-only states, using fictional data. | UI §§3–5, 7–10, 12 |
| M0-063 / 5 | Add representative personal, organisation and clearly identified admin layouts using shared components. Keep the development reference inaccessible in production. Public hostname remains configurable and proposed. | UI §§5, 12; Architecture §2 |
| M0-064 / 6 | Establish MySQL/migration harness: explicit test-database configuration, migration history, single-runner protection, migration application/re-run and constraint demonstrations using isolated test fixtures. | Architecture §§5, 9; Testing §2 |
| M0-065 / 7 | Establish verification and handover: PHP lint, approved test runner, real-MySQL integration checks, dependency checks, UI review and documented setup/recovery commands. | Testing §§6–8; roadmap §5 |

**M0-066 — Dependencies.** M1 depends on approved architecture/UI choices and working PHP/Composer/MySQL tooling. Host evidence determines the supported deployment target. No production credentials, customer data, live provider calls or real email are needed. References: `ARCHITECTURE.md` §§9–10; `TESTING.md` §2.

**M0-067 — Migration and recovery impact.** There is no existing application data to migrate. Establish migration bookkeeping without freezing the business schema. MySQL DDL recovery must use a compatible application revision, forward fix or tested restore; do not assume transactional DDL rollback. Proposed constraint demonstrations use test-owned fixtures, not an early production identity/organisation schema. References: `ARCHITECTURE.md` §9; `DATA_MODEL.md` §§1–2; M0-020.

**M0-068 — M1 security boundary.** Representative shells must not pretend that authentication, tenant authority or admin MFA has been implemented. Protected routes remain denied, and the reference page stays local/test-only. Security middleware demonstrations do not constitute completion of later identity/tenant acceptance criteria. References: `IDENTITY_AND_PERMISSIONS.md` §§3, 5.1; `UI_Design.md` §12.

### 8.1 Proposed M1 acceptance tests

These are proposed future checks, not executed results.

| ID | Acceptance evidence |
|---|---|
| M1-AC-01 | A clean checkout can be configured and run using documented commands without production credentials. |
| M1-AC-02 | Unknown hosts and protected routes are rejected; errors expose no stack traces or secrets. |
| M1-AC-03 | Demonstration forms enforce server validation, output escaping and CSRF protection. |
| M1-AC-04 | Secrets, source, dependencies and CLI files cannot be downloaded through web roots. |
| M1-AC-05 | The reference page works at specified mobile/tablet/desktop widths, with keyboard navigation, visible focus, readable contrast and usable errors. Use `UI_Design.md` §12's 320/390/768/1024/1440 CSS-pixel checks, plus applicable zoom and focus checks from §9. |
| M1-AC-06 | Real MySQL tests demonstrate migration repeatability and reject a deliberately mismatched tenant relationship in isolated test fixtures. Full product permission tests follow in M2. |
| M1-AC-07 | Tests refuse an unapproved database target and produce no real mail or payments. |
| M1-AC-08 | Marketing theme assets can be used without application credentials or database access. |

References: `TESTING.md` §§2, 5–7; `UI_Design.md` §§9, 12; `ARCHITECTURE.md` §§2–5, 8–9.

## 9. Review gate and remaining work

**M0-069 — Owner review required before implementation.** Confirm whether the existing `HORSELANE_SPEC.md` is the authoritative product filename, and approve or amend the M1 scope and foundation proposals above. The gate comes from the owner's instruction to present findings before proceeding, `AGENTS.md`'s requirement to flag material missing decisions, and `DEVELOPMENT_ROADMAP.md` §§1, 4–5. No existing document has been amended to imply approval.

**M0-070 — M0 exit evidence still required.** Obtain host/package capability evidence; locate or provision approved development runtimes and isolated MySQL; select compatible versions and tools; establish deployment/backup feasibility; and record explicit foundation decisions with rationale and affected specifications. Resolve only the blocking subset for M1 rather than inventing policies for all later modules. References: roadmap §§2, 4; Architecture §§10, 12; Decisions F09–F18.

**M0-071 — Completion boundary.** The original review generated no code, schema, migrations, assets, commits or deployments and renamed no files. This follow-up saves that review in this new document only. All findings, contradictions, outstanding decisions, architectural recommendations, hosting/development checks, security concerns, complexity concerns, proposed M1 deliverables, acceptance tests and verification limitations from the review are retained here with numbered references.
