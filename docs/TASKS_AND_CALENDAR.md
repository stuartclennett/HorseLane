# HorseLane — Tasks and calendar

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D06, D07, D08, D14, D15, D16 (master decision register).

## 1. Scope and status
Shared staff/task/calendar functionality is a proposed detailed design. Staff and officials across activities are confirmed; location and facility records are confirmed. Livery care, maintenance and staff rota details have not yet been agreed. This document proposes an MVP workflow, not a mandate to implement all care features now.

## 2. Proposed task model
Task has tenant, title, description, source (manual, recurring series, service request, maintenance, event preparation), activity/location, optional horse/facility, due window, priority, assigned person/team, state. Recurring series defines local time/days, start/end, exceptions, generation horizon; task occurrence is separate with unique series/occurrence key. Task completion records actual time, actor, quantity, notes and optional linked charge. Rota assignment records person/location/time/role; no payroll. Use existing person/contact records, not duplicate staff directory. Care tasks should refer to a versioned instruction applicable at the time, not silently change old completions when instructions change.

## 3. Proposed workflows
- Manager creates one-off or recurring task, assigns staff or leaves unassigned; review upcoming list by location and horse.
- Staff opens mobile Today view; filter own assignments or permitted yard scope, mark complete/skipped/blocked with appropriate note. Required care cannot silently be marked completed by automatic scheduler. Unassigned tasks remain visible to manager.
- Customer submits service request (e.g. hold for farrier); manager accepts/declines, sets charge/inclusion and due window. Request is not a confirmed service until accepted.
- Completing additional chargeable service generates one pending charge with agreed price/quantity snapshot. Included service records completion without fee; corrections have audit and reconcile any issued invoice rather than deleting it. Separate job completion from financial authorisation.
- Maintenance task can propose facility closure; blocking availability requires a reservation through booking engine, not just calendar text. Notify affected staff/customer as authorised.

Recurring generation must handle local DST, series edits effective from date, holiday exceptions and ended horse residency. Stop future tasks when authority/placement ends; preserve historical completions. Avoid duplicate occurrence on cron retry. Care/medication details restricted to assigned authorised people; record instructions from responsible person, not system-generated veterinary advice. Escalation for missed care is proposed; HorseLane is not a substitute for urgent human checks.

## 4. Shared calendar
Organisation calendar aggregates permitted reservations, events/classes, tasks, maintenance, renewals and due dates. Personal calendar aggregates authorised own horses, bookings, club events/entries and payment dates; private owner entries stay private. Prefer source projections rather than duplicate authoritative calendar records. Distinguish all-day local dates from timed UTC instants; filters by location/activity/person/horse; show local time and source link. Editing source item updates projection once. Visibility and publication checks at read/export; no external calendar sharing initially. Internal maintenance block must use booking conflict checks.

## 5. Screens and operational defaults
Organisation: Today, task list, task editor/series, service request queue, staff rota, location calendar, overdue/blocked queue. Mobile task controls large, clear and resistant to repeat submission; show saving/saved/error and retry safely on poor signal. Personal: diary/calendar, service request status, authorised care history. Proposed initial recurrence daily/selected weekdays/weekly; exact options, shift patterns and escalation need review. No offline write sync unless designed and tested.

## 6. Acceptance criteria
- TC-01: groom sees assigned horse tasks and no unrelated finances or other tenant data.
- TC-02: recurring weekday task produces one occurrence even after job retry; weekend excluded.
- TC-03 (conditional on approval of completed-service charging policy): included turnout completion creates no charge; ad hoc paid turnout creates one pending charge.
- TC-04: ended residency stops future tasks, retains previous work records and charges.
- TC-05: maintenance reservation blocks booking through same conflict engine; calendar shows source once.
- TC-06: owner private diary entry not visible to yard; personal club event visible only if authorised.
- TC-07: stale/duplicate completion submission does not double-charge; failures visible on mobile.

## 7. Gates and deferred
Approve task/rota scope, recurrence, care authority, escalation, customer request terms, billing integration and calendar visibility. Detailed feed/rug/medication, holiday cover and grazing rules belong to LIVERY_MANAGEMENT review. Payroll, live staff tracking, external calendar synchronisation and guaranteed offline operation are outside initial design.

## 8. M0 policy gates

Multiple owners/loans are supported, but no mandatory co-owner/loan chore rotation or automated daily allocation calendar is required. Descriptive responsibilities and agreement documents are supported instead; detailed task/care scope remains D15. TC-03 and related completion-to-charge cases require approved inclusion, price and billing policy before implementation. The scenario does not independently approve completed-service charging.

## Current approved M5 disposition — F57

M5_HORSE_CARE.md is the binding approved local subset, superseding earlier unapproved-care/rota/calendar wording for that scope. Implement one reusable month/week/upcoming agenda for actual care appointments, due dates, manual personal/organisation events and authorised simple staff shifts; fixed 7/1-day reminders use one durable service and synthetic transport. Calendar visibility is a source projection, never a reservation or authority grant. Reuse the same integration path for later M6 bookings/M7 entries when authorised.

Detailed recurring task/chore/service-request/maintenance-to-booking/charge workflows above remain proposed or deferred; granular daily duties are not required for version 1. M5 includes no payroll, recurrence engine, clinical automation or financial postings. TC task/charge/booking criteria not implemented by M5 remain future tests, not recorded passes. Current milestone order is DEVELOPMENT_ROADMAP.md F57.

## M5 owner UAT defaults — F58

Collection filters start at all permitted records; normal calendar month/week periods remain. Primary calendar navigation does not inherit a current horse. Explicit filters remain available and persist through period navigation; staff location restrictions and source-level authorisation always apply. Rota candidate lists include eligible active site-scoped staff in an all-locations management context, while shift saving still requires the staff member’s assigned site. See UI_Design.md F58 and M5_HORSE_CARE.md.

## M6 source adapter — F60

The same private calendar now projects authorised confirmed/pending hire bookings and explicit facility blocks, while M5 manual events remain a single source. An event reserves only explicitly selected facilities; informational publication reserves nothing. The public resource-day view uses bounded rule-generated availability plus authoritative intervals, not duplicated events or unbounded materialised slots. Facility blocks and booking changes share transaction/conflict rules; private sources are never public customer lists. Calendar display bounds do not limit reservation conflict checks. M7 classes/entries, recurrence and broader task allocation remain deferred.
