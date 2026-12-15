# HorseLane — Organisation management

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D03, D04, D06, D17, D20 (master decision register).

## 1. Confirmed scope
`app.horselane.co.uk` is the single organisation portal. An organisation has one or more business activities (livery, riding club, venue), zero or more locations, and people with scoped responsibilities. A club can operate without premises. A yard and venue can be the same physical operation; facilities are not duplicated by activity. Each business type attracts a subscription; exact same-type unit rules and location bands remain open. Do not force a venue subscription merely because a yard owns a school.

## 2. Proposed records and validation
| Record | Essential information and rules |
|---|---|
| Organisation | Stable ID, display name, administrative contact, optional legal/trading name, billing contact, time zone, status; unique public slug separately |
| Activity | Organisation, type, display name, state and entitlement; no independent duplicate contact directory |
| Location | Organisation, name, address, postcode, optional directions, active dates; distinct from external venue address book |
| Activity/location association | Which activities operate at a location; no location required for a club |
| Facility | Location, type, name, status; created once, shared by eligible activities |
| Contact | Tenant-scoped name and appropriate contact information; optional verified person link; separate relationships |
| Staff assignment | Contact, role, scope, start/end, optional account link; no assumption of employment |

Mandatory fields should be minimal; avoid collecting company numbers or legal information unless needed. All relationships must have same-organisation constraints. Stable IDs are never reused. Use archive/end dates for historically referenced records. Address changes should not rewrite issued invoices or old event confirmations.

## 3. Onboarding workflow
Confirmed sequence: create/sign in; create organisation; choose initial activity; add at most one location if relevant; configure facilities for that location; configure subscription; enter portal. Proposed: save an incomplete draft after each step, resume without duplicate records; verify account before granting owner rights; allow staff invitations later. Show location step as optional for premises-free club; do not require a fictitious address. Initial facility screen shows type and quantity (e.g. indoor arena 1, outdoor school 2, horse shower 2). Confirm creates individual records once, with editable names. Prevent duplicate generation on refresh/retry. The final step explains activation and any missing configuration; never silently grant paid access.

## 4. Daily administration
Organisation selector lists only authorised organisations. Within one organisation offer an all-locations view and a location filter, persist preference without treating it as authority. Show activities according to entitlements and grants. Location detail contains facilities, resident horses, livery customers derived from horse residency/agreements, reservations and assigned staff. A customer with horses at two locations appears in both relevant views but has one tenant contact. Adding a second location launches the same per-location setup component; editing quantities must not delete occupied or historically referenced facilities. Provide explicit archive and add actions.

Proposed screens: organisation overview, settings, activities, locations list/detail, facility setup, people directory, staff assignments, invitations, subscriptions, public profile. Contact detail separates current/historical livery, membership, visits, entries and staff roles. Do not mix occasional visitors into active livery lists. Search is tenant-scoped; no global directory of private contacts.

## 5. People and authority
Owner/admin can invite other people and assign scoped role templates. Job title is a description, not automatic permissions. Support volunteers, committee members, contractors and employees. A treasurer can access approved finance scope but not automatically change competition results; a groom sees assigned horses/tasks, not general accounts. Staff without login can appear on operational records. End assignment revokes current authority immediately without deleting work history. Propose a safeguard against removing the last authorised owner. Transfer of ownership requires explicit verification and audit; do not implement an unreviewed recovery bypass.

## 6. Lifecycle and dependencies
Location or activity closure must identify future reservations, resident horses, agreements, tasks and unsettled obligations; do not cascade-delete. Proposed: require resolution or explicit archive plan before closure. An ended subscription is not organisation deletion. Historical personal access is independent of the organisation's current subscription; exact cessation service remains D20. Facility management delegates to FACILITIES_AND_BOOKINGS; residency to LIVERY_MANAGEMENT; commercial changes to SUBSCRIPTIONS; staff operations to TASKS_AND_CALENDAR. Use shared person linking and authorisation, not local password systems.

## 7. Acceptance criteria
- OM-01: create a club with zero locations, then add a hired external venue without creating an operational location.
- OM-02: create a yard with two outdoor schools; repeat submission does not create four.
- OM-03: add second location with separate facilities; existing location remains unchanged.
- OM-04: one contact with horses at two sites appears correctly in each, once in organisation directory.
- OM-05: venue and livery activities share a ring and its reservation calendar.
- OM-06: staff scoped to site A cannot edit site B using URL or request manipulation.
- OM-07: end staff role and preserve completed work/audit; archived facility retains historical bookings.
- OM-08: a person with two unrelated organisations sees only selected tenant data, with server-side enforcement.

## 8. Review gates
Activity instance/subscription cardinality, mandatory organisation fields, transfer/recovery workflow, custom role capabilities, exact archive and cessation policies. No payroll/HR suite, franchise model or corporate hierarchy beyond the agreed organisation model initially.

## 9. Confirmed M0 foundation and commercial boundary

Explicit shared-schema tenancy, tenant-scoped repositories and appropriate composite foreign keys are approved. Contacts remain tenant-local with explicit authorised canonical links; job titles and subscriptions are not authority. Relevant business schema/onboarding starts in M2, not M1.

Subscriptions are required, but prices, thresholds, packages and discounts do not block M1. Same-type activity cardinality, shared-location counting and expiry/downgrade policy remain open. Organisation service providers control booking/entry cancellation/refund policies using the editable template in FACILITIES_AND_BOOKINGS.md; optional overrides and exact precedence remain a recommendation.
