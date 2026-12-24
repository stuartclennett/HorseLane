# HorseLane — M7: Riding clubs, competitions and tuition

**Repository destination:** `docs/M7_CLUBS_COMPETITIONS_AND_TUITION.md`  
**Prepared:** 20 December 2026  
**Status:** owner-approved for complete local implementation, 20 December 2026 (F68). No main merge, deployment or M8 authority.

## 1. Purpose and scope

Complete the event-management pillar of HorseLane: riding clubs, competition organisers and freelance equestrian instructors. Deliver a useful first release rather than a specialist competition-scoring or enterprise scheduling product.

M7 extends the accepted M1–M6.5 foundations. Reuse the existing identity, Directory, horse records, organisation activities, locations, facilities, M5 calendar/notifications and M6 guest/public booking and reservation services. M6 and M6.5 must be accepted and merged with passing CI before starting M7. Do not rewrite historical acceptance reports.

The product owner has requested freelance instructors as an additional business activity. The existing club, event, competition, external venue and guest principles remain applicable. Specific operational choices below (group lesson capacity, session availability patterns, lightweight membership applications, manual results and manual external-hire confirmation) are proposed practical defaults for this milestone, not prior owner decisions. Once the owner approves this document, implement them together without a separate granular decision round for routine implementation details.

### 1.1 Business activities

| Activity | Own premises required? | Functions |
| --- | --- | --- |
| Livery yard | Yes | Existing livery and facility operations |
| Riding club | No | Membership, teams, activities and events |
| Competition venue | Yes | Existing hire plus organised events |
| Equestrian instructor | No | Private/group lessons, clinics, availability and clients |

An organisation can combine activities and use common locations, staff, contacts and operational calendars. Add the instructor activity to onboarding and activity management. A freelance instructor may operate entirely at customers' premises or third-party venues, or use their own facilities. Do not manufacture a dummy operational location for a premises-free club or instructor. Instructor clients need not be club members or liveries. An existing Directory entry for an external instructor is not an instructor business account, and does not convey staff permissions.

A venue or yard with no club/instructor activity can still organise its own competition or other event. Staff permissions determine who can manage each function; subscription entitlements and prices are M8.

## 2. Riding club management

### 2.1 Memberships

F70: New member forms provide Email address, Confirm email address, Mobile phone, Other phone, Address and Postcode; validate matching emails. Member editing includes these details using tenant Directory profiles. Existing authorised live personal details are read-only; a club cannot overwrite a canonical personal profile or another tenant. Summaries display email/mobile and one effective Status; label the retained historical membership snapshot Membership Type. New contacts assert no independent account-claim age eligibility until the existing authorised process confirms it.

Add a club member register integrated with the organisation Directory, including people without HorseLane accounts. A person may belong to multiple clubs and remain an independent personal horse owner. Membership is a dated relationship to the club, not a new account. Distinguish payer/guardian from participating rider.

- Configurable membership types (e.g. Adult, Junior, Family, Non-riding). Labels and eligibility descriptions are illustrative, not hardcoded constraints or an automated family-discount engine.
- Membership type fields: name, description, annual/monthly charging interval, exact GBP fee (including zero), active/retired state; preserve agreed fee and type/version on each period. Changes do not retrospectively alter members' previous terms.
- Membership fields: member, type, start and end/renewal dates, membership reference (optional), status (pending, active, expired, ended/declined as applicable), organisation-private notes. Date-aware eligibility must not depend on a scheduled job having just run.
- Add an existing Directory person or create a new club-local contact in context. Show registered-account link where already verified, not account-creation as a condition of membership. Allow the authorised member/guardian to see current and historical memberships in the personal portal. Reuse secure account linking for later activation; no automatic identity claims by email.
- Simple join request from a published club page if the organisation enables applications; existing verified registered or guest contact flow. Staff approve/decline and establish dates/type. Manual enrolment and renewal for phone/paper members. Renewal due lists and optional reminders via existing notification service. No checkout or automatic subscription collection in M7; keep membership state separate from payment state.
- Allow a club to record juniors represented by parents/guardians using existing age and representation policy. No new independent accounts for under-16s. No requirement to collect a child's email.

### 2.2 Teams and communication

- Create teams within the club (e.g. senior show jumping, junior dressage). Store team name, description, optional manager and active dates/status.
- Add/remove members using the existing club member register; preserve dated membership/representation history. Team manager is a scoped role, not global organisation authority.
- Connect team members or a team to a club activity/competition; retain which riders/horses represent the club if relevant. Record external competitions attended by club teams, even where the club is not the event organiser. Link a team attendance to an existing event or an external event/calendar record without claiming the club controls it or creating public entries on behalf of an unrelated organiser.
- Provide targeted communications to all current members, a selected team, or participants in a selected club event/session. Use the existing message/notification system, verified recipients, preferences and synthetic mail. Preview audience/count, validate permitted recipients at send time and prevent duplicate sends. Do not expose email lists, send marketing messages by default, or introduce separate chat/social/mass-email platforms.
- Committee roles (chair, secretary, treasurer etc.) use existing staff/roles and permissions. No committee election, points league, affiliation synchronisation or complex team-selection engine.

## 3. Common event structure and venue arrangements

The organiser is the organisation responsible for the event and its participant entries, fees and communication, not necessarily the venue owner. Use a common event record and contextual child items, rather than three unrelated event systems. A lesson availability block may use a shared scheduling service without requiring a separate public event page for every single appointment.

| Type | Bookable item |
| --- | --- |
| Competition/show | Class entry |
| Clinic | Timetabled tuition session |
| Private lesson | Available instructor appointment |
| Group lesson | Place in session |
| Club activity/social event | Attendance; horse optional or not required |

Common event fields: organiser/activity, title, type, description, start/end date and times, venue, facility/area details, responsible organiser/contact, publication state, entry opening/closing, eligibility/conditions, cancellation policy, instructions and optional public-safe contact details. Allow draft, scheduled/published, cancelled, completed and archived lifecycle as appropriate. Visibility (private, public or unlisted) and entry eligibility (open public, members, designated participants) are independent. Unlisted is not a confidentiality mechanism. Private records and member-only participant data require authorisation.

Use UK date/time conventions, Europe/London by default, consistent actual instants and half-open intervals. Support one or multiple days, with classes/sessions within the event date range. Links from event to venue and class/session to specific area must be apparent in the list/detail views.

### 3.1 Venue choice

1. **Organisation's own location:** select real facilities and explicit reservation intervals from existing records. A facility-free indoor social/online/non-riding event may have no equestrian facility reservation. Do not block unspecified resources.
2. **External venue:** select/create a reusable venue reference (name, address, postcode, optional public/business contact and directions). External venues do not become the organiser's operational locations, require no HorseLane account and do not consume its location entitlement. Enter one or more area descriptions, e.g. Ring 1, Dressage Arena 2 or Main Arena.
3. **Another HorseLane venue:** initially use the same external arrangement approach unless the current approved services already support an explicit authorised cross-organisation hire link. A known venue's public information may be referenced, but no automatic access to its private records, automatic reservation or implied calendar synchronisation. Record an agreed hire/reference where applicable.

Allow instructors to teach at a customer's yard or private premises without publishing a homeowner's address to unrelated people. Give actual directions to authorised booked customers and use an explicitly approved public-safe location description when advertising. External venue availability is not verified by HorseLane; label it as arranged/confirmed by the organiser, not centrally checked. Allow proposed/draft events before venue arrangements are agreed; require confirmation of applicable venue arrangements before accepting public entries/appointments. Events without premises do not require fictitious reservations.

### 3.2 Venue hire and facility reservation

Extend the M6 block/reservation mechanism to represent a planned event hire. An authorised venue operator can arrange a hire for an external club, instructor or other customer, including non-users, for a day or agreed interval. Select multiple facilities in one operation (or explicitly all chosen facilities), one agreed exact GBP whole-hire price, booker/organisation contact, dates/times, terms and an optional event reference. No per-class hire charges created automatically. Retain original committed terms/status/history and use the same conflict checks as facility bookings.

For an event run at the organiser's own location, reserve the specified facilities at the event level using explicit time ranges. For example, a competition may reserve Ring 1 and Ring 2 all day while the indoor school remains publicly bookable. Classes/clinics inside a reserved area consume the parent event's reserved interval, not a second independent resource reservation. Where an ordinary lesson uses the instructor's own facility, reserve it consistently with its appointment/block. An event advertised on the calendar does not itself reserve every resource at the site.

External hire references record what the organiser arranged and expected cost, with no ability to alter another organisation's reservation or assert that it is confirmed merely by entering a reference. If adding an explicit link to an existing hire is feasible using existing consent/tenant-boundary mechanisms, both sides retain their own authoritative data and approve the association; do not require this integration to deliver M7. Cross-organisation availability/calendar sharing and automated venue hire negotiation remain deferred.

Use one reservation service, transaction/locking strategy and capacity invariant for M6 hire, event bookings, facility blocks and owned-facility lessons. Confirm an atomic multi-facility reservation or none. Never overwrite or silently cancel a conflicting M6 booking. Changes to reserved dates/resources or cancellation of an event must be explicitly managed, preserve history and safely release only the resources it controls. Changes affecting participants show the impact and notify them; no unattended rescheduling or financial refunds.

## 4. Competitions

### 4.1 Event and classes

The competition workflow is **Shows → Classes → Entries**. A show retains identification, organiser, venue and publication information, plus Start Date, End Date, Entries Open Date, Entries Close Date (default Start Date), Entry Eligibility (Public / Members Only), and Status (Active / Cancelled / Completed). Publication is an independent explicit flag; visibility is independent again. Unpublished/private records cannot acquire public entry authority from Active status. Validate date relationships and preserve existing timed agreements when only editing their date representation.

The class editor has Name, Type (In-hand / Ridden / Show Jumping / Dressage), optional Jump Height in cm for jumping, Ring Name, Judge Name, Start Time, Entry Price, Accept Entries on the Day, Maximum Entries and Rules & Notes. Multi-day shows add the class day. Retain any existing owned-facility association internally; do not require instructor or generic session fields. Do not infer a new physical reservation from a ring name or calendar advertisement. Existing resource/time agreements and historic entry fees remain protected. New provisional class intervals use a bounded one-hour internal interval; existing intervals are retained and timetable changes affecting entrants remain explicit, not silently rescheduled. The on-day flag retains the authorised organiser exception after ordinary entry closing; public online entries obey the published date window.

Class types and disciplines use stable business lookup codes, retirement and retained historical references. Privileged lookup administration is pending the owner's separate admin/MFA activation decision; do not expose a writer through ordinary organisation access. No federation validation or specialist scoring engine.

### 4.2 Entries and capacity

Allow a responsible booker to enter one or several classes in one review/submit operation, including different horses/riders they are authorised to represent. One class entry identifies a horse and rider/handler pair (unless a class specifically does not require a horse); booker, rider and horse owner can differ. Show selection, timetable, eligibility, individual fees and total before confirmation. Warn about overlapping entries by the same horse/rider where scheduled times are known; do not pretend unknown/provisional class times are hard conflicts. Prevent accidental duplicate entry of the same combination into the same class.

- Registered customers select authorised existing horses and represented riders. Guest customers use the existing verified M6 flow and supply essential competition-specific horse stable/registered name and rider details, using event-scoped contacts/references and only necessary identity information. No full account or public-facing horse record required. Do not auto-merge identities or expose unrelated private horse data.
- Public entry may be open to guests irrespective of membership. Member-only classes/activities enforce verified current membership or explicitly validated club entitlement; admin may record eligible offline members. Guest email alone is not proof of club membership.
- Optional basic acknowledgement of event terms and eligibility/rules; record the accepted terms/version. Do not build a configurable questionnaire/form engine.
- Each class has separate participant capacity. Confirmed entries and any existing non-expired legacy pending holds count towards it. All selected entries succeed together or show conflicts without partial silent acceptance. Staff can record in-person entries without fabricating an account or falsely claiming payment.
- New valid competition entries confirm automatically, including first-time customers. Organisation hire/tuition approval policies remain unchanged and do not apply to competition classes. Guest verification, eligibility, opening/closing dates, capacity and organisation bans remain mandatory. Existing pending competition records remain explicit legacy holds, not silently approved/discarded: an authorised organiser may confirm or decline after current safety checks, preserving original snapshots. Expiry/history remains visible. Do not use competition confirmation to approve a customer for facility hire or tuition.
- Entry confirmation is not payment confirmation. Record fee/terms and historical snapshots for M8. No live charge/refund, shopping-cart checkout or payment-gateway dependency in M7.

### 4.3 Running orders and results

A lightweight event-day administration view lists classes, entrants, horses/riders, entry status and contact booker where authorised. Filter by class, rider, horse and status. Produce print-friendly/CSV entry lists and running orders. Assign or adjust running position and optional individual start times manually; detect duplicate positions and conflicting resource/session allocations where relevant. Published start lists show only the expressly approved participant display fields.

Record results manually: placing (including ties if explicitly recorded), result status (placed/completed, withdrawn, did not start, eliminated/retired or equivalent), optional numeric/text score/result and notes. Allow published result correction with audit/history. Public results are an explicit publishing action, not automatic disclosure of contact or private horse/owner records; particularly protect junior details. Registered riders/authorised horse controllers and bookers can access their appropriate own entry/result history; no blanket access to a horse's owner's other records. Retain history when a club membership, livery relationship or loan ends, subject to existing authority/retention policy. Guests securely retrieve their own records and may later use existing verified association/activation.

No dressage mark calculation, jumping penalties/timing, eventing aggregate algorithms, live scoring, rankings/league tables or federation integration. A manually recorded result is sufficient to be useful now.

## 5. Instructors, lessons and clinics

### 5.1 Instructor setup

An instructor organisation can have one instructor (normally its owner) or several authorised teaching staff. Use existing people and staff records, with an explicit instructor designation and appropriate scoped management permissions. A sole instructor selects themselves by default. Add teaching disciplines/services, description, standard durations/rates and available venues; no qualification/accreditation verification or payroll. Publish only explicitly approved business/profile details.

### 5.2 Private lessons

- Offer **30, 45 or 60 minute** appointments, configured duration and GBP lesson price; a private lesson admits one responsible participant/rider (with horse where applicable). Do not change M6's independent arena-hire slot durations or turn general hire capacity into shared individual slot sales.
- Simple availability rules: instructor, venue/area (owned facility or external reference), discipline/service, effective from/to, weekdays, opening/closing times, chosen duration, rate, public or restricted access. Ongoing or bounded ranges. One-off dates/blocks and exceptions for holidays/unavailability. Preview a table of generated slots and conflicts before saving, no manual creation of each slot. Validate incompatible ranges/overlapping active availability, use bounded calculation/horizon and retain booked snapshots.
- Instructor availability is its own exclusive resource across all locations, lessons, clinics and other confirmed teaching assignments. Do not offer the same instructor 10:00–10:45 at two venues. For own facilities, offer only intervals the organisation can reserve; validate both instructor and facility at submission. Do not assume availability of another venue. Different instructors may teach simultaneously at distinct available facilities or where an explicitly organised group session permits it. Avoid automatic travel-time scheduling; allow staff to block travel/setup time.
- Registered rider or verified guest browses open slots on the public instructor page/calendar, reviews appointment, price, discipline, venue/conditions, supplies essential rider/horse details, and submits. Admin can book on their behalf. Use M6 booking approval, lifecycle, secure guest access, cancellation and notifications. No recurring customer subscriptions or paid lesson bundles yet.
- Use a clear lesson management list/calendar and detail view (instructor, client, horse, venue, date/time, status, agreed price). Completion/attendance can be recorded manually; do not imply attendance just because a slot has passed. Existing diary/care data remains private and independent.

### 5.3 Clinics and group lessons

A clinic is an event at a selected venue, generally dedicated to a discipline (polework, flatwork, jumping, dressage, etc.), with a named instructor and sequential bookable sessions. Support instructor-led single-session and group-session formats under the same event structure.

Clinic editor: title, discipline, instructor(s), venue/area, date(s), description/level, terms, price per participant, opening/closing dates, publication and eligibility. Provide a bulk slot generator: start/end time, duration 30/45/60 minutes, optional gaps/breaks, session capacity (default 1 for individual tuition), and rate; show preview and conflicts, then allow manual adjustment/add/remove of individual unbooked sessions. A group clinic slot has an explicit number of participant places and the whole session consumes one instructor/area interval regardless of filled places. Different groups/levels/rates can be described per session. A group lesson is simply one such session and does not require a full-day clinic.

Customers select a time/session, see remaining places/price/level, enter the appropriate horse/rider combination, and confirm. Use the same verified guest/registered entry flow, approval, capacity locking and fee snapshots as other events. An instructor may also manually enrol a customer or transfer them to another suitable session; capacity, instructor/facility conflicts, price changes and participant notifications must be handled explicitly. No automatic splitting of arena hire fees or separate bookings of the underlying area by each participant.

Example: a polework clinic at an external school runs 09:00–16:00 in 45-minute lessons, with a lunch break; each session can be solo or have a defined number of riders. The instructor has arranged venue hire for the day. Clients book and pay the instructor, not the venue. The venue's separate hire reservation is unaffected by individual lesson withdrawal.

## 6. Public, personal and organisation workflows

### 6.1 Public

Extend the existing `book.` public surface and published organisation profiles with appropriate event/lesson listings. Show upcoming public events, venue/date, discipline, entry availability, fees and organiser details. Provide filters by date, event type, discipline and venue/organisation; defaults show all public upcoming entries. Direct shareable event/clinic/instructor booking URLs. Allow public browsing before guest/login. A minimal HorseLane-wide upcoming public events directory is a useful proposed addition; use indexed/bounded queries and existing publishing rules, not a full search engine, radius search or marketing website redesign.

Reuse established Continue as guest / Sign in to HorseLane flow, verified guest access and safe return context. Show the current guest's name, Return to Bookings/Events, and separate End Guest Access. Preference saves return to the relevant listing/calendar with success feedback, keeping guest identity. Do not make booking/entry cancellation look like declining optional reminders. Retain M6's current default of no booking approval, with clear organisation-level settings.

### 6.2 Personal portal

One user can see memberships, team/club participation, lessons, clinic bookings, competition entries and results across organisations and for authorised horses/riders. Reuse the personal calendar (month, week and agenda). Filters default to all authorised horses/categories/organisations within the selected period. Show status, date/time, organiser, venue, class/session, horse/rider and agreed fee, with links to appropriate detail and booking management. Show essential reminders and event changes via existing notification infrastructure. Allow users to record an external attendance/competition/lesson in their personal calendar without implying a HorseLane booking, payment or verified result. If source already exists, link rather than double-create records.

### 6.3 Organisation portal

Show navigation appropriate to enabled activities and permissions: Members, Teams, Events/Competitions, Lessons/Clinics or Instructor Availability, plus existing calendar, Customers and Bookings. Do not add duplicate menus for the same data. Default to the organisation automatically when only one is accessible, and all permitted locations including external/no-location activities; optional location/type/status/date filters. The event detail is the practical starting point for classes, participants, timetable, results and communication. Use class/session views and direct edit actions rather than long multipurpose forms.

The shared calendar combines owned facility reservation blocks, events, teaching availability when appropriate, confirmed lessons, clinics, team/club events and other authorised M5/M6 activities. Public resource schedules expose only availability and intentionally published public events, never the identity of private lesson clients. Use links/source references to avoid duplicate calendar entries or notification delivery.

## 7. Pricing, notifications, history and security

- Membership terms, whole venue hire fee, class entry and lesson/clinic prices are exact GBP values; zero permitted, fee snapshots preserved. Show the responsible organiser and total before submission. Store source/type, organisation, payer/customer, horse/rider where applicable, event/session and terms for future M8 charge/payment integration.
- Venue hire is an organiser expense and venue income where separate entities; competitor/lesson fees are organiser income; rosettes, medals, officials and hire costs can be associated with the event in M8. Do not create self-invoices, duplicate income, subscriptions, banking or provider integrations in M7. Record expected charges/costs without falsely labelling them paid or writing a separate financial ledger. Actual cancellation refunds are M8.
- Reuse existing lifecycle notifications, secure guest management, verified contacts and synthetic transport. Confirm booking/entry, pending approval/approval/decline, withdrawal/cancellation and material schedule changes; send optional reminders at the existing configurable 7-day and 1-day offsets before the relevant actual event/lesson/session time. No reminders for cancelled/expired/declined items or duplicate reminders for the same subject/recipient; reuse delivery-time authorisation and retry safety. Essential lifecycle communication is distinct from optional reminders.
- Enforce server-side scope/authority for every record and command: organisation/activity/location, staff/instructor/team roles, membership eligibility, guest verified identity, authorised horse/rider/guardian representation, bans and publication. Keep unrelated Directory/horse care/diary and transaction data private. Guest access does not create a full account. No email-only linking. Protect personal data and credential-bearing URLs under existing privacy/logging rules. Do not add a secret-bearing route that bypasses unresolved launch gates.
- Use InnoDB transactions and existing lock ordering/constraints. Capacity checks (last class/clinic place), same-instructor time overlap, owned facility overlap, multi-resource hire conflicts, approval/expiry/cancellation and idempotent replay must be enforced at the database/service boundary, not just through calendar UI. Real MariaDB concurrent race tests required. Preserve audit history, historic prices, participation records and M1–M6.5 data; avoid destructive edits.

## 8. UI and engineering requirements

Follow current AGENTS.md, UI_Design.md and standing local development authority. PHP/MariaDB, Bootstrap and the canonical Country Estate serif design system. Use human-readable, realistic labels and fixtures. List/detail/edit separation; compact contextual primary actions; breadcrumbs, no duplicate navigation, consistent UK dates, sensible maximum content/form widths, accessible status text (not colour alone), field-level validation, clear search/reset, responsive tables/calendar. All authorised records by default, not a hidden current-horse/location filter. No giant raw preview lists; use tables. Prefer one simple flow over extra confirmation stages. Preserve straightforward verified guest use.

Review current repository rather than treating the historical source specifications as an exact description of the latest schema. Extend existing mechanisms instead of duplicating identity, booking, calendar, Directory, notification or finance architectures. Use additive reviewed migrations with explicit ENGINE=InnoDB, scoped access and least privilege; retain local/test/demo isolation. Use bounded tasks and queries compatible with shared hosting. Follow existing testing, lint, assets, dependency and CI conventions. No physical desktop control, system configuration changes, hosted deployment, live mail/payment or unrelated work. Existing M0-B, privacy/logging, browser/accessibility and launch gates remain in force.

## 9. Acceptance coverage

Automate functional/security/concurrency regression checks with both MariaDB CI versions. Practical owner UAT should be compact and organised by realistic end-to-end use, not by every internal security rule.

| Scenario | Expected outcome |
| --- | --- |
| Club with no premises | Create/manage members, junior/guardian, types/renewal periods and teams; send a synthetic team message without leaking private contacts. |
| Multi-activity organisation | One account manages yard, club and instructor activities; scopes and external/no-location records behave correctly. |
| Venue hire and event | Book Ring 1 and Ring 2 for the competition day in one operation, show agreed single hire price, leave indoor school available; overlapping M6 booking prevented, external venue recording works without claiming its calendar. |
| Competition entry | Verified guest books several classes for horse/rider; registered user reuses authorised data; enforce capacity, duplicates, eligibility, bans and configured approval; cancellation preserves history and releases places. |
| Timetable and results | Organiser publishes appropriate running order and manual result; authorised rider can find retained result after membership ends; private details remain hidden. |
| Freelance private lessons | Premises-free instructor generates 45-minute appointments at an external venue, receives guest/registered bookings, blocks conflicts across venues; own facilities also respect M6 reservations. |
| Clinic | Generate a realistic day of individual/group sessions with a break. Book places, reject last-place races and incompatible moves, show session roster and agreed fees. |
| Shared calendar/history | Bookings/entries appear in appropriate personal and organisation calendars, send deduplicated synthetic reminders, cancellation/change reflected consistently, no unrelated horses/people/private locations disclosed. |

Use existing consolidated synthetic personas and realistic horses, customers, clubs and venues. Add the minimum instructor/club fixtures needed for these journeys, attaching them to the existing representative users where sensible; do not create a new duplicate user set for each feature. Keep UAT walkthrough private and outside web roots/repo, with direct links, existing credentials and readily usable synthetic verification codes. No real mail or data. Prepare one combined owner UAT after implementation (around six grouped journeys); no repetitive manual regression/security checklist.

## 10. Delivery and deferred work

Implement M7 as one authorised milestone on an appropriately named branch (e.g. `codex/m7-clubs-competitions-tuition`). Internal dependency order: activities/memberships/teams; common events and venue reservations; competition entries and basic results; instructor scheduling/clinics; shared public/personal/calendar integration; tests/documentation. Do not require separate owner authorisation at each internal stage if the full specification is approved and standing authority covers the work. Seek clarification only for material unresolved product/security conflicts; continue unaffected work. Verify main/M6.5 baseline, update the active master specification, decisions, roadmap and affected module documents, and record actual limitations in `docs/M7_REVIEW.md`.

Commit/push the reviewed branch and verify both MariaDB CI versions under standing authority. Present concise completion evidence and the grouped UAT guide. No merge to main until owner acceptance; no deployment or M8 implementation.

Deferred explicitly:
- M8 integrated level-2 finance, membership/lesson/entry charges, invoices, cash/bank/online payment recording, refunds, Stripe, platform subscriptions/entitlements and accounting exports.
- Advanced competition scoring, affiliation/qualification verification, federated results/entry integrations, live timing, automated rankings, waitlists, sophisticated forms, complex team competitions and automated substitutions.
- Cross-organisation calendar/availability exchange, automatic venue contracts, travel optimisation, multi-instructor group allocations, lesson packs/subscriptions, instructor qualifications verification.
- Extended operations, care sharing, medication/feed plans, insurance, read-only offline PWA, social/photo sharing and other agreed future items remain in the backlog. End-to-end UI refinement and launch readiness follow feature completion; do not treat outstanding security/privacy launch gates as cosmetic items.

## Owner pre-acceptance refinement — F69

Apply the shared organisation dashboard, remembered/revalidated context, creation allowance and activity-aware navigation requirements in UI_Design.md and ARCHITECTURE.md across all organisation portals. Verify Alex Morton's existing club, yard and tuition organisations and the existing scoped staff. This is shared shell work within the pending M7 package, not M8 billing or an exclusive organisation-type model. Preserve the grouped UAT journeys and existing data.

## Focused event editor correction — F71

This supersedes the older separate venue/activity controls. Remove Business Activity from event/show editors; retain an existing internal association and infer a compatible current activity for new records from event type and organisation. Multiple activities remain supported; selecting a venue creates no activity/subscription.

Provide one Venue section with own location, existing external venue or inline new external venue. Reuse existing IDs and preserve established HorseLane/facility relationships; no guessed cross-organisation link. New venue creation and event saving share the existing transaction, and the form operation reuses the same new venue on retry. No private location/venue address is automatically copied to public information. An older event's saved venue name without a linked venue remains selectable without forcing migration or duplication. Existing resource selection/reservation/conflict checks remain authoritative.

Shows with entries use the same date/time editor as shows without them. Populate existing dates and optional start/end times. Saving only notes or other unrelated fields must not move any of the four event/entry-window timestamps. Use the stored event timezone and retain sub-minute precision when a displayed minute is unchanged. Optional blank start/end times represent all-day bounds for a new/explicitly changed period. Apply the permanent everyday-language standard in UI_Design.md. No wider redesign, admin activation, deployment or next milestone.

## Focused class editor correction — F72

Owner requires consistent Shows → Classes → Entries wording, including Edit Class and the linked Organisation → Shows → Show → Edit Class breadcrumb. Session describes facility hire or tuition only. Apply application-wide plain English immediately to new/changed screens; a comprehensive existing-wording review remains in the UX milestone.

Populate all saved class values and preserve exact unchanged instants in the stored show timezone. Legacy class types may be presented from their recorded discipline (show jumping/dressage/showing → Show Jumping/Dressage/In-hand); do not infer identifiers from a typed class name or rewrite existing data merely on viewing.

Classes with pending/confirmed entries remain editable. Descriptive changes do not require withdrawals. A genuine day/time change needs explicit organiser confirmation, remains within the show period, preserves the class duration, rechecks applicable ring/facility conflicts and notifies affected responsible participants using the existing synthetic notification queue. Entries, original agreement snapshots and fees remain intact; no automatic withdrawal, re-entry or refund. Existing capacity floors, booked resource and entry-condition protections remain. Future class-price changes do not reprice existing entries. Existing tuition amendment safeguards are unchanged. Stable internal tables/IDs are retained; no migration is needed for wording.

Shared validation follows UI_Design.md F72: distinct summary problems, relevant inline feedback, no arbitrary field attribution or duplicate JavaScript feedback. Admin lookup activation, M0-B and other existing gates remain outstanding; this instruction grants no merge, deployment or M8 authority.


## M7.5D organiser workspace presentation

Manage show opens an authorised organisation-only programme/entry workspace. Classes are ordered by actual time and ring; class selection, rider/horse search, genuine running order and supported printing retain context on record return. Duplicate names retain distinct record IDs and horse/booker context. An unassigned entry has no invented running position or individual start. Existing capacities, active holds, private/unpublished starts, agreed fees, membership/entry rules and protected editing remain unchanged. Club dashboards expose permitted applications, the existing 30-day renewal window, members/teams, future events and existing messages. First membership/event actions do not require premises or create facility reservations. No new roles, judging/steward workflow, finance or guided onboarding.
