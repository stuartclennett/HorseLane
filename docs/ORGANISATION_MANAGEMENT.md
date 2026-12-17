# HorseLane — Organisation management

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D03, D04, D06, D17, D20 (master decision register).

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Confirmed scope
`app.horselane.co.uk` is the single organisation portal. An organisation has one or more business activities (livery, riding club, venue), zero or more locations, and people with scoped responsibilities. A club can operate without premises. A yard and venue can be the same physical operation; facilities are not duplicated by activity. Each business type attracts a subscription; multiple same-type activity instances are approved (F45); their commercial charges and location bands remain open. Adding a location creates no activity/subscription automatically. Do not force a venue subscription merely because a yard owns a school.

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
Multiple same-type activity cardinality and minimal M2 fields/capabilities are approved (F45/§10). Commercial subscription counting, ownership transfer/recovery, custom roles, advanced delegation and exact archive/cessation policies remain deferred/open. No payroll/HR suite, franchise model or corporate hierarchy beyond the agreed organisation model initially.

## 9. Confirmed M0 foundation and commercial boundary

Explicit shared-schema tenancy, tenant-scoped repositories and appropriate composite foreign keys are approved. Contacts remain tenant-local with explicit authorised canonical links; job titles and subscriptions are not authority. Relevant business schema/onboarding starts in M2, not M1.

Subscriptions are required, but prices, thresholds, packages and discounts do not block M1. Multiple same-type activity instances are approved; commercial charging/shared-location counting and expiry/downgrade policy remain open. Organisation service providers control booking/entry cancellation/refund policies using the editable template in FACILITIES_AND_BOOKINGS.md; optional overrides and exact precedence remain a recommendation.

## 10. Approved M2 organisation slice — F42–F47

Approved E04–E06 in M2_DECISIONS.md supersede earlier proposed/open authority and same-type-cardinality wording. A verified active account can create a draft organisation with its initial owner grant atomically; this is not proof of legal ownership. Registration and standalone personal access do not require organisation creation. Invitations are optional associations, not the registration gateway. Multiple instances of livery/club/venue activity types are allowed. Adding a location automatically creates **neither an activity nor a subscription**. Facilities belong once to a location; eligible activities may share that location/facility without duplication. Prices, same-type charging and shared-location counting are still unapproved.

The owner approved the minimal versioned capability matrix and frozen assignment sets (M2 E04), owner-only staff delegation, organisation/location scopes, current-authority checks, immediate revocation and last-owner protection. No custom-role UI, co-owner creation, ownership transfer/recovery, advanced delegation or platform privileges in this slice. Contacts may remain unregistered; claims require the approved two-party consent/confirmation transaction. Location-only managers do not automatically get organisation-wide private contact access.

Onboarding saves explicit drafts, allows a premises-free club with zero locations, and creates at most one initial location. Facility quantities expand retry-safely once with bounded inputs; adding a second site is an explicit operation preserving the first. M2 uses synthetic activity-scoped entitlements, separates draft setup from operational readiness and never fabricates paid activation/trials/publication. Commercial onboarding remains incomplete until terms/providers are approved. No automatic archive cascade or destructive ownership workaround.

Extend OM-03 to assert that adding a site creates no activity/subscription. Extend OM-08 to cover one email-based account across organisations plus independent personal use without any organisation. Existing horse/booking portions of OM-04/05/07 remain later milestones, not M2 passes.

## M4 core record management — F54

Approved M4_CORE_RECORDS.md extends the existing organisation, activity, site, facility and tenant Directory records rather than adding parallel people/business directories. Multiple labelled methods/addresses/emergency contacts, optional company/VAT details, scoped private processed photos/logos, descriptive staff titles and provider nominations do not create privileges, public publishing, subscriptions or new activities. External venues remain distinct from operated locations and personal independent locations. Historical milestones retain their original context; current finance is resequenced to M5.

## F55 shared navigation and contact model

Organisation setup consolidates the profile/logo and existing configuration entry points; Customers reuses the Directory without duplicate sidebar entries. Registered customer details are approved live projections with current capability/link checks; organisations edit only local customer metadata, while independent non-user contacts remain maintainable. Provider categories are controlled, multi-valued and extensible within private scope; personal emergency/NOK and provider/location/facility photo controls are removed without deleting existing data. Default owner all-location collections do not broaden staff permissions.
