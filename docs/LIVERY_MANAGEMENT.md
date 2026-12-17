# HorseLane — Livery management

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D03, D06, D07, D08, D15, D19 (master decision register).

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Confirmed scope
A yard manages resident horses, their owners/customers, location-specific packages, commercial arrangements and capacity. A horse has its own location independent of its owner; an owner may use multiple locations and organisations. Owner-owned horses can reside without commercial livery. Customers may never register; approved linking makes subsequent personal activation straightforward. Packages are customisable: DIY, Part and Full are suggested names only, with no fixed inclusions. Weekly/monthly billing. Public advertising and guest enquiries; some facilities internal only.

## 2. Proposed records
| Record | Purpose |
|---|---|
| Resident horse | Tenant horse reference, location, residency start/end, responsible contact, status |
| Stable / grazing allocation | Resource, horse, time period, occupancy; separate from commercial package |
| Package | Name, description, active status, location-specific availability and max spaces |
| Package version | Price/frequency, inclusions, allowances, facility access and supply policies, effective date |
| Livery agreement | Customer/payer, horse, location, package version, agreed terms/dates, optional overrides |
| Enquiry / reservation | Prospective contact, horse, requested location/package and start date, lifecycle |
| Care instruction / service record | Scoped instructions, requested/delivered service, actor, time, charge reference |

Do not make owner location the source of horse placement. Use tenant records linked to verified personal horse authority via IDENTITY_AND_PERMISSIONS. Preserve historical residency, stable allocation and commercial periods separately. One contact can have multiple horse agreements; a location transfer changes the horse placement, not the owner identity. No assumed commercial agreement merely from residency.

## 3. Capacity and resources
Confirmed maximum package capacity per location independent of physical stable count. Example: 10 stables, 8 DIY spaces and 2 Full; if 6 DIY and 2 Full occupied, 2 DIY spaces available, no Full spaces. Proposed calculation considers occupied and reserved package places and relevant physical resources (stable, grazing), owner-owned horses, out-of-service stables and future arrivals/departures. Grass livery may not require stable. Do not require total configured package maxima to equal stable count without policy review: some packages share resources or don't need stables. Actual placement must satisfy all applicable constraints. Proposed transactional locking of location/package and resource records in consistent order; recheck effective period occupancy and constraints at reservation and acceptance. For example, a private horse occupying a vacant stable may reduce physical availability even if package quota remains. Exact resource/capacity policy and reservation horizon are D06. Display distinct counts and explain which constraint prevents placement.

## 4. Admission and departure
Proposed lifecycle: enquiry → under review → waitlisted or accepted → reserved → active → notice given → ended. Rejection/cancellation allowed before active; retain audit and appropriate history. Public enquiry is not a purchase or binding allocation. Admin selects/creates customer and horse or links verified existing records, confirms suitability, location, package, intended start, agreement terms and price, checks capacity, reserves/activates. Owner joining a new HorseLane organisation must use invitation/approval before choosing its available location. A requested placement must not create charges or confirm residence without yard approval. For non-HorseLane yard/private keeping, record personal location separately.

Moving horse within tenant: close old placement and open new placement transactionally after capacity/terms check; preserve past records; do not duplicate horse/contact. Moving to another organisation: separate new approved relationship, no shared admin access to old tenant. End agreement/residency at actual effective date; future tasks/rent stop per approved billing terms, final charges remain payable. Owner can still see authorised historic invoices and records without full My Horse. Returning later creates a fresh period.

## 5. Packages, supplies and services
Catalogue is shared, package defines included products/services; per-location capacity and price; individual agreement overrides proposed. Support included hay, separate charges, compulsory yard supply or customer-sourced independently. Example Full includes feeding and turnout but not exercising at site A, exercising included at B. Quantity allowances, excess charge, period reset, unused allowance and price changes need review. Use package/version applicable to service date and agreed overrides, not latest catalogue. Do not retroactively reprice issued invoices. Staff completion may generate pending charge once if not included. Customer service request is proposed and needs approval/price confirmation before fulfilment.

## 6. Proposed daily operations
Yard overview shows resident horses, occupancy, package availability, arrivals/departures, tasks, booking/approval exceptions and charges (permission-dependent). Location horse list, individual horse card, stable and grazing map/list, package editor, livery agreement editor, enquiries, notices and service log. Staff mobile Today view for feed, turnout, bring-in, muck out, rugs, exercising and holding for farrier. Care instructions and medication entries require appropriate authority, version history and audit; no veterinary guidance generated by app. Seasonal grazing, rota, holiday cover, stock control and maintenance are not confirmed detailed scope. Define with yard operators before implementation; stock control not required just to record hay sold.

## 7. Acceptance criteria
- LV-01: ten stable example enforces Full quota despite vacant physical stables; DIY availability correct.
- LV-02: owner-owned horse occupies resource but no rent/self-invoice.
- LV-03: owner with horses at sites A/B and unrelated organisation views all authorised records; yard sees only its own.
- LV-04: package inclusions and compulsory hay rules differ at locations; prices historical.
- LV-05: competing placement requests cannot overbook approved quota/physical resource once rules settled.
- LV-06: owner selects new yard only after approved relationship; private location supported.
- LV-07: move/leave/rejoin retains historic agreements, payments and locations; no new horse duplicate.
- LV-08: unregistered customer admitted and billed; later claims records without re-entry or automatic merge.
- LV-09: public listing does not guarantee acceptance; internal-only facilities remain restricted.
- LV-10: completed included service creates no fee; chargeable service creates one pending fee (proposed).

## 8. Gates
Approve agreement/notice/acceptance and waitlist workflow, physical/grazing resource constraints, package version/allowance and override semantics, billing dates/pro-rata, stable allocation policy, daily care/task scope and permissions. Do not implement veterinary prescribing, payroll or stock inventory as implied requirements.

## 9. Confirmed shared ownership and loans

**Confirmed (15 December 2026, owner response §5):** Support multiple owners and loan arrangements without duplicating a horse solely because it has multiple owners/keepers. Record effective dates, historical arrangements, agreement documents and descriptive work/cost responsibilities. No mandatory chore rotation, automated daily allocation calendar or automatic cost split is implied. Explicit access grants are required; sharing or loan status does not expose private financial/personal records. Authority to amend, transfer or terminate arrangements, joint approval and disputes remain open (D03/F19).

Responsible payer, operational keeper, horse ownership and residency remain distinct. No loan/co-ownership daily rota or automatic cost allocation is required. Admission/capacity and package terms remain D06/D07 decisions; LV-10 depends on approval of completed-service charging.

## 10. Standalone personal and later livery association — F44/F45

A horse owner can register and use personal My Horse without any livery/organisation affiliation, recording private or non-HorseLane yard locations without organisation accounts/subscriptions. Later joining a registered yard is an optional authorised relationship: preserve existing horse identity, personal location/history and lawful customer history on joining/leaving. An owner-entered private yard location does not prove tenancy, capacity, billable residency or staff access. Actual residency/package/horse-authority work stays in later milestones, not M2 identity. Adding an organisation location creates no new activity/subscription automatically; facilities stay location-owned.

## M3 approved/implemented local scope — F50/F51

Immediate admissions/departures and atomic same-organisation transfers/explicit term amendments are approved for organisation owners and managers at their permitted locations; transfers require both source and destination authority. Preserve history and one canonical current primary residency. Cross-organisation moves require each separate authorised association and explicit prior departure; never terminate another yard's residency or obligations automatically.

All confirmed yard admissions select a configurable location package, including legitimate zero-cost packages for yard-owned/non-paying residents. These horses consume package quota and appear in occupancy exactly like paying residents; no noncommercial quota bypass. Physical stable/grazing enforcement, future reservations/waitlists and resource scheduling remain deferred. Packages have immutable GBP price/frequency/inclusion versions and separately configured location quota. Weekly/monthly and zero prices are valid; current arrangements retain their selected version/price/frequency/services until explicitly amended. No invoices, pro-rating, financial allocations, actual charges or contract settlement. Customers without accounts remain valid local records. Owner corrections affect local contact/horse profiles, not canonical account identity or past residency/name/term snapshots. See M3_REVIEW.md for execution/recovery/manual gaps rather than treating all later-module acceptance scenarios as passed.

## M3 fundamentals-first usability refinement

Stable name is mandatory and the primary horse display/search name; registered name is optional. Existing names/IDs/history survive the additive migration. Both names appear on the shared photograph-led horse card when authorised, with customer/keeper and location context; search/filter remains tenant/location scoped. A customer may have no HorseLane account. Customer detail is the starting point for editing, adding a horse and optional account invitation/confirmation; the latter cannot grant staff access.

Horse detail starts arrival, move/change of livery and departure for the selected horse. A single scoped package choice identifies the destination location on a same-organisation move; permissions, explicit new-term agreement and transactional quota checks still apply. Departure retains a purposeful final submission, frees quota and keeps history/obligations. Keep one confirmed current home and never end another organisation's stay silently. Agreed package versions/prices/frequency/inclusions remain fixed until explicitly amended; zero-cost residents still count fully. Owner-to-yard horse connections are secondary contextual actions: recipient consent and yard confirmation remain distinct, without duplicate horse creation or private-data access. Shared UK date/time/GBP and form/checkbox standards are binding. Care/health remains an upcoming specification discussion, not M3 implementation.

**Disposition, 17 December 2026 (F53):** M3 is now owner-accepted following owner-reported focused UAT; earlier acceptance holds in this document are historical. Next core-record/admission improvements are proposals for review in DEVELOPMENT_ROADMAP.md, not implementation authority. Preserve all outstanding safeguards and scope limits.

## M4 core record management — F54

Apply M4_CORE_RECORDS.md to existing tenant horses, Directory/customers, separate declared owner/carer/payer responsibilities, profiles/emergency contacts, operated sites/facilities and scoped providers. Existing customer fields appear only for the selected create path. Existing personal horses can enter via an owner-initiated or yard-initiated request; owner chooses/consents before yard confirmation selects site/package and atomically rechecks one current primary home and quota. No automatic departure, duplicate horse identity, contract termination or change to historical agreed package versions. Zero-price residents remain valid and consume quota. Physical allocation and operational finance move to their later roadmap gates.

## F55 current operations refinement

Customers is the single shared Directory entry. Active authorised registered-customer relationships use bounded live contact/emergency and basic eligible-horse identification, not manually updated snapshots; non-user customer records remain tenant-maintainable. Staff/site/horse/contact authority is checked on every projection/action. Owner collections default to all permitted locations with filters, while admissions/arrivals and other site operations still select/revalidate a site. Existing confirmed consent, one primary residency, immutable package agreements, quota and historical records are unchanged.

## M4 current customer and emergency presentation — F56

Editing an existing customer retains its tenant-local person/record context, with no unrelated customer selector or person reassignment. Current authorised registered-customer personal details are visible read-only in both view/edit, maintained by the customer; organisation metadata and intentional billing/responsibility nominations remain separate. Non-account contacts remain locally editable. Horse details show the authorised nominated vet and ordinary/emergency telephones prominently; relationship forms use the shared UI_Design.md F56 emergency/NOK lookup. Responsive organisation logos stay secondary to platform identity.

## Approved M5 operational care — F57

M5_HORSE_CARE.md authorises local care/history/documents, owner-first arrangement/payment descriptions, yard due/overdue overview, shared appointments/calendar/reminders and simple scoped staff shifts. Accountless customers/horses remain manageable; current contact/emergency authority uses M4 live projections. A yard's visibility, residency or package does not assign work/payment liability. Former yards retain authorised operational history without new private care/contact/calendar access. Daily yard duties, physical-resource allocation and clinical/financial automation remain deferred.
