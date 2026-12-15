# HorseLane — Decision register

**Date:** 15 December 2026  
Keep this filename stable. Git records revisions. This register supplements the master specification's D01–D20; it does not replace it. Confirmed means explicitly agreed. Proposed means review before implementation. Open means no decision. Record date, owner approval, rationale and affected documents for each future change; mark superseded decisions rather than silently removing history.

| ID | Status | Decision / rationale | Affected docs |
|---|---|---|---|
| F01 | Confirmed | PHP/MySQL, Bootstrap, GitHub; shared hosting initially, future AWS/RDS option. Avoid premature infrastructure cost. | Master, Architecture, UI |
| F02 | Confirmed | `my.` personal portal including standard access and optional full activation; `app.` organisation portal; `admin.` internal operator. Corporate site independently hostable. | Master, Architecture, Identity |
| F03 | Proposed | `book.` public transactional hostname; public booking/event/organisation pages themselves confirmed. | Architecture, UI |
| F04 | Confirmed | Activities, locations and facilities distinct; clubs can have no premises; facility setup per location; horse-specific residency. | Master, Data model |
| F05 | Confirmed | Guest participation, no required registration, optional activation and historical continuity. Organisation-wide approvals and bans. | Master, Identity |
| F06 | Confirmed | Level 2 bookkeeping, cash/bank transfer/online only, no card handling or full ledger. | Master, Data model |
| F07 | Confirmed | Country Estate palette, limited organisation branding, Bootstrap initially. | UI |
| F08 | Confirmed | Root AGENTS.md; fixed spec filenames and GitHub history. | AGENTS |
| F09 | Proposed | Modular monolith, Composer, PDO, server-rendered PHP and vanilla JS; choose framework only after host review. | Architecture |
| F10 | Proposed | Shared MySQL schema with explicit tenant keys, scoped services, composite tenant FKs; personal authority separate. | Architecture, Data model |
| F11 | Proposed | Tenant contact/local horse records linked to private canonical identities, never automatically merged by name/email. | Identity, Data model |
| F12 | Proposed | Host-specific sessions, separate privileged admin context and MFA, reauthentication fallback; exact SSO protocol open. | Identity, Architecture |
| F13 | Proposed | Local private storage adapter, MySQL jobs/outbox, scheduled PHP CLI, optional future S3. | Architecture |
| F14 | Proposed | Integer minor-unit amounts, UTC instants with local dates, half-open time intervals, transactional reservation locks. | Data model |
| F15 | Open | Verify shared host, supported PHP/MySQL versions, framework, CI/deployment, mail/payment providers, backup recovery targets. | Architecture; master D01/D10 |
| F16 | Open | Identity/ownership transfers, minors, authority, granular permissions, recovery and guest verification. | Identity; master D03/D11 |
| F17 | Open | Retention, Takeout/closure, controller responsibilities, organisation cessation, publication privacy. | Identity; master D16/D20 |
| F18 | Open | Module workflows, billing and pricing rules, entitlement granularity, MVP sequence. | Master D04–D15/D18/D19 |

## Superseded concepts

- Separate `yard.`, `rc.` and `accounts.` customer frontends → `app.` and `my.`; `admin.` internal only.
- `myhorse.` → `my.` as universal personal portal.
- Location-specific visitor approval → organisation-wide approval and ban.
- Individual rider capacity-slot reservations → one booker, maximum capacity informational.
- Required registration for public transactions → guest participation.
- Automatic external venue calendar sharing → deferred; initial external venue directory only.

## Next review

Approve or amend F09–F14 and resolve the blocking parts of F15–F17 before implementing their dependent foundations. No implementation has been performed by the specification authors. Module specifications remain to be written.
