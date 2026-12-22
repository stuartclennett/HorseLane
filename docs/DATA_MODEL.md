# HorseLane — Core Data Model

**Date:** 15 December 2026  
**Status:** Proposed logical model; not approved physical DDL.  
**Companions:** `HORSELANE_SPEC.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`.

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Scope

This document gives Codex an initial relational vocabulary and invariants, not instructions to create every table now. Confirm the identity/authority model before creating schemas that depend on it. Detailed module fields, state machines, legal retention, entitlements, pricing, billing and competition scoring remain subject to module specifications. Create migrations for approved milestones only. Examples use singular conceptual entity names; physical table and column naming below are proposed conventions.

## 2. Database conventions

- MariaDB, InnoDB, `utf8mb4`; every table migration, including infrastructure tables, explicitly specifies `ENGINE=InnoDB` regardless of the server default; select a supported version and collation available on the target host and compatible with RDS. Strict modes; explicit foreign keys and transactions. Use PDO `pdo_mysql` against MariaDB 11.8. No SQLite substitute or untested Oracle MySQL compatibility requirement; avoid gratuitous engine-specific dependencies.
- Proposed table names plural `snake_case`; primary key `id` as `BIGINT UNSIGNED AUTO_INCREMENT` for internal use. Use unguessable public identifiers (random UUID/token where suitable), independent of internal keys, without treating them as authorisation. Unique indexes on public identifiers. All FK types match. Prefer meaningful relational columns over JSON for business rules; JSON for provider payload subsets, audit metadata and versioned optional settings only where justified. Avoid an EAV schema.
- Organisation-owned rows carry `organisation_id` explicitly (including key child tables). Add unique `(organisation_id,id)` on referenced tenant tables and composite foreign keys on same-tenant links where appropriate. Personal-owned rows carry explicit owning person/authority. Do not force an artificial organisation onto private owner data. Index by tenant, common status/date filters and foreign keys. Carefully review every exception linking across tenants; use explicitly authorised associations.
- Store UTC instants in `DATETIME(6)` (proposed); local dates in `DATE` and recurring local wall-clock schedules with IANA zone (default Europe/London). Convert at boundary, handle DST ambiguity explicitly. Represent periods as `[starts_at, ends_at)`; null end is open where valid. Preserve date-only meaning for renewals/financial reporting. Avoid storing derived age or current balance as sole truth.
- Money uses integer minor units (`BIGINT` signed where adjustments/refunds permitted) plus ISO currency code, initially GBP. Decimal quantities/rates use fixed precision `DECIMAL` (precision and rounding to be settled in finance spec); never binary float. Currency, tax and rounding snapshots belong to issued lines. Reject mixed currency allocations unless an approved FX feature exists.
- Creation/update timestamps and actor/provenance where meaningful. Version or optimistic-lock field for concurrent edits. Separate effective time from recorded time. Archive reference data; use explicit historical periods; avoid universal soft delete as a substitute for lifecycle. `ON DELETE RESTRICT` for historical and financial relationships; cascades only for genuinely dependent ephemeral records. Do not cascade account closure to business history. Define approved erasure/anonymisation policy separately.
- Unique constraints and transaction checks enforce invariants. MariaDB cannot express every time interval exclusion with a unique index; use the lock protocol below. All schema changes versioned, reviewed and tested on MariaDB. Seed only non-sensitive lookups and synthetic dev fixtures.

## 3. Ownership and access domains

| Domain | Record owner/authority | Notes |
|---|---|---|
| Platform identity | Identity service | Private canonical persons/accounts, verified identifiers and links |
| Tenant operational | Organisation | Contacts, staff, local horses, activities, locations, bookings, events, finance |
| Personal | Person / explicit horse authority | Private diary, healthcare, personal expense and external relationships |
| Published | Originating organisation | Explicit public projection; no private data by default |
| Cross-party | Authoritative source + explicit counterpart link | Customer-facing invoice/receipt/history; not broad cross-tenant read |
| Platform commercial | HorseLane operator | Subscriptions, plan entitlements, platform invoices; separate from tenant customer money |

Do not infer ownership from `created_by`, email or name. Organisation contact IDs and horse IDs are local operational identities; linking canonical person/horse is deliberate and audited. Do not implement a global shared contact directory. Personal portal aggregates authorised projections across organisations. Source records stay authoritative, while personal annotations remain private. Access to historic business records is a policy, not inferred solely from current staff or membership.

## 4. Core relationship diagram

```mermaid
erDiagram
    PERSON ||--o| ACCOUNT : authenticates
    ORGANISATION ||--o{ CONTACT : maintains
    CONTACT ||--o{ CONTACT_LINK : verified_link_history
    PERSON ||--o{ CONTACT_LINK : linked_identity
    ORGANISATION ||--o{ ACTIVITY : operates
    ORGANISATION ||--o{ LOCATION : manages
    ACTIVITY ||--o{ ACTIVITY_LOCATION : uses
    LOCATION ||--o{ ACTIVITY_LOCATION : supports
    LOCATION ||--o{ FACILITY : contains
    ORGANISATION ||--o{ LOCAL_HORSE : manages
    HORSE_PROFILE ||--o{ HORSE_AUTHORITY : grants
    PERSON ||--o{ HORSE_AUTHORITY : holds
    LOCAL_HORSE ||--o{ HORSE_LINK : linked_history
    HORSE_PROFILE ||--o{ HORSE_LINK : canonical_reference
    LOCAL_HORSE ||--o{ RESIDENCY : occupies
    LOCATION ||--o{ RESIDENCY : hosts
    CONTACT ||--o{ LIVERY_CUSTOMER : participates
    RESIDENCY ||--o{ LIVERY_AGREEMENT : may_have
    LIVERY_CUSTOMER ||--o{ LIVERY_AGREEMENT : contracts
    FACILITY ||--o{ RESERVATION : reserved_by
    ORGANISATION ||--o{ EVENT : organises
    EVENT ||--o{ COMPETITION_CLASS : contains
    COMPETITION_CLASS ||--o{ ENTRY : receives
```

Diagram deliberately omits some joins (staff grants, membership, personal location history, finance, hire groups) for readability. `CONTACT_LINK` and `HORSE_LINK` can record history, but proposed rules allow at most one active canonical target per local record. Zero active links is valid. A personal horse can exist without any local yard record. This is a proposal for review, not a commitment that every horse must have a canonical record at creation.

## 5. Entity catalogue — identity and organisation foundations

Fields listed are minimum conceptual attributes in addition to identifiers and appropriate audit/provenance fields. FK names indicate logical relationships; final schema depends on approved workflows.

| Entity | Key attributes / references | Invariants |
|---|---|---|
| `persons` | Display name, contact preferences; minimal profile | Private canonical identity; no global public lookup |
| `accounts` | person_id, unique canonical email key, verified_at, password hash, status | One immutable account per person; unique verified email login; separate host sessions, no mandatory tenant; F42 |
| `sessions`, `verification_tokens` | account/subject, surface, token hash, expiry, revoked/used_at | Short-lived scoped secrets; no raw token logging |
| `organisations` | Name, administrative/contact details, status, timezone | Tenant root; may be informal club |
| `organisation_activities` | organisation_id, type, display name, status | Types livery, club, venue; multiple same-type instances approved F45; pricing/licensing details open |
| `locations` | organisation_id, name, structured address, timezone, status | Zero allowed for premises-free club; one maximum at initial onboarding |
| `activity_locations` | organisation_id, activity_id, location_id | Many-to-many; no cross-tenant pair |
| `facility_types` | Stable code, label, default capabilities | Reference list; extendable, not a fixed business package |
| `facilities` | organisation_id, location_id, type_id, name, capacity notice, access/booking rules, status | Individual resource; per-location setup; no individual rider slot inventory |
| `contacts` | organisation_id, name, email/phone, address as needed, status | No account required; no globally unique email/name |
| `contact_links` | organisation_id, contact_id, person_id, effective period, verification/provenance | Explicit link, at most one active canonical target per contact proposed |
| `invitations` | issuer, tenant, intended contact/scope, hashed token, expiry, status | Single-use; verify scope and recipient |
| `staff_assignments` | organisation_id, contact_id, title/duty, period, optional activity/location | Employment and volunteer status not permissions |
| `roles`, `permissions`, `role_permissions` | tenant or platform template, stable key, description | Configurable roles; privilege ceiling and change audit |
| `role_grants` | account/person, organisation, role, scope, period, grantor | Explicit valid scope; no cross-tenant grants; platform privileges separate |
| `visitor_status` / `visitor_status_history` | organisation_id, contact_id, approval/ban state, reason, actor, dates | Organisation-wide; enforce linked identity and reviewed duplicate matches; private reason |
| `plans`, `subscriptions`, `entitlements` | subscriber kind and ID via validated typed relation, feature/activity, validity, limit configuration | Platform billing separate; no destructive cascade on expiry; same-type/location pricing open |

Use explicit typed scope associations (or separate grant tables) rather than unverifiable arbitrary `scope_type/scope_id` where possible. Ensure a location grant points to a location of that same organisation. Scope derivation and delegation rules are in identity spec. No unregistered contact can perform authenticated actions until linked to an account.

## 6. Horses, livery and personal history

| Entity | Key attributes / references | Invariants |
|---|---|---|
| `horse_profiles` | Name and agreed identity attributes; optional identifiers, provenance | Private profile; no unique name or assumed globally trustworthy passport number |
| `horse_authorities` | horse_profile_id, person_id, authority kind, period, rights | Owner/care permissions explicit; multiple owners/loans confirmed; amendment/transfer/dispute authority open |
| `organisation_horses` | organisation_id, local horse details, status | Can exist before person activation |
| `horse_links` | organisation_id, local horse_id, horse_profile_id, period, verification | Controlled association, not global edit permission |
| `external_locations` | personal owner or organisation context, name/address, optional contact | Separate from owned locations; no subscription location count |
| `personal_horse_locations` | horse_profile_id, location reference or external/private designation, period, provenance | History; linked yard placement read from authorised residency, not independently contradictory state |
| `livery_customers` | organisation_id, contact_id, activity, relationship dates/status | Customer relationship, not a fixed location |
| `horse_residencies` | organisation_id, horse_id, location_id, period, state, reason | Physical presence independent of rental agreement; owner-owned horses valid |
| `stable_allocations` / `grazing_allocations` | residency_id, facility_id, dates/state | Same location/tenant; occupancy constraints; grass livery supported |
| `livery_packages` / `package_versions` | organisation, name, effective dates, included services, terms | DIY/Part/Full are editable templates, not fixed rules |
| `location_packages` | organisation_id, location_id, package_id, max capacity, availability | Per-location operational limit independent of stable count |
| `livery_agreements` | organisation_id, customer_id, residency_id, package/version, dates, agreed rate/frequency, status | May be absent for owner horses; weekly/monthly; historic terms preserved |
| `package_components`, `agreement_overrides` | version/agreement, catalogue item, allowance, inclusion, supply policy, rate | Effective dates and price snapshot; detailed rules open |
| `livery_enquiries` / `space_reservations` | contact, horse/request, location/package, requested dates, status | Proposed waiting list/approval lifecycle; no admission merely by online enquiry |
| `care_records`, `personal_diary` | subject horse, owner/tenant authority, type, time, notes, attachment refs | Private by default; shared care record fields require approved policy |

For a horse kept at a HorseLane yard, its confirmed local residency is operationally authoritative. A linked personal view derives location/history from that record, preserving authorised historical information. Personal non-HorseLane locations are entered independently. Resolve overlapping/temporary stays and transfer cases explicitly in livery spec; do not assume every competition overnight stay changes permanent home. No duplicate residency merely because a customer links an account. Proposed validation: location package capacity and physical allocation must both permit acceptance; include reserved arrivals and owner horses appropriately. Lock capacity/resource rows before checking overlapping periods. Exact grass/seasonal grazing and allocation algorithm open.

## 7. Facilities, reservations and events

| Entity | Key attributes / references | Invariants |
|---|---|---|
| `facility_rules`, `facility_rates` | facility, effective dates, access/approval policy, interval, rate | 30/60 minute private hire, internal-only possible, maximum capacity informational |
| `facility_bookings` | organisation, booker contact, requested dates, status, commercial reference | One responsible payer/booker; guest permitted |
| `facility_reservations` | organisation_id, facility_id, starts_at, ends_at, state, booking/hire/event/block source | One authoritative calendar; no overlapping blocking intervals |
| `hire_agreements` | operator organisation, hirer contact/external or verified organisation reference, dates, agreed total/currency | One negotiated charge can cover multiple facilities |
| `hire_reservations` | hire agreement and reservation references | Reserve selected facilities only; no duplicate event block for same hire |
| `external_venues` | organisation_id, name, address, optional contact details | Simple directory; not owned location, no calendar sharing initially |
| `events` | organiser organisation/activity, title, date/time, venue reference, visibility, state | Organiser distinct from venue; guest entries supported |
| `event_facilities` | event_id, internal facility reference or external free-text description, optional reservation link | Multiple rings allowed; external text such as Main Arena |
| `competition_classes` | event_id, number, name, discipline, schedule, event facility, fee, eligibility, entry limit | Class belongs to one event; detailed scoring open |
| `entries` | organiser, class, entrant/payer contact, rider/handler contact, local horse or captured entry details, price snapshot, status | Payer/rider/owner may differ; multiple classes per combination |
| `entry_orders` / `entry_order_lines` | organiser, payer, entries, pricing/payment reference | Proposed checkout grouping; do not count fee twice |
| `competition_results` | entry, status, placing, score/discipline fields, publication state, revision | Historical outcomes retained; scoring rules open |
| `club_memberships`, `teams`, `team_members` | activity, contact, period/status, team and event relationships | Premises not required; annual/monthly fee; team communications |

Internal facility reservations must reference the operator's tenant and facility. For a different HorseLane organiser, do not allow them to directly create another organisation's reservation by submitting its facility ID; the operator owns the hire/reservation. Initially external venue costs and free-text venue/ring are recorded manually; integrated cross-organisation calendar sharing is deferred. Events at own facilities can link existing reservation records. Where venue and organiser are same organisation, no fictitious self-invoice. Competition entries go to organiser, not venue by default. Public results need explicit publication and privacy rules (especially children), not auto-publication of contact data.

### 7.1 Reservation concurrency protocol (confirmed direction; detailed states pending)

In one InnoDB transaction: resolve authorisation; lock all requested facility rows in stable ID order (`SELECT ... FOR UPDATE`); recheck current rules, holds, maintenance and all active blocking reservations with `existing.start < requested.end AND existing.end > requested.start`; reject conflicts; create all reservation rows and group/booking references; commit. Every writer (guest, admin, event hire, maintenance, reschedule, cancellation and expiry) follows the same locking protocol. Use half-open intervals so adjacent bookings are allowed. Exclude expired holds consistently under the lock. No partial multi-facility reservation. Never hold DB locks while waiting on payment provider. Handle deadlocks with bounded safe retries. Confirm booking/payment only via approved state transition; payment arriving after hold expiry must not silently double-book. Detailed hold/approval/payment deadlines open. Index `(organisation_id, facility_id, starts_at, ends_at, state)` or equivalent after query analysis. Test actual concurrency, not just sequential availability.

## 8. Financial model — Level 2 operational bookkeeping

The proposed model distinguishes obligation, issued charge, settlement and reporting; no full accounting ledger. Use distinct tenant and personal authority, and separate platform subscription billing. Exact tax, numbering, reporting basis and reconciliation rules require finance specification.

| Entity | Key attributes / references | Invariants |
|---|---|---|
| `catalogue_items` | organisation, type product/service, name, unit, category, status | Configurable, no hardcoded hay/exercising inclusion |
| `catalogue_prices` | item, optional location/package/customer scope, effective period, rate/currency | Future change not retroactive |
| `supply_policies` | location, product/package, inclusion/allowance, compulsory/optional/external supply | Supply rule independent of charging rule |
| `recurring_charge_rules` | agreement/membership, interval, anchor, amount, advance/arrears, period | Weekly/monthly livery; annual/monthly club; exact pro-rata/run policy open |
| `charges` | tenant, customer, source kind/id via validated relation, service period, quantity/rate/total, status, idempotency key | Ad hoc or recurring; one charge for a given source/period; historical snapshot |
| `invoices`, `invoice_lines` | tenant, customer, numbering/snapshot, date/due, currency, line source, amounts, status | Draft editable; issued amounts/terms immutable, corrections via approved credits/adjustments |
| `payments` | tenant, payer/payee, method, amount/currency, paid_at, provider reference, state | Only cash, bank transfer, online; manual cash/bank; no card data |
| `payment_allocations` | payment, invoice/credit reference, amount | Partial/multiple payments; same currency/tenant; no over-allocation |
| `expenses`, `other_income` | tenant or personal authority, category, supplier, description, dates, amount, settlement reference | Miscellaneous expenses supported; receipt optional; independent of provider use |
| `financial_categories`, `financial_accounts` | owner scope, name/type/status | Proposed categories and petty cash/bank accounts; archived not destructive delete |
| `financial_allocations` | source line/expense, activity/location/event/facility/horse, allocation amount | Optional attribution/splits; totals reconcile; avoid multiplying transaction across reports |
| `provider_events` | provider, account/environment, event ID, verification/processing state | Unique per provider account/event; replay-safe; minimal payload retention |
| `personal_transaction_links` | person, authorised source payment/invoice, optional private category/allocation | Reference authoritative payment instead of double-entering; private notes stay private |

A payment settles a charge, not another independent income record. Use one reporting basis per report (cash received versus invoices issued, clearly labelled); do not sum both. Example £350 livery paid appears as yard receipt and authorised personal expenditure, not two receipts or two personal expenses. Preserve source identity and idempotency; personal user can record unrelated external expenses manually. Historic invoices retain supplier/customer details and amounts as issued. Refunds/credits are explicit reversals with provenance; do not delete or silently mutate settled payment. Lock payment and relevant invoice rows in deterministic order when allocating; check sums and currency before commit. Unique provider settlement reference prevents duplicate payments on multiple webhook event types. Amount/fee/net settlement distinction requires approved finance rules. Do not generate live billing or provider calls until payment and tax decisions are approved.

## 9. Shared services and privacy

| Entity | Key attributes / references | Invariants |
|---|---|---|
| `tasks`, `task_series`, `task_assignments`, `task_completions` | tenant, scope, horse/facility optional, schedule, assignee, completion | Proposed shared service; charge generated once for applicable completion |
| `calendar_items` or calendar projection | source reference, owner scope, time, visibility | Prefer projection of bookings/events/tasks; don't maintain duplicate authoritative times |
| `communication_groups`, `group_members`, `messages`, `deliveries` | tenant, recipient scope, channel, template, delivery state | No cross-tenant leak; unregistered email recipients supported; preferences/privacy rules open |
| `attachments` plus typed resource links | owner scope, storage key, MIME, checksum, size, publication/scan state | Authorise via linked resource; no raw public paths |
| `public_profiles`, `published_content` | tenant, stable slug, allowed fields, publish state | Only deliberately published content; unique slugs; no private join payload |
| `jobs`, `outbox_events` | scope, type, dedupe key, due/lease, attempts, status | Bounded idempotent CLI work; recover leases |
| `audit_events` | actor/surface, tenant/subject, action, target, time, request ID, safe change details | Restricted access; append-only operationally; no passwords/tokens/card data |
| `takeout_requests`, `closure_requests` | person/account, state, verification, archive reference, expiry | Available regardless subscription; authorised scope; no cascade delete |

Use typed FKs or narrow association tables for attachments, financial sources and event references; avoid unrestricted polymorphic references where they defeat referential integrity. Some conceptual entities may be views or consolidated tables rather than separate physical tables. Decide in module review. Audit entries are not a replacement for source record history. Define retention for audit logs, export archives, delivery records, tokens and backups before production.

## 10. Proposed implementation sequence and invariants

1. M0-A verifies local readiness and records approved direction; M0-B remains mandatory before hosted deployment but does not block authorised local M1. M1 creates migration infrastructure and isolated test fixtures only; no business schema freeze. M2 introduces approved accounts, organisations, contacts, locations, facilities and scoped-grant schema after dependent authority decisions.
2. Add onboarding and activity entitlements, contact invitations, link controls and personal view; prove role/tenant tests before data sharing.
3. Add horse profiles/local horses, authorities, residency, livery package/capacity and customer history.
4. Add catalogue/finance with exact amounts, immutable issued records and idempotency; manual methods first subject to finance spec.
5. Add facility calendars, visitor approval, guest bookings, events and entries with real concurrency tests; provider integration only after approval.
6. Extend club, care, tasks, communications, privacy and operator capabilities as detailed specs are approved. Privacy safeguards/Takeout must precede live data, not wait for step 6.

Mandatory invariant tests: no cross-tenant FK associations; no unscoped read/write/export; no duplicate claim or automatic merge; no active horse location change without approved transition; no over-capacity package allocation; owner-owned horse without rent; no overlapping blocking facility bookings; atomic multi-ring reservation; no double settlement or recurring charge; no float money; old invoice unchanged after rate edits; historical access after relationship ends; ban across locations; public guest entry without account; account closure without loss of lawful business records. Refer to master A01–A22 and identity ID-01–ID-16 for behavioural acceptance.

## 11. Decisions still open before DDL freeze

D03: claim/merge, shared/loan amendment and transfer authority, disputes, guardian verification and transition at 16. Multiple owners/loans and independent account age 16 are confirmed; under-16 guardian participation is supported. D04: multiple same-type instances approved F45; commercial subscription scope/counting/tiers remain open. D06/D07: residency/capacity, agreement and package version/allowance rules. D08/D09/D10: billing, actual VAT treatment/examples, exact delegated rounding boundaries, numbering, financial accounts/allocations and Stripe funds flow. VAT support is confirmed; Stripe is preferred. D11/D12: booking hold and cancellation state, access and price rules. D13: event/competition entry detail; discipline scoring and manual-results workflows deferred pending specialist review. D16/D20: retention, closure, continuity if organisation ceases service. Business naming, ID strategy, precision, indexes and state constraints remain review items. M1 now implements infrastructure-only migration history and disposable test fixtures; no business schema has been generated or executed.

## 12. Confirmed M0 scope and remaining physical-model choices

MariaDB 11.8 is the official engine (local 11.8.10 verified; hosted 11.8.9 reported); use `pdo_mysql` and InnoDB in development, integration, staging and production. Future migration targets RDS for MariaDB. Oracle MySQL compatibility is not a release requirement; select collation and exact patch from verified environments. Explicit tenancy, appropriate composite tenant foreign keys, tenant-local canonical linking, exact money, UTC/local dates and half-open intervals are confirmed. Specific ID types, DATETIME precision, link cardinality constraints and conceptual entity fields remain physical-model proposals.

**Confirmed (15 December 2026, owner response §5):** Support multiple owners and loan arrangements without duplicating a horse solely because it has multiple owners/keepers. Record effective dates, historical arrangements, agreement documents and descriptive work/cost responsibilities. No mandatory chore rotation, automated daily allocation calendar or automatic cost split is implied. Explicit access grants are required; sharing or loan status does not expose private financial/personal records. Authority to amend, transfer or terminate arrangements, joint approval and disputes remain open (D03/F19).

**Confirmed (15 December 2026, owner response §5):** Minimum age for independent HorseLane account access is 16. Under-16 riders/members may participate through a parent or authorised guardian operating on their behalf, including memberships, entries and payments; this is not a minimum club-membership or competition age. Keep rider, member, horse owner, account holder and payer distinct; no child account or fake shared login is required. Verification, consent, guardian disputes, visibility and transition to independent access at 16 remain open (D03/F20).

**Confirmed scope; delegated implementation default (D09/F21):** Support VAT within Level 2 bookkeeping for registered and non-registered organisations. Use configurable effective-dated tax codes/rates, inclusive/exclusive prices and distinct zero-rated/exempt/outside-scope treatment where needed. Do not charge VAT merely because the software supports it; preserve historical tax values. No tax-return/general-ledger feature is implied. Verify actual tax treatment, rates and legal invoice details before releasing billing.

The owner delegates reasonable rounding. The working proposal is decimal arithmetic, integer pence for posted totals, fixed-precision quantities/unit prices/rates/intermediates, and nearest-penny half-away-from-zero at defined line/tax boundaries. Sum recorded line totals consistently; do not round every intermediate step or alter issued documents. Exact boundaries and examples for VAT-inclusive prices, discounts, split allocations and credits must be documented/tested before billing. A compliant alternative remains possible after checking applicable rules. This delegation does not finalise a universal tax calculation algorithm. Numbering, billing anchors, pro-rata, automated runs and report basis remain open.

**Confirmed policy capability/template (D11/F22):** The organisation service provider defines its cancellation/refund policy. Offer an editable starting template: more than 48 hours' notice = 100% refund; 24–48 hours inclusive = 50%; less than 24 hours = 0%. This is not a compulsory platform-wide rule. Preserve the version disclosed and accepted at booking/entry; later edits must not reprice historical commitments. Organisation defaults with optional facility/event overrides are a recommended structure, not an approved precedence algorithm. Exact cutoff/time-zone implementation, payment timing, exceptions and administrator overrides remain open before implementation. Respect applicable consumer rights; audit cancellations/refunds without erasing history.

Competition scoring is deferred: no generic points engine, discipline algorithm or premature scoring schema. Classes/entries/results remain concepts; manual results workflow also needs review. Class entry capacity is a separate proposed policy from informational facility rider capacity.

M1 creates migration infrastructure and isolated fixtures only. M2 introduces relevant approved identity/organisation schema after dependent decisions; this catalogue is not permission to generate every table.

## 13. Approved M2 logical model and independence — F42–F47

The logical model in M2_DECISIONS.md §5 is owner-approved **as amended by §10**; physical DDL requires documented technical review. `accounts` has an immutable ID, UNIQUE(person_id), unique canonical login-email key, verified email/password/status/auth-version and age declaration metadata. No username, required organisation_id, required membership/entitlement or second admin-account row. Account email changes preserve identity and reverify uniqueness; tenant-local contact emails are not unique. Host-specific sessions and challenge records belong to account identity independently of tenants. Independent registration requires no tenant insert.

Approved organisation foundations: multiple activity instances of the same type; zero locations valid; typed activity/location associations and location-owned individual facilities with appropriate composite tenant FKs. Adding a location inserts no new activity/subscription automatically. Versioned role templates/assignment capability snapshots, explicit scopes, contact-link history/current-link enforcement, two-party invitations, synthetic activity entitlements, structured audit and narrowly scoped setup-operation idempotency follow M2 §§3/5. Do not materialise all future membership/finance/horse/booking tables. Staff access assignments are not club/customer memberships. No polymorphic unchecked scope IDs or wildcard rights to future modules.

For later personal horse work, owner-managed private/non-HorseLane locations must be person-owned, with no required organisation reference/subscription. Subsequent authorised yard association preserves existing horse identities and timelines and adds explicit links/relationships, not destructive merge or identity replacement. No horse schema/functionality in M2. Preserve historical links and restrict deletes; retention/closure is not silently implemented.

Every new table explicitly specifies ENGINE=InnoDB. Use the existing checksum/status/lock runner and scoped credentials; review MariaDB DDL implicit commits, tenant indexes/FKs, active-link uniqueness, claim/session/grant races and forward recovery before applying migrations. Logical-model approval is not evidence of applied schema or passing acceptance checks.

## M2 physical implementation record

Reviewed 0002_identity_foundation, 0003_account_challenges and 0004_organisation_foundation are now applied to dev/test: 24 tables including migration history, all explicitly InnoDB. Demo unchanged. Accounts, organisations and registration fixtures are zero after verification. No horse/finance/booking/commercial subscription schema. Current canonical link is the single FK-validated contacts.active_link_id pointer; contact_links retains provenance/history, not independent authority inferred from name/email. Query projections and command revalidation enforce account/tenant/location/capability boundaries. See M2_SCHEMA_REVIEW.md/M2_REVIEW.md for immutable checksums, executed race tests and non-transactional forward recovery. No automated destructive down migration or genuine-data retention implementation.

## M3 physical schema review — F50/F51

Implement additive 0005 for immutable horse identity registry with canonical aliases; separately scoped personal/tenant profile records (original IDs preserved), personal locations/stays, explicit expiring horse share/link invitations, location-owned packages/immutable price-service versions, confirmed residency periods and a single canonical primary-residency pointer. Composite owner/tenant FKs prevent cross-context child references; hashes only for codes, no global directory, linking never grants record access. Zero price valid; every organisation admission selects a package and consumes quota. One active primary pointer across personal and organisation placements; linking two already-resident identities is blocked until explicitly resolved. Do not auto-end another organisation's stay.

Explicit InnoDB throughout, restrictive deletes, unique request/idempotency keys, version checks on edits. Lock account(s) sorted → organisation where applicable → canonical horse roots sorted → context records/package → primary pointer; current permission, quota and identity rechecked in the same transaction. Personal operations never lock organisations. New M3 owner/location-manager capabilities are an explicit F51 scope extension with versioned template/snapshot migration; reader gets no implicit future-module rights. Scoped fake codes only; exact decimal-to-minor-unit parsing, no floating-point prices. DDL implicit commits require existing status/checksum/forward-repair rules, private dev snapshot before additive application and guarded test-only rehearsal. No destructive rollback, demo migration, DB-account/system change, real data or production claim. Review recorded before executing DDL; tests/results go in the M3 review rather than claiming approval is a pass.

## M3 refinement schema review — stable and registered names

Owner-approved refinement adds an optional registered name to each personal/organisation horse profile. Reviewed `0006_horse_registered_names.php` contains only two additive ALTER statements adding nullable VARCHAR(120) columns. Existing mandatory `name` remains the stable name (display/form wording), preserving every value, ID, FK, canonical link, residency and historical snapshot. No new table, engine change, backfill, destructive rename, global matching or shared/private permission expansion. Existing tables remain explicit-InnoDB from 0005. Validate both names server-side (stable required, registered optional, max 120), include registered names only in already authorised basic profiles and search only within actor/tenant/location-scoped datasets. Distinct contexts may retain their own labels; names are never proof of identity or grounds to link records.

Rehearse on the isolated test target before dev application; capture scoped dev pre-change evidence/backup first. MariaDB DDL may implicitly commit: retain failed/applying history, inspect partial ALTERs and forward-repair with review, never edit applied checksums or reset dev. Recovery normally retains nullable columns and reverts code; dropping columns containing new values requires separate destructive approval. Demo remains untouched. Execution/checks belong in M3_REVIEW.md, not inferred from this review.

## M4 additive schema review — F54

0007 adds nullable validated profile JSON and an optimistic profile revision to existing scoped persons, contacts, horses, organisations, activities, sites, facilities and independent locations. Existing IDs/names/login email/primary residency/package versions are untouched; structured names are not fabricated. Optional contact methods, addresses and emergency contacts are bounded typed collections in the owning profile, not new identities or grants. Providers and external venues are new explicit scoped records; private image metadata and value-free record audit events have restrictive scope/account FKs. Polymorphic media parents are resolved through a fixed allowlist and live resource/capability checks before every read/write; opaque IDs are not authority. All new tables and ALTER definitions specify InnoDB. No destructive down migration: revert code while retaining added data; inspect and forward-repair any DDL partial application, never edit applied checksums. Rehearse test first and take a protected dev backup before applying. No demo, account privilege or system changes.

0008 review: scoped existing-horse admission requests reference the current tenant customer, personal controller and optional chosen horse. A yard request exposes no personal horse before explicit owner choice/consent. Confirmation revalidates the live contact link, site permissions and existing M3 primary-home/quota transaction, creates only a tenant profile for the same canonical identity when absent, and retains the explicit association. No reservation or automatic departure. Restrictive FKs and InnoDB; additive forward recovery as above.

0009 review: additive consented horse-name snapshots on M4 arrival requests. Backfill only already-consented/confirmed requests; pending/withdrawn private records are not joined. Yard request labels and admission use explicit consent snapshots so a withdrawn request cannot reveal later private name edits. Original horse identities/profiles/history remain unchanged; explicit InnoDB and the same additive recovery procedure apply.

## M4 UAT refinement schema review — F55

Reviewed additive 0010 introduces explicit-InnoDB provider_categories and provider_category_links, restrictive provider/scope FKs, immutable membership references and global seeded/private scoped extensions. It maps known legacy aliases to seeded categories and preserves unknown full labels as scoped extensions; original JSON category text and all existing rows/uploads remain untouched. Blank legacy categories stay unclassified. Role filtering applies to new nominations; existing differently classified nominations are retained pending explicit review. No destructive down migration, privilege/service change or automatic cleanup. Rehearse test first, take a protected dev snapshot, then apply with the established scoped migration accounts. Recover by retaining added data/reverting code or reviewed forward repair after partial DDL. Live contact projections require no copying/backfill or person/horse ID changes: confirmed links and current capability/field allowlists govern each read; original snapshots remain historical.

Test rehearsal recovery: 0010 initially failed in the membership backfill because MariaDB mixed the ASCII scope/hash keys with a UTF-8 computed expression. Only its two newly created test tables existed (22 static categories, zero provider/member rows). Reviewed recovery removes those migration-owned disposable test tables and its failed history row, fixes explicit ASCII comparison collations, and rehearses a fresh catalogue. No previous migration checksum or development data is changed. The eventual dev/CI migration uses the corrected original definition before first application.

## M4 pass 2 presentation-compatible fields — F56

No DDL migration: existing profile JSON stores structured names and the existing ueln identifier. Emergency entries use the shared controlled relationship and optional relationship_description for Other. Historical free text is projected into Other plus the original description for editing; no bulk rewrite or inferred relationship/name split. Contact methods retain internal inferred type and existing primary metadata while exposing Label/Value. Person/customer IDs and active link pointers are never reassigned by these forms; historical snapshots and uploaded media remain unchanged.

## M5 reviewed additive schema — 0011/0012

M5_HORSE_CARE.md governs the approved common care model. 0011 adds explicit-InnoDB care_records (category-specific JSON, exact integer-pence informational cost, optional provider/case/appointment), care_cases, care_due, care_documents (original opaque storage metadata), care_appointments/manual events, per-horse care_participants, bounded organisation/person historical access receipts, care_shifts, notification preferences/outcomes and value-free care_audit. 0012 adds private immutable pre-amendment care_revisions. Existing horse_shares gain care-read/record flags defaulting off; no old consent is widened. Existing identities/grants/prices/residencies/media and prior migration checksums remain.

One appointment participant locks and resolves to at most one completed care record; unrelated due items are never resolved by category similarity. Due dates are entered explicitly, distinct from arranged appointment times. Scoped FKs, unique outcomes, optimistic revisions and canonical-alias traversal protect history and concurrency. Costs create no financial posting. Responsible arranger and payer are independent descriptive values; no customer account or yard liability is inferred. Original document revisions remain privately retrievable under current and historical visibility checks.

Test rehearsal passed before dev execution. Pre-0011 snapshot: 44 tables, SHA256 b37460832ff464fee424c057f7bb213e306ede8954267a2f29631ec6e679ce59; 1,014 original rows unchanged. Pre-0012 snapshot: 56 tables, SHA256 d86239069efcf9f2d19301b6bec6ab6b2a25cf719d87bd243445a7ecaedea770; 1,015 original rows unchanged. Detailed final evidence belongs in M5_REVIEW.md. Recover additively by retaining data/reverting code or reviewed forward repair; no destructive automatic down/restore or system privileges change.

## Reviewed M6 schema — 0013–0015 (F60)

0013 adds hire_policies (First Time Customers, 24 hours, unpublished for existing/new organisations), per-facility hire/publication settings, compact recurring rules, verified organisation-scoped guest/contact channels, expiring hashed challenges/sessions, Directory contact approval/ban/internal-access extensions, bookings with immutable quoted slot/terms/contact snapshots, multi-facility blocks and private audit history. It extends the existing notification queue source constraint and guest/essential/deduplication fields. 0014 adds bounded person access receipts for bookings authorised through an explicit current contact link; after withdrawal these are read-only and do not expose later records or confer management/internal-hire rights. 0015 adds scoped guest optional-email preferences without creating accounts.

All new tables explicitly use InnoDB. Facility/location/contact references are validated against the tenant on every command; composite tenant FKs reinforce the resource boundary. No person/account/horse merge or email/name matching grants record access. Guests use Directory contacts, never duplicate accounts. Verified booking-account/guest channels enforce bans across entry routes; an unverified/shared tenant-contact email alone is not identity proof or a ban match. Current customer details use the existing authorised projection; historical booking snapshots remain labelled historical. Current maximum riders comes from the existing facility profile and remains informational.

No destructive down/reset: retain added rows/history when reverting application code; review any forward repair or restore separately. Protected pre-migration snapshots and original-row comparisons are recorded in M6_REVIEW.md. Existing facility/person/horse/calendar/media and financial histories are not rewritten or repriced.

## M6.5 personal diary — F62

Additive migration 0016_personal_horse_diary introduces horse_diary_entries (author account, original personal horse/canonical identity FK, historical name, authored UTC and local timestamp/timezone, text, two integer scores, exact activity, operation uniqueness, revision and soft-removal) and metadata-only horse_diary_audit. No tenancy/horse record is copied or transferred; every query scopes author through a valid my session. Existing tables/rows unchanged.

## Booking approval default amendment — F66

Migration 0017 changes only hire_policies.approval’s default to none. Existing stored choices are untouched; lazy policy creation explicitly selects none. The primary owner-UAT venue is separately configured to None through the normal audited policy service. No booking, guest verification or preference schema changes.

## Reviewed M7 additive schema — 0018–0021 (F68)

0018 extends the activity constraint with instructor and adds club membership types/dated snapshotted periods, guardian/member account references, teams/history/attendance, teaching instructors/rules/blocks, common organised events/items, atomic orders/entries, messages/recipient references and protected audit. 0019 provides an explicit account-to-booking-contact reference without customer profile-sharing authority. 0020 adds bounded per-entry historical access receipts and an optional local hirer contact. 0021 adds optimistic instructor-block revisions. Every new table explicitly uses InnoDB; composite tenant FKs reinforce service checks. Existing migration files/data are unchanged. Fees/terms and event-scoped horse/rider names are immutable snapshots except explicit audited amendments; no financial ledger or payment state is created.

Test rehearsal preceded dev execution. Protected pre-migration snapshot: 72 tables, SHA256 28b6193545abfae86147e50a9f1b16a59848b26643d4fde74ed9908a011e9847; all 1,937 original rows compared unchanged after 0018–0021. No destructive down/reset; preserve additive history or review a forward repair. Detailed current verification and limitations belong in M7_REVIEW.md.

### M7 ordinary-lesson reservation amendment — 0022

Private lesson availability is an offer, not a whole-horizon facility block. 0022 adds event_items.reservation_block_id and hire_blocks.participation_order_id. A generated block must retain an originating order or a real creating account; nullable created_by represents an accountless guest without falsely attributing the action to an operator. Existing operator blocks retain their original account provenance. Composite tenant/source FKs reinforce the service proof. M6 hire, event hires and booked lesson intervals share the same organisation mutex and conflict predicate. Expiry/withdrawal releases only an empty lesson's generated block; clinic/event parent hires remain independent. Generated blocks are managed through their originating booking, not editable through the generic block form.

Protected pre-0022 snapshot: 90 tables, SHA256 8872f2e41bc964f0e216a32322cf1c42269a192fb2cacd53841a9f766879905f; all 2,226 existing rows compared unchanged. Reviewed rollback remains additive retention/forward repair, never an automatic destructive down.

## Organisation workspace metadata — F69 / migration 0023

account_workspace_preferences stores one nullable last_organisation_id per account, revalidated before use; it grants nothing. account_creation_entitlements stores a development-only organisation_limit override per account. Existing created_by provenance supplies creation usage, independent of staff/member associations. Both tables explicitly use InnoDB; no business/history rows are rewritten. Recovery retains these additive metadata tables while reverting application code or applying a forward repair, rather than destructive down/reset.

## M7 show metadata and lookup references — F70

0024 adds business_lookup_values with immutable composite identifiers, retirement/revisions, and class-type/discipline FKs; show is_published and operational_status are separate from visibility and the compatible runtime status. Classes gain nullable type code, judge name and jump height in cm. Existing timing/facility IDs and historical entry fee/terms snapshots remain unchanged. 0025 conservatively leaves legacy cancelled shows unadvertised where earlier publication cannot be established, without changing their status/entries/history. It follows the already-rehearsed immutable 0024 checksum; no migration-history rewriting or database reset.

Club contact fields reuse contacts.profile_json, existing telephone methods and address fields, with profile revision checks. No parallel member-person/address database is created. Inline entry review creates no contact; final confirmation creates one local contact atomically and an idempotent retry reuses the order.

## M7.5 account appearance preference

Migration 0026 additively adds nullable theme_key VARCHAR(20) to account_workspace_preferences using InnoDB. This is per immutable account_id, independent of person, organisation, role, subscription and portal session. Preserve last_organisation_id on theme writes and theme_key on organisation switching. Allowed application keys: original, meadow, saddle, pine, oak-gold. NULL/unknown stored values resolve to oak-gold; submitted unknown values are rejected. No data conversion, new horse/profile fields, duplicate accounts or destructive down migration. Retain the additive column during code rollback.
