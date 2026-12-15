# HorseLane — Development roadmap and MVP sequencing

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC_v1.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D01–D20; foundation F09–F18 (master decision register).

## 1. Scope and status
Proposed dependency-led build sequence for Codex. Product scope is agreed at high level; detailed module drafts are not all approved. No implementation is authorised by the existence of these documents alone. User chooses milestone and approves unresolved dependencies. Stable filenames under docs/; root AGENTS.md. PHP/MySQL, Bootstrap, GitHub, shared hosting initially and eventual AWS/RDS are fixed. Design for scale, pay only when justified. Do not build whole platform in one session.

## 2. Milestone sequence
| Milestone | Deliverable | Entry / exit criteria |
|---|---|---|
| M0 Readiness | Verify host and development environment; review foundation proposals and decision register | D01 versions/framework/Composer/PDO/tenancy/auth approach; deployment/backup capability evidence; no real data |
| M1 Application shell | Repository skeleton, shared PHP services, Bootstrap Country Estate design reference page, configuration, migrations/test harness | Approved architecture/UI defaults; accessible components and isolated local DB; no production credentials |
| M2 Identity and organisation | Accounts/contact links, scoped roles, organisation/activity/location/facility onboarding, portal switch | D03 critical authority and security decisions, D04 minimal entitlement model; real MySQL isolation tests and OM/ID scenarios |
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
- Foundation review: F09–F14 proposed engineering defaults; F15 host/CI/provider/backup details; F16 identity and authority; F17 privacy/retention; F18 module decisions. Update DECISIONS.md with explicit owner approval, date, rationale and affected specs. Do not silently mark approved.
- Master D01–D20 remain authoritative. Each module header references relevant IDs; resolve blocking subset, not every future feature. If a conflict exists, use latest explicit user decision, document supersession and update affected docs. Product requirements override speculative defaults.
- Before schema freeze: agree tenant isolation, contact/horse authority, IDs, activity cardinality, lifecycle and migration convention. Before billing: approve exact periods, numbering/tax, payments and correction rules. Before public: approval, guest proof, terms, privacy, capacity and cancellation. Before production: host, backups, incident handling, retention and access continuity.

## 5. Codex workflow
1. Read root AGENTS.md, master, UI, architecture, identity/data model, decisions and relevant module(s). Inspect existing repository status/code/migrations.
2. Produce scoped implementation plan, dependencies, assumptions, risks, acceptance IDs and explicit blocking decisions. Ask owner to approve material changes. Start only agreed independent tasks.
3. Implement small vertical slice with migrations, service layer, accessible UI and tests. Shared code not duplicated per portal. No unapproved framework/services. Keep development synthetic and local/test providers.
4. Run relevant tests (real MySQL for DB/locking), report exact results, risks, gaps and migration/rollback plan. Update docs only for approved decisions. Keep Git commits meaningful; no push/deploy without permission.
5. Review UI against design-system page and product scenarios; obtain sign-off before next milestone. No bulk speculative feature generation.

## 6. Deferred scope inventory
Cross-organisation venue calendar sharing, external competition/governing body integration, advanced discipline scoring until rules defined, broader events directory, full website builder, custom scripts/domains, stock control/payroll, full accounting/general ledger, bank feeds/accounting APIs, native apps/offline synchronisation, GPS/veterinary integrations, microservices, automatic infrastructure scaling. AWS/RDS migration when demand and operational readiness justify it; S3 storage adapter candidate. Review deferred items separately; no implicit commitment to implement.

## 7. Suggested first Codex instruction
> Read AGENTS.md and docs/HORSELANE_SPEC_v1.md, UI_Design.md, ARCHITECTURE.md, IDENTITY_AND_PERMISSIONS.md, DATA_MODEL.md, DECISIONS.md and DEVELOPMENT_ROADMAP.md. Do not implement yet. Inspect repository and identify M0 prerequisites, hosting checks, unresolved foundation decisions and a minimal proposed M1 plan. Use PHP/MySQL and Bootstrap, respect fixed filenames, do not choose unapproved frameworks or deploy. Report blockers and proposed acceptance tests for owner review.

## 8. Exit and handover
Document launch acceptance, approved MVP scope, owner sign-off and remaining risks. No estimates or dates invented. Maintain progress in Git and decision register, not versioned copies of specs. Revisit this roadmap as approved decisions and pilot feedback arrive.
