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
- Inspect existing code, schema and repository status before editing; preserve unrelated changes. Keep stable filenames; Git is the revision history. Do not create numbered copies of specifications or commit secrets, customer data, dumps or uploaded files.
- Prefer small, coherent changes; reuse shared domain services and UI components. Follow existing conventions, or the approved architecture for new code. Document new configuration and dependencies. Never push, deploy, run destructive migrations, reset user changes or change live data without explicit permission.
- Add versioned migrations and appropriate tests for changed behaviour. Use real MariaDB for database integration and concurrency tests, not SQLite as a substitute. Every HorseLane table migration, including infrastructure tables, must explicitly specify ENGINE=InnoDB regardless of server defaults. Run the relevant checks and report exact commands, results and anything not run. Do not claim passing tests without execution.

## Product invariants

- `my.` is the free personal portal plus optional full My Horse activation; `app.` is organisation management; `admin.` is internal HorseLane operations. Marketing is independently hosted. Public booking/entry must work for guests; `book.` is a proposed hostname.
- A person is not a login, a role or a subscription. One account can participate in many organisations. Contact and horse records can exist without accounts. Linking or merging must be authorised; email/name similarity is not proof of identity or ownership.
- Organisation activities (livery, club, venue), locations, facilities, people and commercial entitlements are distinct. Clubs may have no location. Manage facilities and horse residency per location. Horse residency is independent of billing. Keep historical relationships and authorised personal history after departure.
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
- M0-A was explicitly accepted and local M1 implementation authorised by the owner on 15 December 2026, superseding the earlier implementation hold. The owner subsequently accepted the reference direction for the four fictional portal shells. M1 is local/test shell, design reference, migration infrastructure and isolated fixtures only; see docs/M1_REVIEW.md for actual results and gaps. M2 requires new explicit authorisation. No real customer data, real mail, live payments or hosted deployment in M1.
- PHP 8.5.13 is available on Freethought/Plesk according to the owner. The supplied PHP 8.3.37 export relates to another domain currently configured for that version; it does not establish HorseLane's selected web or CLI runtime. Verify each separately. Keep raw phpinfo evidence out of Git and public roots.
- WampServer and Composer are installed on physical Windows, not the VM. Codex verified PHP 8.5.13 CLI/web, Composer and MariaDB 11.8.10/PDO on 127.0.0.1:3307. The approved dedicated accounts, schema isolation, loopback roots/hosts and trusted HTTPS/session checks pass M0-A; see docs/M0_ENVIRONMENT.md §8. M0-B remains open. Local M1 authorisation does not authorise hosted deployment or M2.
- Multiple owners/loans and independent account age 16 are confirmed. Under-16 participants use parent/authorised-guardian representation; participation itself has no platform minimum age of 16. Private sharing, verification, transfers/disputes and transition policies remain gated.
- VAT support is confirmed; rounding is delegated with exact calculation examples still to be defined. Provider-controlled cancellation/refund policies include an editable 48/24-hour template; see finance/booking specs. Stripe is preferred; Connect/funds flow is unapproved. Subscriptions are required, pricing remains open; scoring is deferred.

## Local and hosted readiness gates

- M0-A is local readiness; M0-B is hosted readiness. M0-B is mandatory before any hosted deployment, including staging, but does not block local M1 after M0-A passes and M1 is explicitly authorised.
- See docs/M0_ENVIRONMENT.md for baseline and completed M0-A evidence; the coordinated local package was explicitly approved and applied. Obtain approval before database-account, global Apache, Windows hosts, certificate-trust, listener/service or other system-level changes. No approval is inferred from an unsubmitted option.
- Use isolated horselane_dev, horselane_test and horselane_demo schemas and dedicated credentials. Tests receive only a test-scoped account and cannot modify dev/demo through that account; never supply root/dev/demo secrets to automated tests.
- Local MariaDB 11.8.10 and hosted 11.8.9 remain within the approved 11.8 target; verify actual hosting compatibility in M0-B. Always select the verified local MariaDB port 3307 explicitly rather than the alternate service on 3306.
- M1 and the branding/visual design were formally accepted by the owner on 16 December 2026 (F41). The owner authorised committing/pushing the accepted branding on codex/m1-baseline and merging/pushing main only after all automated checks pass and conflicts are resolved. No deployment or M2 authority. The approved five-HTTPS-vhost access-log redaction and strict Origin/CSRF/cookie/TLS protections remain in force; remaining logging privacy review precedes secret-bearing URL workflows.
- Owner disposition, 16 December 2026: CI results are satisfactory. Remaining M1-AC-05 verification gaps carry forward as outstanding testing requirements and do not block M1 acceptance; unexecuted checks remain unexecuted. Browser/accessibility testing continues throughout development. Approved HorseLane branding and a final visual review precede formal M1 acceptance; do not infer an instruction to implement unspecified branding assets. Complete the remaining logging privacy review before secret-bearing URL workflows. No merge, deployment or M2 authorisation.
- Subsequent owner instruction, 16 December 2026 (F40): HorseLane-brand.zip artwork and local M1 branding integration are approved. Use supplied marks unchanged through assets/branding and the existing publisher; exclude the ZIP and unused design exports. UI_Design.md §15 governs placement/variants. Keep branding changes uncommitted/unpushed until owner visual approval. No system-level configuration change, hosting or M2 authority is granted.
- F41 supersedes the earlier pending-visual-approval/acceptance and no-merge checkpoints: visual approval is now supplied. Keep the development-only design-system reference as the canonical visual reference; continue browser/accessibility testing and retain unexecuted M1-AC-05 checks as outstanding requirements. M0-B remains mandatory before hosted deployment. M2 sequencing in the roadmap is a proposal awaiting review and separate implementation authorisation.
