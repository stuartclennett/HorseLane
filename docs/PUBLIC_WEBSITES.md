# HorseLane — Public organisation websites and guest services

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D02, D03, D10, D11, D13, D16, D17, D19 (master decision register).

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Confirmed scope
Each subscribing organisation can publish a public website presence to advertise services, livery packages/vacancies and events; receive bookings and entries without required account, including non-livery visitors. Limited organisation branding agreed. Can coexist with existing website. Corporate marketing site independently hostable; transactional public surfaces must not grant marketing server access to operational database. `book.horselane.co.uk` proposed only, final hostname/path D02. Guest participation first, optional secure account linking later.

## 2. Proposed publishing model
Organisation profile: unique stable slug, public name, description, logo, cover/facility images, contact/directions, selected sections, accent colour validated for contrast, publication state. Location/facility/offer/event published through allowlisted fields only. Public page template responsive Bootstrap Country Estate base; organisation custom logo/images/accent, no custom HTML/JS/CSS or arbitrary themes. Draft/preview/publish/unpublish controlled by authorised staff. Slug changes require redirect policy; never recycle old slug to unrelated tenant without review. Public projection must exclude private contacts, internal notes, unpublished facilities, pricing for restricted groups, staff-only details and private addresses. Do not expose raw storage paths; approved public derivatives and documents only.

## 3. Page inventory
Proposed organisation home, locations/directions, livery offers/enquiry, facilities/hire, event list/detail/classes/entry, published results, contact/rules. Public link shareable on social media or existing website. Livery vacancies only from authorised availability calculation and publication settings; enquiries do not reserve automatically. Facility page shows capacity rule, hours/price/availability and booking terms without identities of other bookers. Event page shows organiser, venue, area descriptions, eligibility/fees/window and explicit publication state. Public visibility separate from eligibility; unlisted/restricted modes proposed. Membership applications and wider public directory proposed, not required initial launch. Public pages may be indexed only according to policy; secure management links never indexed.

## 4. Guest flows
Guest facility booking: choose public facility and slot, supply minimum verified contact data, accept terms, first-time approval, applicable payment/confirmation. Guest competition entry: select classes and horse/rider/handler/payer details, eligibility/ban check, terms, payment, confirmation. Guest livery enquiry: requested package/location and contact, submit for admin review. No forced registration, password or paid plan. Optional sign-in prepopulates authorised data; do not expose another contact on typed email. Confirmation email/secure link scoped to own booking/order; reissue via verified channel. Cancellation or changes only per approved terms. No raw card details; provider hosted flow. For cash/bank, show accurate pending/manual settlement and confirmation conditions. Account activation links authorised records only through approved proof.

## 5. Security and reliability
Public endpoints deny private access by default and rate-limit requests, search, uploads and email triggers. CSRF/origin checks for state changes, server-side revalidation of tenant, eligibility, ban, availability and price. Anti-abuse controls must preserve accessibility. Transactional hold/entry state consistent with finance and facility engine; do not rely on cached price/availability. Cache only explicitly public content; never shared-cache private tokens/status. Secure links high entropy, expiring, stored safely and scoped; redact from logs/referrer. Avoid exposing contact existence or internal ban reason. Public image validation and document permissions; no arbitrary embeds/scripts. Separate staff admin session from public operations. Privacy notices and terms version evidence; consent/retention policies open. Do not assume guest identity matching solves deliberate evasion.

## 6. Screens and acceptance
Organisation public profile editor, preview/publish controls, public offers/events/facilities settings; guest responsive forms, confirmation/pending/error and management views. Use approved UI components; guest terms/price/approval clear before submission.
- PW-01: unregistered outsider books public livery school after required approval, no customer membership created.
- PW-02: internal-only facility inaccessible by public URL/API and not listed.
- PW-03: guest enters open competition without subscription; fees routed to organiser.
- PW-04: public profile with custom logo/accent meets contrast and cannot inject script.
- PW-05: publishing exposes only allowlisted fields; unpublished event/notes/contacts absent from public payload.
- PW-06: secure management link does not allow enumeration, access to other orders or expired token reuse.
- PW-07: stale displayed slot/price revalidated; conflict explained without double booking.
- PW-08: public livery enquiry does not create agreement or take rent; approved guest can later link authorised records.

## 7. Gates and deferred
Choose hostname/slug policy, required content and accessibility constraints, guest proof, cancellation and approval/hold rules, terms and privacy, publication of minors/results, directory discovery and organisation cessation. No full website builder, custom scripts, arbitrary domain mapping, public reviews or cross-organisation live venue calendar initially.

## 8. Confirmed policy presentation and represented participants

**Confirmed policy capability/template (D11/F22):** The organisation service provider defines its cancellation/refund policy. Offer an editable starting template: more than 48 hours' notice = 100% refund; 24–48 hours inclusive = 50%; less than 24 hours = 0%. This is not a compulsory platform-wide rule. Preserve the version disclosed and accepted at booking/entry; later edits must not reprice historical commitments. Organisation defaults with optional facility/event overrides are a recommended structure, not an approved precedence algorithm. Exact cutoff/time-zone implementation, payment timing, exceptions and administrator overrides remain open before implementation. Respect applicable consumer rights; audit cancellations/refunds without erasing history.

**Confirmed (15 December 2026, owner response §5):** Minimum age for independent HorseLane account access is 16. Under-16 riders/members may participate through a parent or authorised guardian operating on their behalf, including memberships, entries and payments; this is not a minimum club-membership or competition age. Keep rider, member, horse owner, account holder and payer distinct; no child account or fake shared login is required. Verification, consent, guardian disputes, visibility and transition to independent access at 16 remain open (D03/F20).

Stripe is preferred; public checkout integration/funds flow and the proposed `book.` hostname remain gated. Capture and retain the disclosed policy/terms version; do not expose private guardian, participant or ban information. Recommended organisation-default/facility-event override structure does not establish pricing or policy precedence.

## 9. Independent identity entry points — F42/F44/F46

Personal registration is available from age 16 using a unique verified email without an organisation invitation, booking or membership. Public guest bookings/entries remain account-optional; this decision does not create a compulsory account funnel. Marketing remains independently static with links only, never private credentials/DB access. Standalone My Horse (later milestone) supports private/non-HorseLane locations without organisation signup/subscription. Initial M2 synthetic code forms do not remove the future requirement for convenient activation/recovery links, which remain gated on logging privacy. No publishing/real mail/deployment is authorised.

## Current M6 local subset — F60

M6_FACILITIES_AND_PUBLIC_HIRE.md is the approved local authority for organisation/venue hire pages, publication allowlists, public daily resource calendars and guest/registered booking. Publication is opt-in; no private tenant profile is automatically published. Existing derived organisation logos are delivered only for published business context, not arbitrary private photos. The corporate marketing site remains static and independently deployable with no operational DB dependency.

The first booking is the approval request under the configured organisation-wide None/First Time Customers/All Bookings policy; First Time Customers is the default, not a universally mandatory pre-approval rule. Guests verify a scoped contact channel without accounts; sign-in preserves selected facility/date/slots. Use non-secret management links plus fixed-page code/session authorisation, never secret-bearing URLs. M6 has no payment processing, indexed hosted publishing, livery marketplace, gallery, event classes/entry/results, slug-recycling or commercial subscription commitment. Wider page inventory above remains future/deferred, not lost. M0-B and privacy/real-data/mail/deployment approvals remain mandatory.
