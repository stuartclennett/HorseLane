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
| M1 Application shell | Minimal structure, shared PHP primitives, Country Estate reference, configuration, migration infrastructure and isolated fixtures | Explicitly authorised and locally implemented; owner accepted reference direction for four fictional shells; M1_REVIEW.md records M1-AC-01–08 evidence and remaining browser/CI review gaps; no business schema/production credentials |
| M2 Identity and organisation | Accounts/contact links, scoped roles, organisation/activity/location/facility onboarding, portal switch | D03 critical authority and security decisions, D04 minimal entitlement model; real MariaDB isolation tests and OM/ID scenarios |
| M3 Personal and livery foundations | Standard my. portal, horse identity/local records, residency, package/capacity, customer history | D05/D06/D07 rules for scope, admission, price/version/capacity; LV/MH cases; no live billing |
| M4 Operational finance | Catalogue, manual expenses, recurring charge preview, invoices/payments, exports | D08/D09 invoice/period/report/correction/tax policy; exact money, idempotency, FB tests; manual only until D10 |
| M5 Facilities and public hire | Location facility calendar, reservations, approval/bans, guest booking and public profile | D02/D11/D12/D19 guest/hold/pricing/publishing; booking race tests; communications and privacy subset available |
| M6 Club and events | Memberships, external venue records, teams, communications, events/classes, guest entry/results | D13/D14, D03 participant authority, approved scoring/privacy; organiser/operator split and RC/EV cases |
| M7 Online payments and subscriptions | External provider integration, entitlements lifecycle, payment exception handling | D04/D10 and tax/terms approval; provider sandbox, idempotency/refund tests; no real funds without launch approval |
| M8 Extended operations | Daily yard tasks, care/rotas, richer My Horse, personal expense/reporting, calendar | D05/D15 and care authority approval; TC/MH tests; no unapproved clinical or payroll features |
| M9 Operational launch | Admin tools, Takeout/closure, backups/restore, monitoring, support, incident procedures | All relevant launch gates met; explicit owner sign-off; privacy/cessation and admin security tested |

Order is a recommendation, not promise of dates. Build minimal admin, privacy, security and job infrastructure in earlier milestones whenever needed; do not postpone required safeguards to M9. M5/M6 manual-payment public flows can be exercised in synthetic environment before provider integration; live launch requires approved guest/approval/payment handling. M7 may move earlier if real online booking is priority. Modules can be independently delivered but share core services.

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
