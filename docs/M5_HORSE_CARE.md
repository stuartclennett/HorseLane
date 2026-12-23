# HorseLane — M5: Horse care, calendar and extended operations

**Owner-agreed scope:** 17 December 2026  
**Repository destination:** `docs/M5_HORSE_CARE.md`  
**Status:** formally owner-accepted for local development on 17 December 2026 (F59); M5 merge/main CI explicitly authorised. See M5_REVIEW.md §8 for acceptance and retained requirements. M6 implementation requires specification approval; hosted deployment remains gated.

## 1. Milestone purpose and roadmap

Deliver the day-to-day horse care, document, appointment and calendar features that make HorseLane useful to independent horse owners and organisations, whether or not their yards, service providers or event venues use HorseLane.

Revised milestone order:

| Milestone | Scope |
|---|---|
| M0-A | Local infrastructure (accepted) |
| M0-B | Hosted readiness (mandatory before hosted deployment; open) |
| M1 | Application foundation (accepted) |
| M2 | Identity and organisations (accepted) |
| M3 | Horses and livery (accepted) |
| M4 | Core record management (owner-accepted and merged; CI passed) |
| M5 | Horse care, shared calendar and extended operations |
| M6 | Facilities and public hire |
| M7 | Riding clubs and competitions |
| M8 | Finance, payments and subscriptions: financial foundations, manual transactions, Stripe, platform entitlements, reports/exports |
| M9 | Operational launch |

Resequence roadmap, decisions and forward references when M5 is authorised. Preserve historical reports, existing future requirements, commercial dependencies and outstanding launch/security/hosting gates. M8 combines finance and payments/subscriptions; platform subscription income must be distinguished from organisations' own transactions. M5 costs are informational and must not create financial postings.

Start only from an accepted, merged M4 baseline with CI passing. Reuse the existing PHP/MariaDB/InnoDB, Bootstrap, Country Estate/Lora, canonical horse/person identities, scope and permissions, directories, provider-category lookups, private media/storage, shared portal shells, formatting and migration/testing infrastructure. Do not introduce a framework, expensive dependency, duplicated record system or speculative expansion.

Deliver the approved milestone as one autonomous local package under F48, using the existing repository workflow. Specific routine schema/control/job implementation decisions are delegated to Codex. Material policy conflicts, system-level changes or new paid services require approval; consolidate genuine blockers and continue independent work. No physical computer/desktop control. No live email, real customer records/payments or deployment.

## 2. Common horse care record and continuity

A horse's care history consists of completed care records, linked documents and related due requirements/appointments. Use a common record with category-specific structured extensions, not an unrelated CRUD system for each category.

| Field | Requirement |
|---|---|
| Horse | Required, canonical identity or authorised existing local horse record |
| Care category | Controlled lookup; vaccination, farrier, dental, veterinary, worming treatment, worm egg count, other care, weight/body condition |
| Date | Date care was actually undertaken; do not confuse with booking or upload dates |
| Service provider | Linked permitted provider where applicable; optional for self-administered care/unknown historical details |
| Description | Short summary |
| Notes | Optional details |
| Cost | Optional actual amount, exact GBP representation, no ledger/invoice/payment posting |
| Next due date | Optional, manually entered |
| Attachments | Multiple optional supporting documents (§9) |
| Recorded by | Automatically recorded authenticated user, context and creation/edit timestamps |

Keep existing personal/organisation historical continuity, consent and scoped authority. Preserve original identity, recorded-by provenance, record dates and appropriate historical provider details. Edits require authorised capabilities and stale-write protection. Record consequential corrections/withdrawals without erasing legitimate history or creating duplicate canonical horses. Do not silently recalculate or replace existing dates when creating a new record.

### 2.1 Responsibility default — owner first

Typically the owner arranges and pays for their horse's care. This is the standard/default for both personal and organisation contexts. Where multiple owners/keepers exist, select a permitted appropriate responsible person if not unambiguous. A yard can optionally arrange care or be responsible for payment when agreed. No inference of yard responsibility from livery type, residency, staff appointment or creator of the record. Care arrangement responsibility and payer are independent, descriptive relationships, not authority grants, actual financial liabilities or automatic charges.

A customer with no HorseLane account must remain manageable by their yard; use authorised existing local person/customer records, not a compulsory login. Where a customer later activates or links a horse record, preserve record IDs and history under the existing linking/consent mechanism.

### 2.2 Shared care history, permissions and privacy

The target is one care history wherever a horse identity and permissions are established, not a copy in each portal.

- Owners and permitted keepers/borrowers/sharers can record and view care within granted capabilities; loan/shared status alone does not confer new rights.
- Authorised yard staff can record and view relevant resident-horse care requirements, treatment history and operational instructions within organisation/location scope, and the authorised owner can view the relevant care record. Allow permitted historical entries for non-user customers. An organisation's relationship with a person alone does not grant unrestricted access to all their horses.
- Distinguish shared operational care facts from private notes, financial costs and documents. Shared care summaries should not automatically expose private cost, account/billing references, unrelated provider information or documents containing personal/payment details. Use explicit appropriate document visibility/grants and existing permissions rather than indiscriminate sharing.
- Respect existing independently created horse records and explicit linking/identity consent. Do not infer legal ownership, merge by name/passport, silently share unrelated tenant history or broaden any authority because of this feature.
- On departure/revocation retain legitimate authorised historical records and the owner's existing accessible horse care history; the former yard must not see subsequent new private care, contact changes, appointments or documents merely because it retains old records. Historical attribution remains meaningful without a link to a now-inaccessible record.
- Use current M4 linked-person contact authority (including appropriate emergency information) for operational contact details, not a manual current-contact snapshot synchronisation workflow. Preserve historical snapshots where appropriate for past reports/provider attribution.

Document the capability/field visibility mapping and test it. Do not build a new ownership-transfer or dispute-resolution subsystem. If existing rules cannot support an important shared-care path without a material authority decision, isolate it and raise the precise blocker.

## 3. Vaccinations

The owner supplied actual passport column headings: Date, Place, Country, Vaccine Name, Vaccine Batch Number, Vaccine Diseases, Name of Vet, Practice Stamp. Use these as the specialist record requirements; no invented mandatory passport fields.

| Field | Requirement |
|---|---|
| Horse/date | Common record; actual administration date |
| Place | Location of vaccination, optional descriptive text or permitted location reference |
| Country | Default United Kingdom on new entry; editable |
| Vaccine name | Text |
| Vaccine batch number | Text, preserves exact value |
| Vaccine diseases | Multi-select controlled lookup |
| Name of vet | Named practitioner; use provider contact if available, otherwise historical descriptive name |
| Veterinary practice | Linked veterinary service provider; use appropriate provider category |
| Practice stamp information | Relevant practice name/address/contact via linked provider; retain appropriate historical attribution |
| Next due date | Manually entered, optional |
| Cost/notes/document | Common record; optional scan/photo/PDF of passport entry |

Initial disease categories: Equine influenza, Tetanus, Equine herpesvirus, Strangles, Other (extend lookup centrally; other description if needed). Allow multiple diseases for a vaccine. No automatic vaccination interval or competition eligibility calculation, no electronic replacement of the official passport stamp/signature, no claim of official verification. Support historical/incomplete records without fabricating information.

## 4. Farrier care

Specialist fields in addition to common record:

- Farrier (linked provider).
- Work undertaken: Trim, Shoeing, Reshoeing, Remedial work, Other.
- Feet treated: front, hind, all four, or individual hoof/hooves; explicit left/right/front/hind selection where useful.
- Shoe type (optional descriptive text).
- Observations: hoof condition, problems/recommendations.
- Next due date manually entered.

One appointment may cover multiple horses, generating separate completed care records (§10). Do not force the same treatment or cost onto all horses.

## 5. Dental care

- Practitioner: provider or named practitioner linked to dentist/vet category where applicable.
- Reason: Routine examination, Problem, Follow-up, Other.
- Findings; treatment undertaken.
- Sedation administered: Yes / No / Unknown.
- Recommendations and optional manually entered next due date.
- Attach original dental chart/report where available; no full tooth-chart editor in M5.

## 6. Veterinary care

- Veterinary practice and named vet.
- Visit type: Routine, Injury, Illness, Emergency, Follow-up, Other.
- Reason for visit, findings/diagnosis, treatment undertaken.
- Prescribed medication and aftercare instructions (descriptive, as supplied by practitioner).
- Follow-up/next due date, manual.
- Outcome: Ongoing, Resolved, Other.
- Optional reports, photographs and receipts.

Provide a simple ongoing condition/case association for related visits, e.g. a lameness investigation with several veterinary visits. Suggested minimal implementation: horse, descriptive condition/case title, optional notes, open/closed status and dates; care entries can be linked to the case. Existing standing profile conditions remain useful; avoid requiring a separate case for every routine visit or introducing a clinical workflow system.

Record what the user/practitioner supplied, not diagnosis, prescribing, medication calculation or treatment recommendations. No automated clinical advice.

## 7. Worming and parasite management

Separate categories using the common record:

| Worming treatment | Worm egg count / test |
|---|---|
| Date administered | Sample collection date |
| Product name | Linked laboratory/provider |
| Active ingredient | Report date |
| Dose administered, as recorded (text preserves units) | Reported result and units, preserving lab data |
| Batch number | Laboratory interpretation |
| Reason for treatment | Recommendations as supplied |
| Next due date | Next test due date |
| Supporting documents | Laboratory report |

No automatically calculated dose, recommended product, interpretation or worming schedule. Due dates and instructions are recorded as supplied.

## 8. Other care and weight history

Use common care-record fields for physiotherapy, equine massage, saddle fitting, nutrition consultation, grooming/clipping, general health observation and other care. Category list extensible; do not invent specialist fields for every service.

Weight/body condition has optional structured measurements and date:

- Weight in kilograms, positive value.
- Method: Weighbridge, Weight tape, Estimated.
- Body condition score with explicit recorded scale; validate within the selected scale. Do not calculate a score or imply clinical assessment.
- Notes.
- Chronological measurement history. A weight trend chart is desirable using existing UI capabilities if straightforward, but an advanced clinical chart/dashboard is not required for M5 acceptance.

Provider selections use the M4 controlled category lookup and filter according to the applicable care category (e.g. farrier only for nominated farrier; vet or dentist for dental where appropriate). Support historical descriptive practitioner names and manually recorded self-care without forcing a fake provider. Preserve the recorded historical provider even if renamed/deactivated. Do not expose another person's unrelated private provider directory or account reference.

## 9. Care documents and attachments

The owner commonly receives dental charts, vet reports and lab results as PDFs. Original dated files should be stored rather than recreating practitioner forms. Do not use the owner's real example report as a fixture, upload it to the repository or extract real personal/payment information into development data.

| Field | Requirement |
|---|---|
| Horse | Required |
| Service provider | Linked permitted provider when known; no fabricated provider for genuinely unknown historical material |
| Document date | Date of report or treatment, distinct from upload date |
| Document type | Controlled lookup: Dental chart, Veterinary report, Vaccination record, Laboratory results, Invoice/receipt, Other |
| Title | Editable meaningful description |
| Attachment | PDF or supported raster image |
| Related care record | Optional, must correspond to the horse and legitimate provider/context |
| Notes | Optional |
| Uploaded by/date | Automatic attribution |
| Visibility | Authorised private/shared care scope, explicit and clear |

A document may be uploaded directly from a horse's document history by choosing the horse, provider, date and file, without completing a detailed treatment record. Support more than one document per care record. Show permitted filters/retrieval from horse history, category, linked care record and relevant horse/provider history. Preserve ordering and provider attribution; no automatic invoice creation from documents.

### 9.1 Storage/security boundary

Extend existing private local media/storage patterns for document files, distinct from processed primary photographs. Preserve original PDF bytes, and appropriate original image attachment contents; no rasterising or altering signed reports. Validate supported type/size and file structure using available safe mechanisms, reject mismatched/unsupported/encrypted or unsafe file content where applicable. Initial engineering default: up to 20 MiB per PDF/document (actual bounded limit subject to installed PHP capabilities; do not change Wamp/system settings without approval), existing safe image limits for image attachments. Document actual behaviour.

Store outside public roots with opaque server-generated identifiers and environment separation. Authorise every upload, read, download, replacement, association and archive. Serve original PDFs as authenticated downloads with safe filename handling, correct content type, attachment disposition, no sniffing and private/no-store policy. Do not execute or expose PDF active content, embed it as trusted same-origin application content, or give public links. No OCR, parsing of clinical content, external upload/scanning service, or automatic document-to-care conversion in M5. Do not claim file-type validation guarantees malware-free PDFs; production scanning/handling limits and recovery capability remain a hosting/launch review item.

Do not log document content, original sensitive filenames or inaccessible record details unnecessarily. Do not include attachments in reminder emails. Use existing scoped media and failure-cleanup rules, keep runtime files out of Git, preserve previously uploaded data, and never destructively purge unrelated files. Use fictional PDF examples in UAT and tests.

## 10. Appointments and due requirements

Distinguish completed care, the next care due date, and a booked appointment:

- A completed record is an actual event in the past.
- A due requirement represents an outstanding expected care date entered by a user/practitioner. It is not a confirmed appointment.
- An appointment represents an arranged date/time and may service one or several horses/due requirements.

Use an explicit association rather than duplicating dates/events and histories across portals.

### 10.1 Appointment record

- Title, category/type, optional notes.
- Date, start time/end time or all-day date; support appropriate time zone and validate end not before start.
- Horse(s), relevant rider/customer where appropriate.
- Provider/practitioner where applicable.
- Venue/location (existing permitted operated, personal or external venue, or descriptive external place when no directory record exists).
- Nominated organiser/responsible person; owner default for horse care, optional agreed yard arranger.
- Status: Scheduled, Completed, Cancelled; allow reschedule and track relevant history.
- Optional reference to due requirement(s) for the relevant horse/category.

Create, edit, reschedule, cancel and view from the relevant horse/care record, calendar or yard overview. Provide direct `Record completed care` action that prefills permitted values. Completion requires user confirmation and actual per-horse outcomes, not automatic completion at scheduled time.

### 10.2 Multi-horse appointments

One shared appointment instance for, e.g. a farrier visiting three horses. List participants; create separate per-horse care records with a common appointment/provider reference when completed. Reuse shared values; allow per-horse treatment, date, notes, cost, next due date and outcome. Do not multiply an appointment-level charge onto each horse or assume every horse has completed care. Support completing some horses while others remain outstanding or are cancelled, without duplicate records on repeated submission.

### 10.3 Due lifecycle

Show upcoming, due today, overdue, completed and cancelled/rescheduled requirements. Actual care can resolve a linked requirement and establish a new next due date; validate the correct horse/category and avoid cancelling unrelated requirements. A planned appointment does not by itself resolve the requirement. Avoid duplicate outstanding reminders when a due requirement has an appropriate linked appointment. Cancel/reschedule pending reminders as appropriate, not the underlying historical record. An unrelated new care entry must not silently resolve an outstanding requirement.

No automatic clinical scheduling, mandatory repeat intervals, vaccination/competition rule calculations, bookings, holds, facility capacity or payment workflows in this milestone.

## 11. Shared calendar

A **single reusable calendar** is essential. Use a common view/component and scheduling source/projection for both portals. A shared architecture does not mean a global publicly visible calendar. Authorise every entry and associated link according to the viewing context.

### 11.1 Views

| View | Purpose |
|---|---|
| Month | Overview and planning, all-day and timed entries |
| Week | Detailed scheduled activities, appointments and shifts |
| Agenda | Chronological upcoming events and due requirements |

Provide today, previous/next period, date navigation, view selector, meaningful event links and responsive layout. On narrow screens allow practical week/agenda presentation. Textual category labels and non-colour cues accompany colour (owner requires accessible contrast). Show dates using existing UK formatting and 24-hour times, handle all-day dates and Europe/London daylight-saving transitions correctly.

### 11.2 Event sources

Display authorised source records rather than creating a second manually maintained calendar-event copy for each appointment/due record. Where a care appointment resolves a due requirement, display the relationship clearly. Keep manually entered external events distinct from future platform-derived bookings/entries; no assumption that an external booking was made through HorseLane.

Sources in M5:
- Scheduled care appointments and outstanding care due dates.
- Personal manually entered activities: riding lessons, school hire, competitions, clinics and other events at HorseLane or non-HorseLane venues.
- Authorised organisation operational appointments/manual events.
- Authorised staff rota shifts (§13), within the organisation/staff context.

Manual event minimum fields: title/category, date/time or all-day, optional end, venue/location/name/address or details, horse(s) and participant(s) where relevant, notes, optional reminder eligibility, permitted personal/organisation scope and cancellation state. A non-HorseLane venue or organiser does not need an account. Recording an external event does not create a real reservation, entry, invoice or external calendar share.

Prepare reusable source integration for future M6 facility bookings and M7 riding club/event/class entries. When those modules exist, confirmed appropriate customer/rider bookings and event entries must appear and generate reminders through the same service, without duplicating a manual record or creating a separate notification scheduler. Do not implement M6/M7 booking/competition modules now. A rider with no registered horse can still record an event; a horse owner may have events at any venue worldwide.

### 11.3 Scopes and filters

- Personal calendar: show current authorised personal events, owner/keeper care requirements and appropriately shared yard appointments; horse filter, event-category filter and agenda.
- Organisation calendar: owner default all locations; location filter, horse/customer/provider/category filters where relevant. Staff only see their permitted locations/appointments and appropriately authorised rota information. Premises-free club/organisation events must not require a location when not applicable.
- Shared appointment appears in eligible personal and yard views from one source record. Do not copy unrestricted private personal events into organisation calendars or other tenants. Do not expose private event notes, rider/customer contacts or rota staffing details through a calendar projection.
- Clicking a source opens the authorised detail; unavailable historical references remain neutral, not an access bypass.

## 12. Central notification and reminder service

The owner confirms fixed standard notification periods, internally adjustable:

- **7 days before** the event/due date.
- **1 day before** the event/due date.

Do not expose per-user or per-event custom lead-time configuration in M5. Allow optional email reminder opt-out, and normal notification state (read/dismissed). Rescheduling means changing the underlying planned event/due date, not inventing a new clinical date from a dismissal. Provide appropriate dismissal/acknowledgement without cancelling actual care. Keep configurable internal offsets and document common logic. Suggested routine default: local calendar days at a consistent configurable daytime hour (e.g. 09:00 Europe/London), rather than fixed 24-hour multiples across DST.

### 12.1 Reminder sources and recipients

Use the shared service for care due dates, scheduled care appointments, manually recorded riding/competition/venue events and future bookings/competition entries regardless of whether venue/organiser uses HorseLane. Staff-rota reminders are not required in M5.

Send/show reminders to the relevant authorised rider/account holder or nominated responsible person, not every staff member/customer/linked tenant. Default owner arranges/pays for care; only nominate/notify yard arranger when applicable. Multiple horses in one visit should produce sensible grouped notifications for the same authorised recipient instead of repeated identical appointment emails. Do not disclose other customers' horses or private notes when grouping. No automatic email to unrelated practitioners, non-user emergency contacts or unverified recipients. Respect existing verified/approved recipient identity, contact-sharing and opt-out policies at delivery.

### 12.2 Delivery lifecycle

- In-app notification centre/dashboard plus email channel. Local implementation uses existing synthetic transport only. No live SMTP/Brevo, push or actual customer mail.
- Run a reusable CLI/background scheduled-worker entry point, independent of user logins; document the future Plesk Scheduled Task integration, but do not register/change OS or hosting tasks without explicit approval. Verify by invoking the worker in isolated local testing.
- Persist pending/reminder outcome, source/revision, authorised recipient, channel and offset; enforce idempotency/deduplication even when jobs rerun or overlap. Use existing database/queue primitives, not a new external service. Retry safely on failures; record uncertain delivery separately rather than claiming impossible exactly-once email delivery.
- Reschedule updates outstanding reminders, cancellation/completion/revocation prevents future sends, and actual delivered history remains auditable. Recheck source status, recipient entitlement, opt-out and current scope at execution, not merely at creation. Use safe time-zone/date handling, including worker downtime and date changes. Proposed routine default for late-created events: schedule only future reminder offsets (and display near/overdue events immediately in portal); avoid flooding users with historical catch-up emails.
- A linked appointment and due requirement should not generate duplicate reminders for the same practical care action. Preserve overdue requirement if appointment is cancelled or fails to complete.
- Notification payloads are minimal: event type/date/time, permitted title/horse, and link to authenticated portal (no secret-bearing URLs, sensitive clinical notes, private attachments or payment information). Protect private mailboxes and audit logs. Test rendering, schedule state, deduplication, cancellation, completion, opt-out and privilege revocation using synthetic time/transport.
- M0-B, real-data/logging privacy and email transport/operational monitoring/recovery remain launch prerequisites.

## 13. Simple staff rota (bounded extended operations)

Owner considers a rota useful but not granular daily yard-duty management. Implement a straightforward schedule of staff shifts as part of M5; the following is the proposed minimal implementation, not HR/payroll software.

- Reuse existing staff/Directory records and location-scoped authorities; no duplicate people.
- A shift: staff member, organisation, applicable location (where relevant), date, start and finish, optional notes.
- Support creating, editing, cancelling and listing shifts; correct time/date validation, overnight shift handling if applicable. Warn about obvious overlapping shifts where straightforward; no automated staffing optimisation or complex scheduling engine.
- Organisation owner/permitted rota manager can manage allowed staff/location shifts; authorised staff can view their own shifts. Broader staff rota access follows capabilities, never implied by job title or membership. No publication to personal customer calendars/public users.
- Reuse shared week/agenda calendar and location filters; all permitted locations by default for owner. Keep staff rota distinct from rider bookings and horse care appointments.
- No timesheets, clock-in/out, payroll, holiday approvals, weekly contract hours, recurring-pattern engine, daily chore allocations, haynet/mucking-out assignments or feeding rotas. If repeating a shift is trivial, a copy action is sufficient; no requirement to implement recurrence in M5.

## 14. Portal experience and yard care overview

### Personal portal

Horse detail has a clear Health & care area with chronological history, categories, treatments/documents, upcoming due dates, Record care and Arrange appointment actions. Provide an obvious personal Calendar entry. Core horse/profile editing remains separate, optional care details manageable without huge forms.

### Organisation portal

Provide Horse care overview for resident horses and authorised relevant history, with a concise overdue/due soon/upcoming summary (e.g. overdue, next 7 and next 30 days) and actionable list. Default all permitted locations; filter by location, horse/customer, category, provider, date/status and responsibility where appropriate. Distinguish owner-arranged from yard-arranged work; information visibility is not an assignment to staff. From a horse/overview, view record, arrange appointment, record completion or upload document if permitted. Provide obvious Calendar and Staff rota access without duplicating sidebar navigation.

Use real-world equestrian wording, realistic fictional fixtures, existing Country Estate styling, Lora, breadcrumbs, distinct list/detail/edit views, same horse cards, intuitive clear primary actions, collapsible optional sections, shared responsive widths and sticky-footer/layout conventions. No redundant tabs, context-switch requirements, data-entry duplication or unnecessary confirmation steps. Keep user-facing dates in UK format and distinguish statuses with text/non-colour cues. Search clearing restores permitted unfiltered results (retains unrelated filters).

## 15. Implementation boundaries, tests and handover

- Additive, reviewed MariaDB InnoDB migrations; preserve existing data, canonical identities, grants, prices, contact/profile history, residency, providers and uploaded media. Follow local recovery/snapshot/CI procedures; no destructive reset of manual data. Keep historic reviews intact.
- Existing F48 routine authority: scoped local migrations/test fixture management, established CLI/headless testing, milestone branch commit/push and CI fixes. Suggested branch `codex/m5-horse-care`. No main merge, deployment, live transports, subsequent milestone or system configuration changes without separate approval. Physical desktop control is prohibited absent explicit permission.
- Reuse existing private storage, provider lookups, records and security framework; no unsupported broad capability changes. Preserve TLS/session/CSRF/Origin, prepared statements, scoped queries, audit/privacy and role/location restrictions. No secret URLs, real report fixture, credentials, uploads, synthetic codes or logs in source.
- Run targeted tests throughout and one consolidated regression/CI pass on both supported MariaDB versions. Record honest headless/manual/accessibility limitations, including prior outstanding requirements. Use synthetic controlled time and mail to test schedules deterministically.
- Produce concise `docs/M5_REVIEW.md` and one practical private UAT walkthrough (realistic fictional names, direct URLs, exact accounts and expected outcomes, no private information in repository). Group by practical workflows rather than asking owner to manually reproduce technical abuse tests.

### Acceptance criteria

| ID | Expected outcome |
|---|---|
| M5-01 | Independent personal horse and authorised organisation horse care histories support common optional fields/categories, permissions, date formatting and continuity; owner is default arranger/payer, optional other responsibility supported. |
| M5-02 | Vaccination fields reflect supplied passport headings, multiple diseases, exact batch value, provider/practitioner and historical attribution, entered next due date. No fabricated stamp or automated clinical schedule. |
| M5-03 | Farrier, dental, veterinary/case, worm treatment/test, other care and weight/body condition records can be created/viewed/edited with appropriate specialist fields and provider choices. |
| M5-04 | Original dated PDF and image documents attach to horse/provider with or without a care record; multiple attachments, type/size checks, private authorised download and cross-scope rejection work. |
| M5-05 | An appointment can cover several horses and be partially or fully completed into individual care histories without duplicated records or assumed charges. Rebooking/cancellation retains history and due state. |
| M5-06 | Personal and organisation month/week/agenda show the same authorised source instances, manual external events regardless of venue membership, due requirements and proper location/horse filters; no unrelated private event leakage or simulated booking claims. |
| M5-07 | Synthetic in-app/email reminders at the internally configured 7-day and 1-day offsets function without user login. Idempotency, overlapping jobs, reschedule, cancellation, completion, due/appointment deduplication, opt-out and scope revocation are tested. No real delivery. |
| M5-08 | Yard overview highlights actual upcoming and overdue requirements, respects location and responsibility, and permits authorised shared care with owner continuity through departure/linking under existing rules. |
| M5-09 | Minimal staff rota works for permitted organisation/location management and staff's own shift visibility without payroll/chore tracking or revealing staffing details to customers. |
| M5-10 | Existing M2–M4 regression/security tests and current M5 tests pass on both MariaDB targets, migration/data preservation verified, responsive UI and available accessibility checks recorded, source/credential review clean. |

Suggested grouped owner UAT: (1) horse vaccination and document, (2) farrier/dental/vet and worming/other care history, (3) multi-horse appointment and responsible party, (4) personal external event/calendar and synthetic reminders, (5) yard care overview and appropriate shared history, (6) staff rota. Keep guide short and practical. M5 remains unaccepted until owner review.

## 16. Explicitly deferred

- Granular daily yard duties, feeding/cleaning/haynet/rota chore allocation; not a version-1 requirement. Individual stable/paddock allocation, advanced physical capacity, waitlists and resource optimisation remain deferred.
- Clinical diagnosis, treatment recommendations, prescriptions/doses, medical automation, automatic vaccination competition eligibility, detailed dental charting, medication scheduling and advanced analytics. Record supplied facts only.
- Full facility booking/public hire, competition entry, memberships, team communications, scoring, external shared calendar sync, public publishing.
- Finance, ledger, expense/invoice/charge generation, payments, Stripe integration, subscriptions, commercial limits, accounting exports. M5 optional care cost is informational; no inferred payer obligation.
- Advanced HR/rotas, payroll, timesheets, push notifications, real emailing, document OCR/clinical analysis/external file processing, broader marketplace or account-management features.
- Hosted deployment, real data, live payment/mail and changes to local system, database accounts/privileges or logging policy without approval. M0-B and all inherited launch/privacy/coverage gates remain in force.

Stop at verified M5 branch and consolidated UAT handover. Do not merge or begin M6 until the owner accepts.

## Owner UAT refinement requirements — F58

Add Care Record must show its selected category and a clear way to update category-specific fields while retaining common entries, without saving. Record completed care uses an explicit per-horse completion/cancellation outcome and submission; remove the additional confirmation checkbox. Preserve actual-date/content validation, per-horse authority, transaction locking and duplicate-record protection. Clinical veterinary outcome is independent of appointment completion outcome.

Apply UI_Design.md F58 field-specific accessible validation and all-permitted collection defaults throughout both portals. A calendar opened from primary navigation must not inherit the current horse; explicit filters and normal displayed periods are preserved. Owners default to all permitted locations; scoped staff never gain unassigned locations.

The staff shift selector must include all active eligible staff, including location-scoped staff when organisation-wide management browses all locations. Saving still requires an eligible assignment at the selected location; site-assigned staff cannot receive an organisation-wide or unrelated-site shift merely by appearing in the candidate list. Organisation sign-in auto-enters a sole accessible organisation without narrowing location scope; retain multi-organisation choice/switching and authorised intentional return links.

## M7.5C calendar presentation amendment

The shared personal/organisation Calendar retains Month, Week and Upcoming agenda, default permitted horse/location scope and every existing date/category/provider/customer/responsibility/search/status control. Secondary filters are collapsible with explicit Apply/Cancel/Clear and accessible retained-input errors. Week uses a Monday-first strip, one date context, today/event/selected-day cues and a grouped local-date agenda. Day selection toggles back to the full week; navigation and detail returns preserve filters. Separate overdue care from future work and retain all-day/cross-month dates. Arrange appointment and Add external event remain protected existing workflows; a recorded external event does not become a HorseLane reservation. No care, access, notification or completion policy changes are authorised by this visual amendment.
