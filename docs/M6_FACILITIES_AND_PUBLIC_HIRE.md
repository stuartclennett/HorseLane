# HorseLane — M6: Facilities and public hire

**Owner-agreed requirements:** 18 December 2026  
**Repository destination:** `docs/M6_FACILITIES_AND_PUBLIC_HIRE.md`  
**Status:** owner-approved for complete local implementation on 18 December 2026 (F60/F48), from accepted M5 main ff8f8f4 with passing CI 50139457040. Formally owner-accepted for local development on 20 December 2026, including implemented UAT corrections (F67); publication/main merge are specifically authorised after passing regression/CI. No deployment or M7.

## 1. Purpose and delivery boundary

Deliver a practical facility hire system for organisations operating one or multiple locations, their existing customers and members, registered independent HorseLane users, and visitors without accounts. Build on M4 facility profiles and M5 calendar/notification infrastructure, not a second identity, calendar or messaging system.

M6 covers configurable availability, pricing, internal/public access, booking, optional visitor approval, privacy-safe public venue calendars, operational booking management and synthetic notifications. M7 remains riding clubs/competitions, including event classes and full-event multi-facility reservations. M8 remains finance, payments and subscriptions. M9 remains operational launch.

Reuse existing PHP, MariaDB/InnoDB, Bootstrap, Country Estate/Lora, shared portal layouts, identity, contacts, scoped organisation/location permissions, records, synthetic transport and tests. Follow the current AGENTS.md and F48 standing authority for routine development. Reconcile this specification with existing approved requirements and update relevant forward references and decision records, without rewriting historical milestone reports.

The owner has approved the product decisions below, including adjacent slots in one booking and a configurable 24-hour pending-approval hold. Approval is intentionally lightweight and optional; test its usability rather than building an elaborate pre-approval system. Routine engineering defaults are identified where relevant. Raise only genuine material conflicts/blockers and continue unaffected work.

All delivery is local/synthetic. Public-facing functionality means the local public-facing route/portal and controlled demo fixtures, not authorisation to publish a real website or send live mail. M0-B, hosted/private-demo authorisation, logging/privacy, real-data, security/accessibility and subsequent launch gates remain separate. No physical desktop control.

## 2. Organisation booking policy

Only authorised organisation-level administrators change booking policy.

| Approval setting | Behaviour |
|---|---|
| None | Eligible booking requests are confirmed automatically |
| First Time Customers | The first booking by an unapproved customer requires an administrator decision; later bookings from that verified, approved customer confirm automatically |
| All Bookings | Every otherwise eligible customer booking requires approval |

New organisations default to **None** (owner UAT amendment, 20 December 2026). Change the database default and missing-policy creation only; never overwrite existing deliberately configured None, First Time Customers or All Bookings values. The primary demonstration organisation uses None for ordinary UAT. Guest email verification remains mandatory independently of approval mode. The setting applies across the entire organisation, not per location/facility. Changing the setting affects new bookings; do not silently approve/cancel existing pending or confirmed bookings.

### 2.1 Lightweight approval (no standalone pre-approval)

- No compulsory application to become an approved visitor before selecting or requesting a slot. First booking submission is itself the approval request.
- The authorised administrator sees the request in their normal booking management screen, with a prominent Approve/Decline action and adequate contact, facility, date/time and price context.
- On approval, confirm that booking and mark the eligible customer approved for the organisation, under First Time Customers. The next otherwise eligible booking at any location may be confirmed automatically.
- An administrator can manage organisation-wide recognised/approved customers and bans using existing Directory/customer mechanisms. Existing established current liveries can be recognised as eligible/known when explicitly validated by their organisation; never infer approval merely from a self-asserted email/name or existence of an unrelated customer record.
- Under All Bookings, existing approval does not bypass the per-booking decision. Under None, do not require a visitor approval step. A ban still takes precedence under every approval setting.
- Reuse verified registered identity or a verified organisation-scoped guest/contact association; do not grant trust to an attacker merely typing another person's email. Do not create a full account for a guest or silently link a guest to an existing person's private account.
- Bans are organisation-wide, including all locations and internal/public customer booking routes. Scope their administration and protect the reasons/notes. Check bans at request/confirmation time. A ban does not silently erase or cancel historic/confirmed bookings; show any affected future bookings to an authorised administrator for explicit resolution.
- Pending booking approvals reserve availability; expiry rules in §6. No additional multi-stage approval, identity document collection, vetting questionnaire or mandatory approval page before calendar access.

## 3. Facility publication and availability rules

Extend the existing per-location facility records (active status, facility type, description, dimensions, surface, maximum capacity, internal/visitor access). Each facility is a single exclusive bookable resource per time interval. One person makes the booking; maximum rider capacity informs the customer and is not a number of independently purchasable spaces. No shared/exclusive booking modes, individual rider reservations or split-cost logic.

Only an eligible operational facility enabled for hire may accept new bookings. Organisation/location/facility public visibility and access are separate from publication of sensitive operational data. Internal-only facility policy overrides any mistakenly public rule; validated rules cannot make an internal-only facility public. Allow staff to block a facility without advertising it.

### 3.1 Availability rule editor

A rule is a compact recurring opening/slot definition; an administrator must not create each slot individually.

| Field | Requirement |
|---|---|
| Location and facility | Required, selected from permitted existing facilities |
| Rule name | Optional descriptive label |
| Effective from | Date |
| Effective until | Optional date; inclusive date range, or ongoing |
| Days of week | Select one or multiple days |
| Opening time | Local time |
| Closing time | Local time, later than opening |
| Slot duration | 30 or 60 minutes initially; display duration clearly |
| Access | Internal or Public |
| Price per slot | Configurable exact GBP amount; £0 allowed |
| Active state | Enable/disable rule |

Examples:
- Monday–Friday, 08:00–17:00, one-hour slots, ongoing.
- 1 March–30 September, Mon–Fri, 08:00–17:00, one-hour slots, public rate.
- Saturday/Sunday, 08:00–17:00, internal only, alternative (possibly zero) internal rate.
- Separate non-overlapping evening/seasonal rules, including different access/rates.

The rules collection displays each effective start/end date, explicitly labels a missing end as Ongoing (no end date), and shows applicable weekdays. Creation/editing makes Preview slots and conflicts the initial primary action, with a visible explanation of the final Save availability rule step. Present proposed slots and conflicts in readable tables with dates, 24-hour times, statuses, prices/access and conflict details. Show blocking overlaps across the full effective period even when outside the sampled week. Existing reservations/blocks remain visible without repricing or removing agreements. Changed details require a fresh preview; final save still revalidates authority, current conflicts and protected reservations.

A rule from 08:00 to 17:00 with hourly slots exposes nine slots, starting at 08:00 and ending at 17:00. End is exclusive for overlap checks. Present a useful preview (sample dates, count, times, prices, access and conflicts) before saving. Reject invalid/ambiguous overlapping active rule definitions for the same facility and interval; adjacent, non-overlapping rules are valid. Reject opening periods not compatible with the chosen slot duration or explain non-bookable remainder; straightforward deterministic validation preferred. Do not introduce rule-priority inheritance or AI/natural-language scheduling now.

Use facility/location time zone (UK default Europe/London); date ranges/day-of-week are local calendar concepts. Store and compare actual booking instants consistently, handle DST, and do not offer ambiguous/nonexistent slots without deterministic handling. The displayed calendar hours must accommodate all applicable rules for the selected date, including early/evening extensions, rather than fixed opening/closing limits. Publication, access, effective dates and weekdays still determine whether a rule contributes slots; a Monday–Thursday rule must not appear on a Saturday. Generate availability for a bounded requested calendar window from rules and current reservations/blocks, rather than creating unbounded future database rows. Use efficient indexes, bounded queries and pagination. A configurable forward booking horizon and minimum notice are sensible engineering defaults if needed; document them and do not impose an undisclosed restriction on users.

### 3.2 Access distinction

- Public slots: registered or verified guest visitors and eligible internal customers may book them, subject to organisation policy and bans.
- Internal slots: available only to genuinely entitled current liveries or other explicitly authorised internal customers/staff. Use current established relationship and location/capability rules, never a self-selected guest checkbox or assumed global tenant access.
- Public surfaces may show a public facility's internal-only times as unavailable, without disclosing who uses them. Do not show inaccessible internal-only facilities, owners, horse names, operational contact details or staff schedules.
- Access, rate and slot duration are determined by the effective rule and actual eligibility at booking time. Do not add automatic membership discounts, commercial entitlements or fee allocation yet.

### 3.3 Exceptions and special events

Provide quick one-off blocks for unavailable periods (maintenance, yard use, weather closure, private events), with date/time or all-day and reason. Reason and details are private unless explicitly selected public-safe information.

Show special events on the same calendar. Reuse M5 organisation manual calendar events where practical, with explicit public-visible title/description and the specific facility/facilities reserved or blocked for the event when relevant. An event without an explicit facility reservation is informational only; it must not block the entire site automatically. Reuse the same reservation conflict invariant for a block as a booking. A venue event may block Ring 1 and Ring 2 while the indoor arena remains bookable. Support a straightforward multi-facility block as one atomic operation, without building M7 event entry/classes/scoring or venue hire contracts. A private event shows only Unavailable in public resource views.

Rules/blocks can be edited, disabled or superseded; existing bookings retain original committed date/time, price, access and terms snapshots. Detect and clearly show conflicts with current confirmed/pending bookings before changes. Do not silently cancel or reprice a reservation, and do not create a conflicting block. Require explicit authorised resolution/cancellation of impacted reservations before conflicting changes. Preserve history and existing M5 calendar records.

## 4. Public organisation and venue calendar

Provide a public-facing organisation profile/venue page, reached by a stable appropriate public route using existing public booking surface. Multiple locations appear when applicable; choose a location to see its facilities.

Only explicitly published/approved business information: organisation display name/logo, description, public business contact, location address/directions and visitor instructions, eligible facility details, hire prices/availability, public events, capacity/usage conditions and cancellation rules. No private notes, security codes, owner identity/emergency/person contact records, horses or provider details. Do not automatically publish a tenant/profile merely because it exists. Use approved HorseLane branding; no extra image-gallery capability or public horse photos in M6. Existing M4/M5 visibility decisions remain in force.

Support public browsing without login or entering personal details. For a selected location, provide a clear multi-resource availability calendar, with facilities displayed logically side-by-side at desktop/tablet widths (e.g. time rows, facilities as columns in day view). A compact day/date navigator and optional facility filter support fast browsing. On small screens, use a facility selector and vertically arranged slots or equivalent accessible layout. Reuse M5 shared calendar infrastructure for event sources and dates rather than duplicating scheduling logic. Existing private month/week/agenda views remain supported; the public resource schedule is an additional fit-for-purpose view.

Public time interval display distinguishes Available, Booked and Unavailable (including held/non-public slots as appropriate). Public authorised events may display their public title; private bookings and blocks never disclose customer/rider/horse identities, contact details, booking references, private notes or payment data. Use textual labels in addition to accessible contrast/colour. Display available price/duration/capacity/rules without exposing internal rates to ineligible visitors.

## 5. Customer booking workflow

Core entry routes: an organisation's public venue/calendar link, personal HorseLane portal where applicable, and authorised organisation booking management. Booking must not require a HorseLane account, owned horse record or livery relationship for public slots.

### 5.1 Guest and registered choices

- Present **Continue as guest** or **Sign in to HorseLane**; optionally allow ordinary account registration via existing flows, never mandatory for public hire.
- Guest enters name, email and phone, then proceeds to the venue calendar and review. Use a simple verified contact/email challenge when needed for secure booking submission/identity reuse and subsequent guest management. Leverage existing local synthetic code/mail infrastructure; no dedicated guest password or new account type. Do not disclose whether an email already exists, claim an account/contact, expose previous bookings or grant approval simply because an email was typed.
- Registered user signs in using the existing identity, recovery and session protections, then returns to the appropriate venue calendar. Pre-fill authorised relevant contact data, configurable contact for the booking where appropriate. Do not ask again for information already available.
- If browsing the public calendar and clicking an intended slot before entering guest/sign-in flow, retain the proposed venue/date/facility/selected slots through a validated local return state. Do not force the customer to find it twice. Tentative browsing/selection alone is not a reservation.
- Existing under-16/guardian policies remain in force; do not add independent junior accounts or bypass guardian representation through guest booking. No new membership system or participant-consent subsystem.

### 5.2 Review and submit

Select an available date, facility and one or more **consecutive adjacent slots** in one booking/transaction. Each slot must be eligible to the same customer on the same facility and fit the consecutive interval; if valid adjacent rules differ in rate, show a transparent per-slot breakdown and total; no gap/overlap or partial acceptance. Display the start/end, duration, facility/location, price, applicable access/booking terms, maximum rider capacity and cancellation policy before submission. Maximum capacity is informational; one booker and no separate rider-capacity inventory or collection of unnecessary participant details.

Collect only booking-specific information needed, such as optional note or intended use. Do not require registered horse/rider associations, competition information or card details. Show outcome explicitly: Confirmed or Awaiting approval (with expiry and next steps). Do not show a confirmed message for pending requests.

For straightforward telephone/in-person bookings, allow an authorised administrator to create a booking for an existing or new organisation-local customer from the same available slots and policy/capability checks, without requiring the customer to have a full account. This is a practical workflow default, not unrestricted override power; keep audit attribution and apply existing eligibility/ban/conflict checks. No broad override of occupied slots. Where an administrator explicitly approves a booking for an identified customer, record that approval.

Use existing Directory/customer identities and explicit permission/link workflows. When a guest subsequently becomes a HorseLane user, enable the existing verified linking/activation path to retain rightful booking history; do not silently attach unrelated histories by email or name.

## 6. Reservation state, pricing and concurrency

### 6.1 Lifecycle

| Status | Reserves slots? | Meaning |
|---|---|---|
| Awaiting approval | Yes, until expiry | Submitted and awaiting administrator decision |
| Confirmed | Yes | Accepted booking |
| Declined | No | Administrator declined |
| Expired | No | Pending request not approved by expiry |
| Cancelled | No for future slots | Explicit customer/administrator cancellation |
| Completed/past | Historical only | Preserve the confirmed reservation and history |

An approved automatic booking goes directly to Confirmed. For requests awaiting approval, organisation-configurable hold period with **24 hours default**; expire no later than start of reserved interval. Show expiry and make pending vs confirmed unambiguous. Use server-side clock. On expiry, free the entire interval automatically without depending on a user signing in or on a background worker having run at precisely the deadline. Pending requests cannot be approved after expiry; invite a new booking if slots remain available. Declining/cancelling frees future availability. Preserve historic state transitions, actor, times and appropriate reasons.

A completed/past state may be derived from a confirmed interval and current time, without claiming the customer actually attended. No attendance/competition-result system.

### 6.2 Transaction safety

This is a critical acceptance requirement, not a UI-only check.

- Reserve the selected consecutive slots as an all-or-nothing atomic operation. Reject conflicts and present refreshed availability; never leave a partial booking or orphan hold.
- Use authoritative MariaDB transactional locking/constraints with deterministic ordering for same-facility interval, availability-rule/block edits, cancellations, approval, expiration and multi-facility blocks. Re-evaluate access, approval mode, bans, current eligible slots/price and overlaps in the transaction. Test races on real MariaDB, including two different users/guest requests and concurrent approval/expiry or rule/block modifications. Do not rely on client-side calendar checks.
- Use half-open intervals [start,end) so adjacent bookings do not collide. Active confirmed bookings, non-expired pending holds and explicit blocks all participate in conflict checks. Treat expired holds as non-reserving even before scheduled cleanup.
- Idempotent form submission/replay protection: refreshing or retrying a request cannot create another booking or duplicate messages. Prevent stale edits and cross-tenant/facility-ID bypass.
- Price is exact GBP per slot, total calculated from the effective selected rules, preserving rate/terms snapshots. If changed since displayed, show updated quote for explicit review rather than silently charging/repricing. Future M8 handles VAT, actual charges/invoices, payment settlement, refunds and subscriptions.

### 6.3 Cancellation and payment boundary

Organisations should be able to define cancellation/refund conditions, reusing existing approved configurable policy/template requirements. Show the applicable conditions before submission and retain the policy version with the booking. As a simple default, allow explicit cancellation with a clearly displayed policy/cut-off consequence; do not automatically issue refunds or impose undisclosed financial obligations. Organisation-approved changes require appropriate authorisation; do not silently reschedule, transfer or reprice another person's booking. A simple cancel/rebook flow is adequate initially.

Booking confirmation and payment status are distinct. M6 is a booking milestone: no Stripe/PayPal, card handling, invoices, financial ledger, actual payment capture, refund processing or paid subscriptions. Show the agreed booking price and, if needed, a clear not-processed/payment-outside-HorseLane status without falsely claiming payment. Where payment details/manual transaction functionality already exists, preserve it; do not expand finance in M6. Payment links are an M8 integration requirement, not an active or misleading placeholder in M6 messages.

## 7. Booking management and calendars

### 7.1 Organisation portal

- Main Calendar (existing M5): confirmed reservations, awaiting approvals, explicit facility blocks and appropriate special events, using authorised booking source records. Clearly mark pending holds, filters and location/facility.
- Provide **Bookings** collection as a filterable table, all permitted data by default with reasonable pagination. Filters: date range, location, facility, customer, booking status, internal/public access and future payment status where relevant. Respect M5 all-horses/categories/date/location default collection rules. Search clearing restores authorised unfiltered results except unrelated active filters. Calendar month/week/day view periods are not hidden collection filters.
- Show booking reference, customer, location/facility, start/end, duration, quoted total and status, with link to detail. Include prominent pending approvals, Approve/Decline, cancellation, view/edit permitted operational details, and explicit manual create. Allow organisation-level approval policy and visitor approval/ban management without unnecessary duplicate menus.
- Organisation owner starts in all-permitted-location context, with optional location filter; restricted staff cannot see or manage other locations, even via guessed IDs/API. Site-specific actions require a site/facility selection; never use a broad current-location default to bypass authorisation.

### 7.2 Personal portal and guest management

Confirmed bookings appear in the registered customer's existing calendar and booking history. A pending request is clearly labelled and appears where useful without representing a confirmed appointment. Select the event to view appropriate booking details, status, venue information, policy and cancellation. Cancelled/declined/expired requests remain accessible historically to the authorised customer and organisation. Do not duplicate manual-event records or automatically delete a customer's unrelated existing entry.

Guests can view and cancel their own booking without creating an account: a secure booking-management/cancellation email link takes them to an appropriate local page, authenticated via existing logged-in session or verified guest access challenge. Treat a booking reference as non-secret lookup, not authorisation. Prefer a safe relative return route and code entered separately through approved synthetic mail flow, not secret capability tokens in URL/query strings. Require explicit POST cancellation with existing CSRF/Origin protection. No cancellation merely by opening an email link. Invalidate challenges as appropriate, rate limit, avoid existence enumeration and check scope on every request. If an alternative secret-bearing link is proposed, the existing logging/privacy approval gate must be met before implementing it; do not bypass privacy protections for convenience.

## 8. Central notification integration

Reuse M5 background jobs and reusable notification service. No live email or system task registration.

| Event | Recipients |
|---|---|
| New booking submission | Designated authorised organisation owner/admin (action required if pending); customer acknowledgement |
| Booking awaiting approval | Customer, clear pending status and expiry |
| Approval/automatic confirmation | Customer confirmation (avoid duplicate automatic acknowledgement/confirmation messages); organisation appropriate notification |
| Declined or expired | Customer, clear status; update organisation queue |
| Explicit cancellation | Customer and designated organisation contact/administrator as appropriate |
| Reminder | Confirmed customer bookings, 7 days and 1 day before local date, using M5 centrally configured periods |

Messages include appropriate booking reference, facility, location, date/time, price/conditions and safe authenticated management/cancellation link. When M8 payments are approved, include secure payment link as applicable. Do not include private reasons for a ban, confidential operational details, personal data about other riders, secret-bearing URLs or attachments. Do not send reminder emails for cancelled/expired/declined or unconfirmed bookings. Preserve M5 deduplication, reschedule/cancel handling, email preference for optional reminders, delivery rechecks, verified recipient policy, synthetic transport and job retry safety; do not confuse optional reminders with essential booking lifecycle messages. Use real background-worker entry point with deterministic synthetic tests; no dependency on a login or actual scheduled hosting deployment.

## 9. Shared UI and operational simplicity

Retain Country Estate/Lora/Bootstrap, original platform identity, appropriate organisation logo size, shared breadcrumbs/sidebar/offcanvas, distinct collection/detail/edit pages, default max content width around 1440px with justified wider facility calendars and tables, accessible validation highlighting with retained non-sensitive fields, plain equestrian terminology, no duplicate confirmations or redundant menus, automatic single-organisation selection and all-location default. Public flows should be simple and use only necessary steps. Use controls with adjacent labels, meaningful status feedback, keyboard/focus and accessible responsive calendars; do not rely exclusively on colour.

Keep the approval workflow deliberately small. Use None for ordinary UAT; deliberately select First Time Customers or All Bookings for optional approval checks, then restore None. If complexity is a material usability problem, report the exact issue and simpler proposed option rather than building speculative approval infrastructure.

## 10. Verification, migration and delivery

- Start from accepted M5 main with passing CI. Suggested branch `codex/m6-facilities-public-hire`.
- Reviewed additive MariaDB/InnoDB migrations on designated local dev/test only, preserving records, existing calendar events, data, permissions, history and all user-entered fields. Follow existing recovery and snapshot rules; no destructive resets.
- Update current roadmap, bookings, financial/payment future interfaces, calendar, public pages, identity/permission/data/UI/testing docs to reflect these decisions where appropriate. Do not rewrite historic reports or lose deferred ideas (ongoing care, emergency sharing, PWA/read-only offline, WhatsApp/social).
- Preserve existing auth, scoped data access, TLS/session/CSRF/Origin, prepared statements, privacy/logging, private storage, and no account/horse automatic merging. Treat public endpoints/guest forms as untrusted: rate limit and validate inputs, avoid enumeration/over-disclosure, use safe public projections and bounded date windows. Test negative and concurrent cases. No paid service, new substantial dependency or infrastructure reconfiguration without approval.
- Follow F48: routine local implementation, established CLI/headless tests, scoped migrations, synthetic fixtures, commit/push milestone branch and monitor/fix CI. Run targeted checks while working and one consolidated final regression/CI pass on both MariaDB target versions. No owner desktop control; record honest manual accessibility/browser/security limitations.
- Provide `docs/M6_REVIEW.md` and one practical private owner UAT guide with realistic fictional names and scoped credentials/codes outside public roots/Git, direct links, steps and expected outcomes. Do not require manual reproduction of automated abuse/concurrency tests. Keep handover concise.
- Use only synthetic guest data/notifications and local public surface. Do not commit credentials, logs, private mail, real customer information or runtime files. M0-B and privacy/security gates remain mandatory before hosted/real-data use. Private demo deployment, if any, is separate explicit authority.
- No main merge, deployment or M7 work until owner accepts M6.

### Acceptance criteria

| ID | Expected outcome |
|---|---|
| M6-01 | Administrator creates/edits a compact date-range/weekdays/time/slot-duration/rate/access rule, previews correct slots and exceptions; no per-slot manual creation or silent cancellation. |
| M6-02 | Public calendar at a location shows multiple facilities and available/booked/unavailable slots plus explicitly public events, with no private customer/horse/booking leakage; mobile view usable. |
| M6-03 | Registered and verified guest customers can browse, select/review consecutive slots, submit and manage booking without unnecessary re-entry or compulsory account; internal-only access is enforced. |
| M6-04 | All three approval modes work with None default without overwriting existing configuration; first booking itself is the request, approval persists organisation-wide, bans override, pending hold expiry frees capacity and stale approval fails. |
| M6-05 | Atomic consecutive bookings, multi-facility blocks, cancellation/expiry and concurrent conflicts are verified against real MariaDB; adjacent intervals valid; no duplicate booking or double reservation. |
| M6-06 | Organisation booking table/calendar and approval actions work across permitted locations with filters, meaningful states and scoped access; personal confirmed bookings and guest management reflect the same source records. |
| M6-07 | Booking lifecycle and 7/1-day reminder messages are correctly generated via M5 synthetic infrastructure, deduplicated and revoked on cancellation/expiry; secure guest management link requires actual authorisation. No live payment links, mail or transaction processing. |
| M6-08 | Price and cancellation terms are displayed and snapshotted, schedule/rate amendments preserve existing bookings; no misleading paid/confirmation claims. |
| M6-09 | Existing M2–M5 functionality, data and calendar integration retained; CI passes on both MariaDB targets; safe public projections, privacy, responsive UI and outstanding manual checks recorded. |

Suggested grouped UAT: (1) availability rules/seasonal/internal/public calendar; (2) ordinary registered booking multiple adjacent slots; (3) guest first booking, approval, next booking and cancellation; (4) organisation table/calendar/filter and booking modes; (5) special event and facility blocks; (6) notification and public/mobile usability. Demonstrate a sensible, short booking journey rather than unnecessary administrative setup.

## 11. Deferred

M7: full riding club management, club memberships, teams, competition/event organisers, event/classes/entry/results, class capacity, venue-hire contracts, event charges and future venue calendar exchange. M6 supports public calendar event display and explicit facility blocks, not event entry.

M8: financial foundations, VAT/accounting, charges, invoices, refunds, payment links, Stripe integration, subscriptions and entitlements, accounting exports; no price-plan commitment yet. Actual refunds depend on approved financial policy. No storage of card details.

Other future work: recurring customer booking series, waitlists, advanced discounts/resource scheduling/AI-assisted availability creation, external calendar sync, WhatsApp, social/gallery, advanced care/feed/authorised carers, PWA/offline data, public livery marketplace features beyond existing approved descriptive availability. Maintain existing backlog and launch requirements.

M9: operational launch, all outstanding M0-B/privacy/real data, real mail/payments, security/accessibility, admin, recovery, operational gates. No hosted deployment as part of M6.

## Guest confirmation UAT refinements — 20 December 2026

Saving Optional Email Reminders displays success feedback and returns to the relevant public venue calendar, preserving verified guest access, booking date/facility/location and eligibility. It never cancels or reprices a booking. The preference form has no Cancel link/button. Place Return to Bookings immediately left of Cancel Booking; it is a navigation link to the calendar, not a cancellation action. Display the verified current guest name beside End Guest Access; never obtain that identity label from unverified query/form data. Only the existing secure explicit cancellation POST changes a booking to cancelled.

## M7.5C booking collection presentation amendment

The approved shared booking list exposes customer/facility search, existing status/date/location/facility/customer/access filters, exact permitted-result counts and earliest/latest/approvals-first sorting before paging. A pending request occurs once in the list; actionable requests link to the existing protected Review journey and other rows use View. Desktop semantic tables become labelled cards at constrained collection widths. Preserve filter context on detail/back/validation, distinguish no matches from no bookings, and retain full references in details. The directly shared personal/verified-guest own-booking list may reuse these components; public availability, verification/entry flows and booking details are not redesigned here. Approval/ban/verification, capacity, hold expiry, exact pricing/snapshots, cancellation and guest session rules are unchanged.


## M7.5D private operational planner presentation

The app portal now has a permission-scoped day-planner view over actual facility rules, opening windows, half-hour/hourly sessions, active holds, confirmed bookings and blocks, with date/facility/free-time filters and real record links. Free-only shows time bands with an offered available session; a continued session retains its original full range/price and is not a new start. Booking/block creation, approval and cancellation use existing forms and fresh writer validation, preserving snapshots/history. Informational venue events remain separate from occupancy. Existing exclusive hire and informational maximum-rider capacity are unchanged; no per-rider inventory, inferred free-place totals or ambiguous available-hours aggregate is added. No public-flow redesign or live transactions.
