# HorseLane — Facilities and bookings

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D02, D04, D10, D11, D12, D19 (master decision register).

## 1. Confirmed behaviour
Facilities belong to a physical location; configuration per location. One responsible booker reserves a facility for a period, hourly or half-hourly. Maximum riders is a displayed rule, not shared-slot inventory. Public hire supports guests without accounts. Organisation-wide None (default), First Time Customers, or All Bookings governs approval; first booking is itself the request. Approval and bans apply across the organisation, including new locations; bans prevent new public entries/bookings. Facility-specific access still applies, including internal-only. Venue/event hire can reserve several facilities for one agreed charge; unrelated facilities remain bookable.

## 2. Proposed records and configuration
Facility type/name, location, description, dimensions/surface optional, active/maintenance state, capacity text or numeric max, hire rules, hours, booking interval, advance horizon and minimum notice; published information separate from private operational details. Access policy: staff, resident liveries, authorised members, approved external visitors; public eligibility is a separate flag, not automatically enabled. Booking required or not; approval rules can be stricter than first-time baseline. Rates by applicable group and period, with deterministic priority reviewed under D12. Internal-only never made public by approval. Availability derived from authoritative reservation records, not a boolean field.

Reservation: facility, UTC start/end, local display time zone, source (private booking, hire, internal event, maintenance), status, booker/tenant and optional agreement. Hire agreement: one operator, one hirer, agreed amount, dates and selected facilities; link reservations, not separate forced hourly charges. Guest booking stores minimal contact and terms acceptance, not password. Visitor status per tenant contact, approved/pending/unapproved/banned, audit and reason private. Approved status must be tied to verified guest/contact linkage rather than trusting typed email alone.

## 3. Proposed reservation lifecycle
| State | Blocks availability? | Transition |
|---|---|---|
| Requested | Policy-dependent | Validate rule/visitor; create expiring hold if configured |
| Held / awaiting approval | Yes until expiry | Admin approve/decline or expire |
| Awaiting payment | Yes until payment deadline | Verified settlement or permitted manual arrangement |
| Confirmed | Yes | Complete, cancel or reschedule |
| Declined / expired / cancelled | No | Preserve history; refund if required |
| Completed | Historical | Retain charge and reservation |

Exact hold duration, approval SLA and cancellation/payment policy remain D11. Recommended: no online collection before first-time approval; approved visitor may book automatically when policy allows. Confirmation for cash/bank transfer depends on organisation's rules, not fake online settlement. Expired hold plus late payment requires exception/refund handling, never silent double booking. Show clear pending versus confirmed state to guests. Secure management link only scopes to that booking, with expiry/reissue controls.

## 4. Availability and concurrency
Follow DATA_MODEL reservation protocol: lock affected facility rows in deterministic order within InnoDB transaction, re-evaluate access/ban/hours and overlapping blocking reservations using half-open intervals, create all or none, release locks before payment/email. Every writer follows protocol including maintenance, expiry, reschedule and event hire. Recheck rules on submission, not merely page view. Adjacent 10:00–11:00 and 11:00–12:00 valid; overlapping prohibited. Handle local daylight-saving ambiguity explicitly; don't create duplicate local slots. Public availability shows free/busy without customer identities. Multi-facility event locks ring 1 and 2, not indoor arena. For external venues no live calendar assumption or foreign tenant reservation creation; operator manages its own hire. Automatic cross-organisation sharing deferred.

## 5. Approval and bans
Authorised operator reviews first visit using verified contact association, optionally requests information. Approval is organisation-wide; no separate repeat approval at site B merely because it is new. Approval is organisation-wide under M6; individual facilities do not add another per-booking approval policy. Ban blocks new public bookings and entries across all sites; store reason and audit privately, flag future bookings and outstanding financial obligations for review. Do not automatically erase or cancel memberships/contracts. Other organisations unaffected. Temporary expiry, review and reinstatement proposed; identity reconciliation, not public blacklist or broad fuzzy matching. Do not disclose internal notes in rejection message.

## 6. Interfaces and integrations
Organisation: location/facility detail, calendar day/week, booking detail, multi-facility hire editor, pending approvals, visitor list, maintenance block, cancellation/refund queue. Public: facility description, capacity/rules, available times, price, guest contact, terms, payment/approval state, confirmation. Personal: authorised current/historical bookings and payments. Use Finance for charge/refund and Communications for delivery. Link events to owned reservations; external rings are text. Keep public page accessible and mobile-first; no dependency on full My Horse.

## 7. Acceptance criteria
- BK-01: guest first visit requests approval without registration; no premature confirmed booking.
- BK-02: approved visitor at A may book B subject to rules; internal-only facility denied.
- BK-03: ban blocks guest/account new bookings and competition entries across existing/new sites, not unrelated tenants.
- BK-04: two concurrent requests for same period produce at most one blocking reservation; adjacent intervals succeed.
- BK-05: one booker with max three riders reserves whole slot; no additional rider tickets or split billing.
- BK-06: ring 1+2 day hire creates two reservations for one charge; indoor arena remains free.
- BK-07: conflict on ring 2 leaves neither reservation created.
- BK-08: expired hold and late payment cannot overwrite another confirmed booking; staff gets exception.
- BK-09: public calendar and management link leak no other customer data; private facility not discoverable.
- BK-10: reschedule/cancel preserves history and reconciles charge according to approved policy.

## 8. Gates and deferred
Approve exact visitor verification, hold/expiry, payment timing, cancellation/refund, pricing precedence, hours/time zone rules, public publication and capacity wording. No rider capacity slots, automatic cost splitting, cross-organisation calendars or third-party live venue availability initially.

## 9. Confirmed cancellation/refund policy and payment direction

**Confirmed policy capability/template (D11/F22):** The organisation service provider defines its cancellation/refund policy. Offer an editable starting template: more than 48 hours' notice = 100% refund; 24–48 hours inclusive = 50%; less than 24 hours = 0%. This is not a compulsory platform-wide rule. Preserve the version disclosed and accepted at booking/entry; later edits must not reprice historical commitments. Organisation defaults with optional facility/event overrides are a recommended structure, not an approved precedence algorithm. Exact cutoff/time-zone implementation, payment timing, exceptions and administrator overrides remain open before implementation. Respect applicable consumer rights; audit cancellations/refunds without erasing history.

**Owner preference (D10/F23):** Stripe is preferred; PayPal is not required initially. Retain only Cash, Bank transfer (manual) and Online payment (verified provider confirmation) as method categories. Use hosted provider payment and development sandboxes; HorseLane collects/stores no card details. Validate signed webhooks, ownership, amount/currency, references and idempotency, and reconcile fees/refunds. Stripe Connect is a candidate only: account type, liability model, onboarding, fee flow and payouts require review. Keep HorseLane subscription revenue separate from organisation customer receipts. No live provider calls in M1.

Informational maximum rider capacity remains distinct from proposed competition class inventory. Guest proof, approval/hold expiry, pricing precedence and payment/confirmation mechanics remain open.

## Current sequencing and calendar integration — F57

DEVELOPMENT_ROADMAP.md now places facilities/public hire in M6, clubs/competitions in M7, finance/payments/subscriptions in M8 and operational launch in M9. Retain all existing requirements/gates. M5 manual external events are not bookings/entries; when this module is authorised, project eligible source records into the existing shared calendar/reminder service rather than duplicating manual events or schedulers. No implementation of this module is authorised by M5.

## Current approved M6 subset — F60

M6_FACILITIES_AND_PUBLIC_HIRE.md supersedes conflicting earlier proposed configuration/workflows: non-overlapping 30/60-minute rules, adjacent consecutive slots in one atomic booking, all three organisation approval modes, configurable 24-hour pending holds expiring no later than start, verified fixed-page guest codes, publication allowlists and explicit atomic facility blocks. No rule-priority inheritance, automatic discounts, independent rider inventory, secret URL capabilities or live payment flow. Internal entitlement and publication remain separate. Existing bookings retain their committed price/access/terms/history. Full multi-facility event hire contracts/negotiated charges, entries and finance criteria above remain M7/M8 requirements, not M6 claims. See M6_REVIEW.md for actual verification and deferred launch gates.

Owner amendment (20 December 2026): preserve existing configured approval values when changing the default to None. Guest email verification is independent of approval. Preference saves and Return to Bookings retain verified guest/venue context and never act as cancellation; guest identity is displayed alongside End Guest Access. See M6_FACILITIES_AND_PUBLIC_HIRE.md.
