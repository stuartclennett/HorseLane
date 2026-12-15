# HorseLane — Decision register

**Date:** 15 December 2026  
**Authority:** Owner decisions in M0_RESPONSE.md §§1–7 and the subsequent documentation-update instruction. Retain filenames and historical M0_REVIEW.md unchanged. This register supplements HORSELANE_SPEC.md D01–D20.

**Confirmed** = owner decision, not readiness/test evidence. **Reported** = supplied environment information, not executed verification. **Proposed/Recommended** = implementation proposal requiring review where material. **Open** = unsettled. **Deferred** = outside the current milestone. Partial decisions below separate approved scope from outstanding details. Acceptance scenarios do not independently approve policy.

## Foundation decisions

| ID | Status | Decision / rationale and remaining scope | Affected documents |
|---|---|---|---|
| F01 | Confirmed; engine superseded 15 Dec 2026 | PHP, **MariaDB 11.8**, Bootstrap 5.3, GitHub; shared hosting initially, future AWS/**RDS for MariaDB**. Owner selected MariaDB to match hosting, superseding Oracle MySQL. 11.8.9 reported; verify actual server, SQL modes and privileges. InnoDB/PDO `pdo_mysql` in development, CI, staging and production. Oracle MySQL compatibility is not required; avoid gratuitous engine-specific dependencies. | AGENTS, Master, Architecture, Data model, Testing, Roadmap, UI |
| F02 | Confirmed | `my.` standard personal portal/optional activation; `app.` organisation; `admin.` internal operator. Marketing independently isolated. | Master, Architecture, Identity |
| F03 | Proposed | `book.` hostname; public booking/event/organisation functionality confirmed. | Architecture, UI, Public |
| F04 | Confirmed | Activities, locations, facilities distinct; premises-free clubs, per-location facilities, horse-specific residency. | Master, Data model, Organisation |
| F05 | Confirmed | Guest participation, optional activation/history, organisation-wide visitor approvals/bans. | Master, Identity, Bookings |
| F06 | Confirmed | Level 2 bookkeeping; cash/bank manual, online verified; no card handling/full ledger. VAT added in F21. | Master, Finance, Data model |
| F07 | Confirmed; M1 defaults approved 15 Dec 2026 | Country Estate, Bootstrap, limited organisation branding. Existing UI defaults approved for M1 reference subject to accessibility/responsive verification; not approval of product features illustrated by UI examples. | UI, Master, Roadmap |
| F08 | Confirmed; references corrected 15 Dec 2026 | Root AGENTS.md; actual master `docs/HORSELANE_SPEC.md`. Earlier `_v1` references broken; retain filenames/Git history and historical M0_REVIEW. Module drafts now exist but open decisions remain. | All active specs |
| F09 | Confirmed 15 Dec 2026 | Modular monolith, Composer/PDO, server-rendered PHP and vanilla JS, no mandatory full framework initially; maintained sensitive-function libraries, no bespoke framework/crypto. | AGENTS, Master, Architecture |
| F10 | Confirmed direction 15 Dec 2026 | Shared relational schema, explicit organisation keys, scoped repositories, appropriate composite tenant FKs; personal authority separate. Negative tests mandatory; physical schema details gated. | Architecture, Data model, Identity, Organisation |
| F11 | Confirmed direction 15 Dec 2026 | Tenant-local contact/horse records, explicit authorised canonical links; no automatic name/email merge or global private directory. Claim evidence/authority workflows open. | Identity, Data model, Master, My Horse |
| F12 | Confirmed protections; SSO deferred | Host-only secure sessions, separate privileged admin context, production admin MFA; initial reauthentication accepted. MFA mechanism/enrolment/recovery and exact session policy open; seamless SSO protocol deferred. | AGENTS, Identity, Architecture, Admin |
| F13 | Confirmed direction 15 Dec 2026 | Private local storage boundary portable to S3, scheduled PHP CLI. Durable MariaDB jobs/outbox only as needed. No exactly-once email guarantee after ambiguous provider acceptance; restored effects suppressed pending reconciliation. | Architecture, Data model, Communications, Testing, Admin |
| F14 | Confirmed direction 15 Dec 2026 | Integer minor-unit totals, decimal quantities/rates, UTC instants/local dates, half-open intervals, consistent reservation locks. Exact tax/rounding examples and workflow states pending. | Data model, Finance, Architecture, Bookings |
| F15 | Part confirmed/reported; verification open | Freethought/Plesk and MariaDB 11.8.9 reported. PHP 8.5.13 available per owner; phpinfo evidence describes **another domain configured for 8.3.37**, not HorseLane-selected web/CLI. Verify runtimes/extensions, server/modes/privileges, roots/isolation, connectivity, scheduler/deployment and backup/restore feasibility. Mail transport, recovery targets and detailed limits open. | Architecture §13, Response §§3–4, Testing, Roadmap |
| F16 | Part confirmed; authority details open | F19/F20 confirm shared/loan horses and age/guardian principle. Granular authority, transfer/disputes, guardian verification/transition, recovery, guest proof and delegation remain open. | Identity, Master D03/D11, modules |
| F17 | Open | Retention, Takeout/closure details, controller responsibilities, cessation and publication privacy. Required protections precede real data irrespective of milestone. | Identity, Admin, Master D16/D20 |
| F18 | Part confirmed; detailed policy/pilot open | Subscriptions required; pricing/thresholds/packages/discounts do not block M1 and cannot be hardcoded. Same-type units, shared-location counts, expiry/downgrade, billing/pricing detail and pilot selection remain open. | Subscriptions, Organisation, Roadmap, Master D04–D15/D18/D19 |

## Additional owner decisions — 15 December 2026

Source F19–F23: M0_RESPONSE.md §5. Source F24–F25: §§2, 4, 7 and current clarification.

| ID | Status | Decision / rationale and outstanding details | Affected documents |
|---|---|---|---|
| F19 | Confirmed scope; authority open | Multiple owners/loans, effective/historical periods, agreement documents/descriptive work/cost responsibilities. No duplicate horse solely for multiple owners/keepers, mandatory chore rotation or automated allocation calendar. Explicit sharing grants; no automatic private financial access. Amendment/transfer/termination, joint approval, disputes and automatic cost allocation open. | Master §5.4, Identity §10, Data model §12, My Horse §9, Livery §9, Tasks §8 |
| F20 | Confirmed principle; workflow open | Independent account age **16**; younger participants represented by parent/authorised guardian for membership/entries/payments. Not a minimum participation age. Distinct rider/member/owner/account/payer; no fake shared login/compulsory child account. Verification/consent/disputes/visibility/transition at 16 open. | Master §5.4, Identity §10, Data model §12, Club §9, Events §9, My Horse §9, Public §8, Communications §7 |
| F21 | Confirmed VAT scope/rounding delegation; exact examples pending | VAT registered/non-registered support, configurable effective-dated codes/rates, inclusive/exclusive pricing and zero/exempt/outside-scope where needed, historical values; no tax returns/ledger. Reasonable rounding delegated. Working proposal: decimal intermediates, integer posted pence, nearest-penny half-away-from-zero at defined line/tax boundaries, sum recorded lines, avoid premature rounding. Actual tax treatment/rates/legal invoice details and exact examples for inclusive prices/discounts/splits/credits require verification before billing; compliant alternatives possible. Numbering/anchors/pro-rata/runs/report basis open. | Master §12.5, Finance §9, Data model §12, Testing §9 |
| F22 | Confirmed editable service-provider template; mechanics open | Provider organisation sets policy. Template **>48 hours = 100%; 24–48 inclusive = 50%; <24 = 0%**; not compulsory platform-wide. Preserve disclosed/accepted version, audit refunds/cancellations and history. Organisation defaults plus facility/event overrides recommended only. Cutoff/timezone implementation, precedence, payment timing, exceptions/admin overrides and compliant application open. Does not establish HorseLane subscription terms. | Master §12.5, Bookings §9, Events §9, Public §8, Finance §9, Subscriptions §8, Testing §9 |
| F23 | Owner preference; funds flow open | Stripe preferred; PayPal not required initially. Hosted payments/sandbox/signed idempotent webhooks/refund-fee reconciliation; no card details. Connect candidate only; account type, liability, onboarding, fees/payouts unselected. Separate subscription revenue. No live calls in M1. | Architecture §7, Master §12.5/D10, Finance §9, Subscriptions §8, Bookings §9 |
| F24 | Confirmed scope/tooling; implementation not authorised | M1 shell and M1-AC-01–08 accepted with MariaDB substituted for MySQL. Compatible PHPUnit, GitHub Actions, lint/dependency checks, pinned Composer lock. M1 migration infrastructure/isolated fixtures only; relevant business schema M2. No real data/mail/payments/deployment. Exact versions/commands/release mechanics pending; separate implementation instruction required. | Roadmap §9, Testing §9, Data model §10, AGENTS |
| F25 | Confirmed location; installation/access pending | WampServer and separate Composer installation on **physical Windows, not VM**. Verify PHP/config/extensions, Composer, Apache, actual MariaDB server and Codex execution/reachability from its environment. Loopback services, synthetic dev/test schemas/non-root runtime users; no assumed VM access or exposed credentials. | AGENTS, Architecture §13, Response §§4/7, Testing §9 |
| F26 | Deferred | Discipline scoring/ranking until competition milestone/expert review. Keep classes/entries/results concepts; no generic points engine/premature scoring schema. Manual results also need review. | Events §9, Data model §12, Master D13, Roadmap |

## Conditional acceptance policies

EV-05 requires approved class-capacity/holds, distinct from informational facility rider capacity. FB-04 requires receipt-optional expense approval. TC-03/LV-10 and related cross-module scenarios require completed-service/inclusion/billing policy. Accepting the review does not approve these proposed details through test wording. See TESTING.md §9.

## Superseded concepts and retained history

- **15 Dec 2026, owner response §4:** Oracle MySQL requirement and RDS-for-MySQL target superseded by MariaDB 11.8/RDS for MariaDB to match hosting. Preserve valid `pdo_mysql` interface names and original M0_REVIEW evidence.
- F09–F14 earlier proposal status superseded by owner acceptance of foundation recommendations; unresolved details remain explicitly gated.
- Broken `_v1` master references corrected to existing HORSELANE_SPEC.md, without renaming.
- Separate yard./rc./accounts. → app./my.; admin. internal only.
- myhorse. → universal my. portal.
- Location-specific approval → organisation-wide approval/ban.
- Individual rider inventory → one booker/informational maximum riders.
- Compulsory public registration → guest participation.
- Automatic external venue calendar sharing → deferred; initial external venue directory.

## Remaining M0 exit work

1. Install/verify physical Windows WampServer/Composer, isolated MariaDB development/test schemas and actual Codex execution access. Current execution-environment discovery is not physical-host verification.
2. Verify HorseLane-selected web PHP and scheduled/CLI interpreters/extensions/Composer requirements. Host 8.5.13 availability and another domain's 8.3.37 export are distinct facts.
3. Verify MariaDB server/modes/privileges; host roots/marketing execution and filesystem isolation/private paths/validated outbound HTTPS; SSH/scheduler/deployment/backup/restore feasibility. Report limits/mitigations; actual production TLS/isolation and isolated database/attachment restore are required before live use.
4. Present readiness evidence for M0 exit review and obtain separate M1 implementation authorisation. Pricing/pilot/future detailed policies remain dependent-milestone gates rather than isolated-shell blockers.

All planned module drafts now exist; draft existence and this reconciliation do not authorise implementation. No readiness checks/application tests are claimed passed by this update.
