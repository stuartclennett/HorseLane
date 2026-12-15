# HorseLane — Events and competitions

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC_v1.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D03, D10, D11, D12, D13, D14, D19 (master decision register).

## 1. Confirmed scope
Organiser, venue operator, event, facilities, class and entry are separate. An event may be run by a riding club, venue or yard; may hire one or several facilities for one agreed charge; other facilities remain available. External venue records initially name/address plus free-text facility/ring at event/class. Horse/rider or handler combinations may enter multiple classes directly with organiser. Public entries support guests with no account or subscription. Entry fees payable to organiser. Organisation ban prevents new public entries. Historical competition results accessible to authorised individuals after leaving.

## 2. Proposed domain model
| Record | Key attributes |
|---|---|
| Event | Organiser activity/tenant, title/description, venue reference, local date/time, lifecycle, visibility, terms |
| Event area | Internal facility/reservation reference or external free-text label; multiple areas per event |
| Hire agreement | Operator, hirer, date/period, chosen facilities, one negotiated price; own venue no self-invoice |
| Class | Event, class number/name, discipline, area, schedule, fee, entry window, max entries, eligibility/rules |
| Entry order | Organiser, responsible contact/payer, terms version, fees, payment/confirmation state |
| Entry | Order, class, horse, rider/handler, eligibility data, status, fee snapshot |
| Result | Entry, result data, placement/status, publication version, authorised official, audit |
| Team participation | Optional relation to team or representative, subject to rules |

Order may contain multiple entries and payer may be different from rider/owner. Guest details remain tenant-scoped; registered user can select authorised saved records. No automatic merge by horse/rider names. Do not force full personal subscription. Class area need not be one of structured facilities for external venues; internal events use authoritative reservations. Public data is explicit projection.

## 3. Event setup and publication
Proposed draft → published/open → entries closed → running → completed → archived/cancelled. Organiser enters venue and areas, dates, rules, instructions, class details and fees; link owned facility reservations or record external hire manually. Publication requires essential details and valid entry window; visibility public/unlisted/restricted separate from eligibility. Change schedule/venue with audit and authorised participant notification, not silent overwrites. Public listing contains contact, schedule, instructions, rules, prices and closing dates; publish times/results only after authorised review. Directory deferred separate from event page.

## 4. Entry workflow
Guest/registered entrant selects class(es), supplies horse/rider/handler and payer contact, accepts terms and confirms eligibility. Check organisation ban, class entry window, capacity and eligibility server-side. Proposed entry capacity is class inventory, unlike facility rider capacity. Use transactional lock on class rows in deterministic order for multi-class orders; recheck max entries and blocking holds; no oversell or partial order without explicit policy. Price snapshot at acceptance. Show clearly provisional/confirmed/payment state. Payment methods cash/bank/online according to organiser's rules; only verified provider confirmation auto records payment. Guest receives secure scoped confirmation link. Optional account activation may link authorised old entries; no automatic registration. Proposed warning for timetable clashes rather than blanket prohibition. Entry-on-day, waitlists, transfer/substitution, cancellation and refund mechanics open.

## 5. Competition day and results
Proposed screens: class entry list, running order, times, check-in, withdrawn/non-starter/eliminated/status, results draft and publish. Support manual placement/results initially only after rules approved; discipline-specific scoring (jumping faults/time, dressage marks, showing placements), ties, penalties, team scoring and qualification not yet defined. Avoid universal numerical scoring assumption. Preserve results and corrections with provenance; publish only allowed fields. Minor/participant privacy and publication choices must be approved, never publish contact/payment/medical details. Guest can later claim authorised history; former member keeps results subject to retention. Event cancellation preserves records, alerts participants and routes refunds/credits through Finance; released reservations coordinated with operator.

## 6. Operational interfaces
Organisation event dashboard, draft editor, venue/area selector, class list/editor, public preview, entries/orders/payments, start lists, result publishing, communication and event finance. Venue operator has own reservation/hire editor and does not gain organiser entrant directory merely by hosting. Personal portal has consolidated entries, fees, published times and authorised results. Staff/officials scoped to event/class; treasurer sees accounts, not automatic result edit. Public forms mobile-first and accessible, clear fee/terms and confirmation status.

## 7. Acceptance criteria
- EV-01: organiser club hires rings 1/2 for one day/charge; indoor arena stays available.
- EV-02: 90cm and 120cm jumping in ring 1, in-hand class ring 2; multiple classes per horse/rider supported.
- EV-03: non-member guest enters and pays organiser without account; no membership or livery relationship created.
- EV-04: external venue free-text ring stored, no cross-tenant booking created.
- EV-05: two concurrent entrants for final class place cannot both confirm (proposed capacity).
- EV-06: payer/handler/horse owner differ; access scopes maintained.
- EV-07: banned visitor cannot enter public classes in same organisation; unrelated organisation unaffected.
- EV-08: event fees belong to organiser, hire income to operator; own venue no self-invoice.
- EV-09: draft result not public; authorised published result preserved on membership departure.
- EV-10: cancellation/refund/late payment does not erase historic entry or silently rebook capacity.

## 8. Gates and exclusions
Approve event/class states, capacity/holds, eligibility, guest verification, membership rules, substitutions, fee/refund handling, results privacy, scoring formats per discipline, officials and team logic. No automatic cross-organisation venue calendars, national governing body integrations or universal competition scoring initially. Event directory and advanced budgeting separate proposed milestones.
