# HorseLane — Product and Functional Specification

**Version:** 1.1  
**Date:** 15 December 2026  
**Status:** Agreed product baseline, including confirmed platform and hosting direction; detailed module design remains in progress.  
**Audience:** Product owner, developers and Codex.  
**Primary domain:** `horselane.co.uk`

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Purpose and interpretation

HorseLane is an online equestrian management platform for livery yards, riding clubs, competition venues and individual horse owners. It supports businesses and individuals independently, with optional integration when both parties use HorseLane.

This specification is the starting point for design and incremental development, not a declaration that every feature is ready to implement. No implementation has been undertaken as part of this specification.

### 1.1 Requirement status

- **Confirmed:** A product decision explicitly agreed during specification discussions, or a necessary restatement of that decision.
- **Proposed:** A suggested implementation approach, feature or default that is not yet explicitly agreed. Validate before treating it as a fixed requirement.
- **Open:** A decision that needs further product or technical design.
- **Deferred:** Intentionally outside the initial scope, but potentially relevant to future development.

Unless otherwise marked, the numbered product requirements in sections 2–13 are the confirmed functional baseline. The confirmed M0 foundation direction and policies in M0_RESPONSE.md supersede earlier proposal status where explicitly identified below and in DECISIONS.md. Remaining conceptual fields, detailed mechanisms and future milestones are proposed unless confirmed. The owner accepted M0-A/M1 and subsequently authorised local M2 under F42–F47, subject to schema/security prerequisites and separate system-change approvals. Hosted deployment remains unauthorised. Examples are illustrative and do not prescribe prices, UI layouts or real business policies.

### 1.2 Product objectives

- Run a livery yard, riding club or venue through a single organisation management portal.
- Give individual users one personal portal for all their equestrian relationships and records.
- Allow horse owners to activate additional independent horse management functionality without migrating data or creating a second account.
- Support non-users and guests as first-class customers, without requiring them to register for HorseLane.
- Preserve authorised historical records when people leave yards, clubs or other organisations.
- Reuse common services across business activities while allowing specialist functionality to evolve separately.
- Avoid turning HorseLane into a full accounting package or requiring every equestrian business to adopt the platform.

## 2. Domain and application structure

| Address | Purpose | Status |
|---|---|---|
| `horselane.co.uk` | HorseLane public marketing and corporate website | Confirmed |
| `www.horselane.co.uk` | Marketing website alias | Proposed |
| `my.horselane.co.uk` | Universal personal portal, including optional full horse-owner features | Confirmed |
| `app.horselane.co.uk` | Organisation management portal for all business activities | Confirmed |
| `admin.horselane.co.uk` | Internal HorseLane business/platform administration | Confirmed |
| `book.horselane.co.uk` | Public organisation pages, facility bookings and event entries | Proposed hostname; public functionality confirmed |
| `horselane.uk` | Registered secondary domain, proposed redirect to primary domain | Registered; redirect proposed |

`horselane.co.uk` and `horselane.uk` have been purchased. The `.com` domain is held by another party; it is not part of the architecture.

There are no separate customer-facing `yard.`, `rc.`, or `accounts.` applications. Yard, club and venue management are modules within `app.`. Personal account settings belong within `my.`; business account management, finances, staff and subscriptions belong within `app.`. Internal HorseLane administration belongs within `admin.` and is not accessible to ordinary organisation administrators.

Shared authentication and application services may be deployed behind the scenes. A public API hostname is not yet required or agreed.

The corporate marketing website must be capable of independent hosting, isolated from operational applications and their private data. Transactional public organisation pages require a separately secured application surface; the exact hostname and deployment arrangement remain open.

## 3. Fundamental product rules

**HL-001 — Independent operation.** A yard can operate without any riding club, venue module or personal horse subscription. A riding club can operate without premises. A horse owner can use HorseLane without belonging to any HorseLane-enabled organisation. A venue can operate without liveries.

**HL-002 — Optional integration.** Integration reduces re-entry and enables authorised access, but must never be required to conduct ordinary equestrian activities.

**HL-003 — One identity, multiple roles.** A registered person can simultaneously be an organisation owner, staff member, club member, livery customer, horse owner, competitor and visiting customer. Roles are scoped to their relevant organisation, operational unit or relationship.

**HL-004 — Guests and non-users.** Organisations can manage people who have never registered and who may never register. Public bookings and competition entries must support guest customers. Registration is not a condition of public participation.

**HL-005 — Historical continuity.** Ending a relationship does not erase its records. Authorised personal historical information remains available until the individual closes their account, subject to applicable lawful retention and privacy requirements.

**HL-006 — No duplicated user journey.** Activation of full horse management uses the same identity, same portal and existing authorised records. It is not an import/export migration.

**HL-007 — Scoped access.** Membership, residency, ownership, employment, bookings and financial obligations are distinct relationships. One does not automatically imply another or confer unrestricted access.

**HL-008 — External businesses.** Individuals and organisations must be able to record relevant activities, expenses and relationships with businesses that do not use HorseLane.

## 4. Organisation, activities, locations and facilities

### 4.1 Organisation

An organisation is the overarching administrative entity. It may be a commercial business, informal club, committee-run association or other equestrian operation. It does not have to be incorporated or own physical premises.

An organisation is the sum of its activities, locations, facilities and people. Initial supported business activities are:

- Livery management.
- Riding club management.
- Competition venue management.

An organisation may operate any combination of these activities. A competition venue and livery yard may be the same physical business. An arena does not by itself require a separate venue business subscription.

Each business activity type attracts its own subscription. Location-based subscription limits and higher tiers (for example five or more locations) must be possible; prices and thresholds are not yet fixed. Whether multiple separately managed activities of the same type require separate subscriptions remains open.

### 4.2 Locations

An organisation can have zero, one or multiple operational locations. Clubs without a permanent base must be supported. A location belongs to its organisation and may support more than one business activity. A physical site must not need to be duplicated merely because it supports both livery and venue operations.

Facilities and livery operations are managed per location. The organisation can access an organisation-wide view and drill down to an individual location. The same customer may have horses at multiple locations; location-scoped customer lists are derived from horse/livery relationships rather than duplicating customer records.

Proposed location capabilities include address and contact information, local staff assignments, facility management, occupancy, maintenance, bookings and location-level financial reports.

### 4.3 Facilities

Each facility is an individually identifiable resource belonging to a location. Examples include indoor arenas, outdoor schools, dressage arenas, show rings, horse walkers, horse showers, stables, grazing paddocks, round pens and clubhouses.

Facility setup must be performed separately for each location. The administrator selects facility types and quantities on a single location-specific configuration page. Selecting two outdoor schools creates two facility records, allowing each to be named and managed separately (proposed implementation detail).

A facility may be used by multiple activities within the organisation. A ring used by a venue for competitions may also be used by resident liveries at other times.

Not all facilities are bookable or publicly available. Access restrictions, booking configuration and capacity belong to the individual facility.

### 4.4 Organisation onboarding

The initial setup workflow is:

1. Create or sign in to HorseLane.
2. Create the organisation and its administrative/contact details.
3. Select the first business activity: livery yard, riding club or venue.
4. Configure a single initial location where applicable. A premises-free club can skip this step.
5. Select facility types and quantities for that location.
6. Configure the appropriate subscription.
7. Enter the organisation portal; add further activities, locations and facilities subsequently.

Inviting staff and applying role templates during onboarding is proposed; it should also be possible later. The exact order of commercial activation and configuration is open.

## 5. People, accounts, relationships and staff

### 5.1 Identity and registration

A person record and an authentication account are distinct concepts. An organisation can create a person record without the person having a login or a HorseLane subscription. A person may remain unregistered indefinitely.

A registered customer receives standard personal portal access without purchasing full horse-owner functionality. Account activation must securely associate appropriate existing records with the verified individual. A previously registered person should be able to join further organisations without creating another account.

Confirmed foundation model: maintain organisation-scoped contact records with controlled links to verified platform identities. Do not expose a global directory of private people or automatically merge records solely because names or email addresses match. Invitations, identity verification, conflict resolution and audited reconciliation of duplicates require detailed design.

### 5.2 Relationships

The model must distinguish at least:

- Livery customer and individual horse residency/livery relationship.
- Riding club membership.
- Facility visitor and individual booking.
- Event participant, competition entrant, rider or handler.
- Organisation staff, official, committee member, contractor or volunteer.
- Horse owner and authorised person (detailed ownership/care permissions open).

Ongoing relationships can begin and end without affecting unrelated relationships. A return to a former yard or club must preserve separate historical periods. Occasional visitors and entrants must not be treated as liveries or members merely because they have a transaction with the organisation.

A person paying for a competition entry may be different from the rider or horse owner. The proposed identity design must accommodate parents, children, representatives and team managers without requiring every participant to have a login.

### 5.3 Staff and officials

All organisation activities have people fulfilling operational roles. Examples include:

| Livery | Riding club | Venue |
|---|---|---|
| Owner, yard manager | Chairperson, secretary | Venue manager, event manager |
| Groom, yard assistant | Treasurer, membership secretary | Ground staff, maintenance staff |
| Freelance groom, instructor | Team manager, volunteer | Steward, booking administrator |

The concept of staff must not assume paid employment. Roles and duties may be fulfilled by volunteers, contractors, officials or employees.

Proposed permission model: configurable role templates with grants at organisation, business activity, location and operational group (such as team) scope. Job titles must not be used as the sole determinant of access rights. Detailed permissions, invitations and staff lifecycle remain open.

### 5.4 Confirmed shared/loan arrangements and represented juniors

**Confirmed (15 December 2026, owner response §5):** Support multiple owners and loan arrangements without duplicating a horse solely because it has multiple owners/keepers. Record effective dates, historical arrangements, agreement documents and descriptive work/cost responsibilities. No mandatory chore rotation, automated daily allocation calendar or automatic cost split is implied. Explicit access grants are required; sharing or loan status does not expose private financial/personal records. Authority to amend, transfer or terminate arrangements, joint approval and disputes remain open (D03/F19).

**Confirmed (15 December 2026, owner response §5):** Minimum age for independent HorseLane account access is 16. Under-16 riders/members may participate through a parent or authorised guardian operating on their behalf, including memberships, entries and payments; this is not a minimum club-membership or competition age. Keep rider, member, horse owner, account holder and payer distinct; no child account or fake shared login is required. Verification, consent, guardian disputes, visibility and transition to independent access at 16 remain open (D03/F20).

## 6. Personal portal and horse management

### 6.1 Standard personal portal

`my.horselane.co.uk` is the universal personal portal for registered users, including people who have not activated full horse management. Standard access is included as a platform feature and does not require a paid personal subscription.

From one portal an individual can manage multiple horse-related organisations and access their authorised current and historical records, including:

- Horses associated with their organisation relationships.
- Livery arrangements, rent, service charges, invoices and payments.
- Club memberships, payments, competition entries and results.
- Organisation notifications and relevant bookings.
- Personal account settings, application activation and data takeout.

A consolidated calendar, notifications inbox and document library are proposed supporting features. Exact interaction and editing permissions for each record type are open.

### 6.2 Full horse-owner activation

A registered individual can opt in to full horse management through the same `my.` portal. Their existing identity, linked horses and authorised records are retained.

The full feature set is not yet specified. Proposed areas include independent horse records, healthcare, farrier/dentist/vet history, exercise and training logs, horse expenditure, diary and reminders. The individual must be able to record expenses and activities involving external providers. The commercial terms and precise free/full feature boundary are open.

### 6.3 Horse location and onboarding

Each horse has its own location, rather than inheriting a single location from its owner. One owner may keep horses at different locations of one organisation or at entirely different organisations.

New horse onboarding includes a **Pick location or join new livery yard** step:

- Offer locations for organisations with which the owner already has the appropriate livery relationship/access.
- To use a location at a new HorseLane organisation, the owner must first join that organisation through the appropriate approved process.
- Support privately kept horses and horses at yards that do not use HorseLane. Proposed: allow free-text external yard details or an external location record.
- Retain location history when a horse moves; do not require the owner to recreate the horse record.

A location selection must not bypass the yard's approval, capacity or commercial agreement requirements. Proposed: distinguish requested placement from confirmed residency.

### 6.4 Residency versus commercial livery

A horse can reside at a location without paying livery rent. Yard owners may keep their own horses at their own yard. These horses may occupy stables, use grazing and facilities, consume supplies and appear in operational records without a commercial rental agreement or self-invoice.

Horse identity, ownership, location history, stable allocation and commercial livery agreement must therefore be separate concepts.

## 7. Livery management

### 7.1 Livery packages

Yard owners define their own packages. Typical names are DIY, Part Livery and Full Livery, but their meaning is entirely configurable; there is no hardcoded list of what any package includes.

A package may include or exclude stable use, grazing, facility access, hay, straw, feed, turnout, bringing in, mucking out, rug changes, exercising, holding for farrier and other services. Availability, pricing, inclusions and operational capacity must be configurable per location. Weekly and monthly recurring livery billing must be supported.

Proposed: included allowances, additional service charges, individual agreement overrides and effective-dated pricing/package changes. Historical invoices must not be silently repriced when catalogue or package prices change.

### 7.2 Capacity

Each livery package has a maximum capacity per location, independent of the number of physical stables. A yard with ten stables might offer eight DIY and two Full Livery spaces, or ten DIY and no Full Livery spaces.

The system must distinguish physical capacity from operational/package capacity. A free stable does not imply that a Full Livery space is available if Full Livery capacity is exhausted.

Proposed availability calculation: account for actual residency, owner-owned horses, stable maintenance, incoming reservations, known departures, package changes and any other resource constraints. Grass livery may not need a stable. Exact grazing constraints and future availability rules remain open.

### 7.3 Public livery advertising

The public organisation website must support advertising livery packages and accepting prospective customer enquiries. Displaying calculated availability, waiting lists and publishing prices are proposed supporting features; the yard should control what is published.

Livery admission is not an ordinary hourly booking. Proposed workflow: enquiry, assessment/approval, reservation, active agreement, notice and ended status, preserving history throughout. The detailed application, agreement and acceptance workflow is open.

### 7.4 Day-to-day yard operations

Detailed design is not yet agreed. Proposed scope includes stable/grazing allocations, summer and winter grazing, horse care instructions, feeding and rugging, medication records, rotas, service requests, recurring tasks, holiday cover, maintenance and recording completed services.

Proposed principle: completed chargeable services can generate pending charges; included services can be recorded without billing again. Staff need not have general financial privileges to record completed work.

## 8. Products, services and billing

### 8.1 Catalogue

A shared products and services directory must support recurring and ad hoc charges. It can be used for livery, hay/straw/feed supplies, yard services, membership fees, facility hire and event entry fees.

Yards may supply hay and straw within the livery price, charge separately, or require customers to purchase only the yard's own supplies. Policies must be independently configurable for each relevant product/package/location.

Proposed catalogue model separates supply policy (optional, compulsory yard supply, customer supply) from charging policy (included, allowance, separately charged). Stock control is not agreed and is deferred from the initial design.

### 8.2 Initial billing requirements

| Charge | Required billing model |
|---|---|
| Livery rent | Weekly or monthly |
| Riding club membership | Annual or monthly |
| Venue hire | Agreed charge per event per hiring club/organiser |
| Private facility hire | Per facility, per hour or half hour |
| Additional products/services | Ad hoc or recurring as appropriate |
| Competition entries | Per class/event as configured |

Proposed billing features: advance/arrears options, configurable billing dates, pro-rata changes, consolidated invoices for multiple horses in the same organisation, price overrides, draft invoices, combining recurring and ad hoc charges. Automatic versus manually initiated billing runs is open. Do not implement additional recurring frequencies merely because the engine could support them.

## 9. Bookings, venue hire and visitor access

### 9.1 Private facility bookings

A booking is made by one responsible person or organisation for one facility and a specified period. That booker is responsible for the charge; riders arrange any sharing of costs among themselves outside HorseLane.

The facility may specify a maximum number of riders (e.g. three), displayed as a usage rule. This is informational, not a system of separately purchasable capacity slots. HorseLane does not need to collect the names of every rider or enforce group size via inventory.

Private bookings reserve the facility for the booked period. Hourly and half-hourly hire must be supported. Some facilities are internal-use only; others may be public or restricted to customers/members.

Proposed facility settings include prices, opening hours, booking instructions, rules, whether booking is required and configurable approval policy. Precise pricing rules and booking/cancellation terms remain open.

### 9.2 Visitor approval and bans

First-time external visitors require approval. Visitor approval is **organisation-wide**, not location-specific. Once approved at one location, a person is approved at the organisation's other locations, subject to each facility's own access restrictions.

An organisation must be able to ban a person (e.g. antisocial behaviour). A ban applies across all its existing and future locations and prevents new public bookings and competition entries within that organisation. It must not affect unrelated organisations or erase historical records. Existing memberships, livery agreements, bookings and outstanding financial obligations require separate administrator resolution.

Proposed visitor states: unapproved, pending, approved, banned. Proposed supporting controls: temporary or indefinite ban, reason and audit trail, flag existing future bookings for review, controlled identity matching for guests. Do not disclose private ban notes publicly.

Proposed workflow: request booking, temporarily reserve time pending approval, approve/decline, arrange payment, confirm. Provisional reservation expiry, payment timing and repeat-booking automatic approval remain detailed design decisions. Approved visitors do not bypass internal-only facility restrictions.

### 9.3 Event hire

A competition venue can hire a facility or group of facilities to an event organiser for an entire day, for one agreed charge. The event organiser may be a riding club, venue operator or another organisation.

An event may reserve Ring 1 and Ring 2 while leaving the indoor arena available for private bookings. The hire charge is not necessarily a sum of individual hourly rates.

One authoritative reservation schedule per facility must prevent overlapping private bookings, event reservations and other blocking allocations. Multi-facility reservations must not leave partial allocations on conflict (proposed technical requirement). Unreserved facilities remain available according to their own rules.

External venue records do not imply live availability or cross-organisation reservation integration. That is deferred.

## 10. Riding clubs, events and competitions

### 10.1 Riding club operations

Riding clubs may have no central base and may operate teams of riders attending competitions, or organise events at different venues. Rider and team communications are essential. Club membership supports annual and monthly charging. Venue hire expenditure must be captured in club accounts and attributable to events.

Proposed detailed features include memberships and renewals, committee roles, teams and team managers, event participants, member notifications and event financial reports. Team selection, affiliation requirements and membership rules are open.

### 10.2 External venues

Initially, external venues are simple database records with the venue name and normal location/address information. Contact details are a proposed optional extension. They do not need a structured facility directory or HorseLane account. They are not the organiser's operational locations and should not consume its location entitlement (proposed licensing interpretation).

When creating an event the organiser selects a venue and enters a free-text facility description, for example `Dressage Arena 2`, `Main Arena` or `School directly behind the toilets`. An event requiring multiple facilities must be able to describe each relevant ring/area and associate classes accordingly.

For an internally managed venue, use the existing facility records and reservations where applicable. Cross-organisation calendar sharing and venue linking are deferred.

### 10.3 Event and class model

The organiser, venue, event, competition class and participant entry are separate concepts. An event is run by an organisation, may be held at a different organisation's venue, and can contain multiple classes across several facilities.

Illustrative event: Ring 1 hosts 90 cm and 120 cm show jumping; Ring 2 hosts in-hand showing. The indoor arena remains independently bookable if not reserved.

An individual horse/rider combination may enter several classes in the same event. Participants book and pay the organisation running the event, regardless of who owns the venue. Entries are not restricted to members or registered HorseLane users unless event eligibility requires membership (registration itself is not a public-entry requirement).

Proposed class fields: number, name, discipline, facility description/reference, schedule, fee, entry capacity, opening/closing dates, eligibility, rules and whether entries on the day are accepted. Detailed scoring, results formats, substitutions, withdrawals, refunds, timetable clash warnings and team competitions remain open.

### 10.4 Financial responsibilities

Venue hire is an expense of the event organiser and income of the venue operator when they are different parties. Competition entry fees are income of the organiser. Rosettes, medals and officials' fees are organiser expenses; arena maintenance is a venue expense. A venue running its own event does not invoice itself merely to model the venue role.

### 10.5 Public events and entries

Public event pages and guest competition entry are required. A person without a HorseLane account must be able to enter a public competition and arrange payment. A registered user should benefit from existing authorised horse/rider data rather than re-entering it.

Proposed public event content: description, organiser, venue, dates, classes, fees, eligibility, rules, availability, published times and results. Proposed visibility modes are public, unlisted and restricted; entry eligibility must be separate from visibility. A searchable cross-organisation directory is a proposed later feature.

## 11. Public organisation websites and guest services

Each subscribing organisation should be able to publish a public-facing HorseLane presence to advertise its services, livery availability, facilities and events, and accept public bookings and entries. It can be used alongside an existing independent website via shareable links.

Publicly offered facilities must be bookable by people who are neither registered HorseLane users nor livery customers/members. Internal-only facilities are not exposed for public booking. An approved guest can be treated as a visiting customer without being made a livery customer or club member.

Guest bookings and entries must not require a subscription, password or account creation. They must support subsequent optional account activation and secure association of authorised historical records.

Proposed guest workflow: select service/class/time, provide essential contact and participant information, accept terms, complete applicable approval/payment steps, receive confirmation and a secure booking-management link. Guest identity verification, retrieval, cancellation, data minimisation and abuse prevention require design.

Proposed publishing controls include organisation description, logo/photos, location directions, services, public booking links, event pages and downloadable rules. Public URL structure, customisation, directory search and membership application workflows are open.

## 12. Financial architecture

### 12.1 Scope

**Level 2 operational bookkeeping** is the confirmed scope. HorseLane is not intended to be a full general ledger, double-entry accounting package or replacement for Sage. It must support day-to-day income and expenditure, invoicing, customer payments, miscellaneous expenses and exports for accountants or external accounting software.

Individual horse owners must be able to record personal expenses such as tack, veterinary services, dentist and farrier. Yard owners need expenses such as fencing supplies, utilities, hay and straw. Clubs need venue hire, rosettes and medals. Miscellaneous expense recording is essential, not an afterthought.

Proposed common capabilities: configurable categories, suppliers, optional receipts/attachments, customer statements, outstanding balances, recurring charges, date-range/financial-year reports and event/location/horse attribution. Detailed reporting and categorisation remain open.

### 12.2 Payment methods

Only the following payment methods are in scope:

| Method | Recording |
|---|---|
| Cash | Manual entry |
| Bank transfer | Manual entry |
| Online payment | Can be automatically recorded from verified provider confirmation |

No separate direct card processing or storage of card details by HorseLane. Stripe is the owner-preferred online provider; PayPal is not required initially. Connect is a candidate only; account type, liability, onboarding, fees and payouts need review. Cash must support outgoing expenses as well as incoming payments. Manual payments must be available regardless of whether online payments are enabled.

Proposed payment design: allocate receipts to invoices, support partial payments and refunds, use verified and idempotent provider notifications, record processing fees/references separately, and prevent duplicate payment records. Direct receipt of customer funds into the organisation's own provider account is proposed; payment architecture and onboarding require a separate decision. HorseLane subscription revenue must be separated from customer business finances.

### 12.3 Reporting and data exchange

Export financial data for an accountant or Sage. CSV is proposed as the initial interoperable format; Sage-specific formats can be added once required. No commitment to bank feeds, accounting API integrations or tax filing.

Proposed reports include income/expenditure, customer statements, outstanding invoices, category totals, cash/bank activity, event profitability, horse expenditure and location profitability. Proposed: multiple financial accounts including petty cash, and split allocation of expenses between horses or locations.

An invoice and its settlement must not be double-counted as income. VAT support and configurable cancellation/refund policies are confirmed (see §12.5); actual tax treatment, reporting basis, financial-year configuration, reconciliation, numbering and correction/refund mechanics remain open.

### 12.4 Integrated financial views

Proposed: show an organisation's authorised recorded payment in the individual's financial history and, where applicable, personal horse expenditure, without asking the user to manually enter the same payment again. Maintain the organisation's authoritative financial record and independent private personal records. Do not expose the individual's unrelated spending to any yard or club. Avoid treating a shared source reference as permission to edit the other party's accounting records.

### 12.5 Confirmed M0 finance and service-policy decisions

**Confirmed scope; delegated implementation default (D09/F21):** Support VAT within Level 2 bookkeeping for registered and non-registered organisations. Use configurable effective-dated tax codes/rates, inclusive/exclusive prices and distinct zero-rated/exempt/outside-scope treatment where needed. Do not charge VAT merely because the software supports it; preserve historical tax values. No tax-return/general-ledger feature is implied. Verify actual tax treatment, rates and legal invoice details before releasing billing.

The owner delegates reasonable rounding. The working proposal is decimal arithmetic, integer pence for posted totals, fixed-precision quantities/unit prices/rates/intermediates, and nearest-penny half-away-from-zero at defined line/tax boundaries. Sum recorded line totals consistently; do not round every intermediate step or alter issued documents. Exact boundaries and examples for VAT-inclusive prices, discounts, split allocations and credits must be documented/tested before billing. A compliant alternative remains possible after checking applicable rules. This delegation does not finalise a universal tax calculation algorithm. Numbering, billing anchors, pro-rata, automated runs and report basis remain open.

**Confirmed policy capability/template (D11/F22):** The organisation service provider defines its cancellation/refund policy. Offer an editable starting template: more than 48 hours' notice = 100% refund; 24–48 hours inclusive = 50%; less than 24 hours = 0%. This is not a compulsory platform-wide rule. Preserve the version disclosed and accepted at booking/entry; later edits must not reprice historical commitments. Organisation defaults with optional facility/event overrides are a recommended structure, not an approved precedence algorithm. Exact cutoff/time-zone implementation, payment timing, exceptions and administrator overrides remain open before implementation. Respect applicable consumer rights; audit cancellations/refunds without erasing history.

**Owner preference (D10/F23):** Stripe is preferred; PayPal is not required initially. Retain only Cash, Bank transfer (manual) and Online payment (verified provider confirmation) as method categories. Use hosted provider payment and development sandboxes; HorseLane collects/stores no card details. Validate signed webhooks, ownership, amount/currency, references and idempotency, and reconcile fees/refunds. Stripe Connect is a candidate only: account type, liability model, onboarding, fee flow and payouts require review. Keep HorseLane subscription revenue separate from organisation customer receipts. No live provider calls in M1.

## 13. History, data access and takeout

### 13.1 Historical access

The user retains authorised historical records, including livery rent/services, payments, membership history and competition results after leaving an organisation. No full horse-management subscription is needed to view those records.

Leaving a yard, leaving a club, moving a horse, deactivating full horse management, cancelling a subscription and closing a HorseLane account are distinct actions. Ending one relationship must not affect another. Former organisations must not automatically receive access to new personal or horse information after the relationship ends.

Historical visibility must be distinguished from current operational access. Organisation-private administrative notes, other customer data and unauthorised information are not automatically visible to individuals. Exact data-sharing and disclosure rules must be defined per record type.

### 13.2 Account closure and takeout

Individuals must be able to request a copy of their records at any time and receive their records as part of final account closure. A takeout facility must not depend on a paid personal subscription.

Proposed implementation: generate a secure downloadable archive containing human-readable documents and machine-readable data (CSV/JSON), including authorised account details, horse data, livery history, financial records, club memberships, competition entries/results and applicable attachments. Send an email containing a time-limited secure download link rather than attaching sensitive or large archives directly.

Account closure is not equivalent to cancelling a livery agreement, paying a debt or ending a real-world club membership. Erasure and retention must be governed by applicable privacy and record-keeping obligations. A yard's legally retained financial records may remain even when a personal account is closed. The exact closure sequence, download access window, identity reconfirmation, retention periods and controller responsibilities remain open. Takeout does not replace any applicable data subject rights process.

## 14. Proposed shared services and further module design

Implement shared capabilities where appropriate, rather than separate versions for each business activity. This is a design direction, not a fixed implementation scope.

- **Communications:** individual and group messages, club teams, event participants, members, liveries, staff and location groups; email to unregistered recipients and portal notifications to registered recipients; distinguish operational and marketing communications. Rider/team communication is confirmed essential; channels and consent rules need design.
- **Calendar:** organisation and personal views; facility reservations, events, deadlines and relevant authorised activities. Avoid duplicating source records. External venue calendar sharing is deferred.
- **Tasks and staff:** recurring/ad hoc/maintenance/customer-requested tasks, assignment and completion, location scoping and potential charge generation. Detailed workflows not agreed.
- **Documents and attachments:** invoices, event rules, receipts and relevant horse records; visibility and retention rules.
- **Reporting:** reusable reports and exports at appropriate organisation, activity, location, event or individual scope.
- **Administration:** internal organisation/user management, subscription management, platform configuration, support, system health and audit access. Exact internal tooling and support access policies are open.

## 15. Proposed conceptual data model

This is an entity/relationship inventory, not a physical database schema. Do not generate a final schema until the identity, authority, tenancy and lifecycle decisions have been resolved.

| Concept | Responsibility / cardinality |
|---|---|
| Person / organisation contact | An individual, possibly unregistered; may have several organisation contexts |
| User account | Verified login identity; optional for a person/contact |
| Organisation | Owns operational activities, locations and administration |
| Business activity | Livery, riding club or venue; organisation has one or more |
| Location | Organisation has zero or more; may serve multiple activities |
| Facility | Belongs to a location; can serve multiple activities |
| Role assignment / permission | Scoped person/account authority |
| Subscription / entitlement | Commercial access, distinct from authentication and authority |
| Horse | Horse identity; record authority and reconciliation model open |
| Horse-person relationship | Owner, loaner, carer or other role; scope and lifecycle open |
| Organisation relationship | Customer/member/staff etc.; dated where relevant |
| Horse residency | Horse, location and effective period; may exist without rent |
| Livery package | Configurable bundle of services and charging terms |
| Package/location capacity | Maximum places for package at specific location |
| Livery agreement | Commercial terms for horse/customer/location, dated |
| Product / service / price rule | Catalogue item, applicable supply, pricing and effective dates |
| Visitor status | Person/contact and organisation; approval or ban |
| Facility reservation | Facility and period, responsible booker, source and status |
| Hire agreement | Organiser and operator, one or more facilities, agreed charge |
| External venue | Simple venue/address reference for organiser's events |
| Event | Organiser, venue/location, schedule and facility requirements |
| Competition class | Event, discipline, schedule, ring/facility, entry terms |
| Competition entry | Class, horse, rider/handler, entrant/payer; guest supported |
| Competition result | Historical result of entry; format depends on discipline |
| Club membership / team | Membership periods, group and participant links |
| Invoice / invoice line | Commercial charges and historical price snapshot |
| Payment / allocation | Method, amount, settlement relationship, provider reference if applicable |
| Expense / income / financial allocation | Operational bookkeeping and reporting scope |
| Message / notification | Sender, recipients or group, visibility and delivery |
| Takeout request | Individual export and closure lifecycle |
| Audit record | Significant access, administration and financial changes as appropriate |

Relationships and history must not depend solely on an active subscription. A conceptual shared horse/person identity is not permission to expose all related data to every organisation. The safe authority and record-linking design is a prerequisite for implementation.

## 16. Technical platform and security requirements

### 16.0 Confirmed technology and deployment direction

- **PHP** is the required server-side application language.
- **MariaDB** is the required relational database engine.
- **Initial deployment:** the application must run on a shared web server/shared hosting environment. Do not require a dedicated server, container orchestration or AWS infrastructure for the initial deployment.
- **Future deployment:** retain a viable migration path to AWS application hosting and Amazon RDS for MariaDB if demand warrants it. AWS is not an initial deployment dependency; the application compute service and migration timing remain open.
- Retain the existing requirement to isolate the corporate marketing website from the operational applications and their private data.

Confirmed: modular monolith, Composer/PDO, server-rendered templates/vanilla JavaScript, no mandatory full framework initially, shared relational schema with explicit tenancy and separate personal authority. Target MariaDB 11.8 (local 11.8.10 verified, hosted 11.8.9 reported), with future RDS for MariaDB; Oracle MySQL compatibility is not required. Freethought/Plesk and PHP 8.5.13 availability are reported. The supplied PHP 8.3.37 export describes a different domain, not the selected HorseLane runtime. Verify selected web/CLI runtimes, extensions, privileges and host capabilities before final dependency selection.

**Confirmed foundation direction (M0_RESPONSE.md §4; detailed mechanisms remain qualified):**

- Prefer a modular PHP application with shared services and distinct public, personal, organisation and internal administration entry points, rather than independently deployed microservices at launch.
- Use InnoDB, transactions, foreign keys, utf8mb4 and parameterised database access. Every HorseLane table migration, including infrastructure tables, must explicitly specify ENGINE=InnoDB regardless of server defaults. Keep schema changes in version-controlled migrations and use MariaDB-compatible SQL that can migrate to RDS for MariaDB.
- Keep connection settings, credentials, URLs and environment-specific configuration outside the public document root and out of source control. Use distinct environments and least-privilege database credentials as supported by the host.
- Isolate file storage, email delivery, scheduled jobs and payment-provider integrations behind application interfaces. Initial local private storage may later move to S3 or equivalent without changing business records; do not persist absolute server paths or public storage URLs as the sole attachment identifiers.
- Design recurring billing, reminders and other background work to run through scheduled PHP jobs (for example cron, if supported). Jobs should be bounded, retryable and idempotent; do not assume persistent workers, Redis, root access or Docker are available on shared hosting.
- Confirm host support for HTTPS and subdomain document roots, PHP CLI/cron, Composer or prebuilt dependency deployment, required PHP extensions, database backups/restores, private file storage, resource limits and outbound connections before committing to the deployment plan. Shared hosting must still satisfy tenant isolation and security requirements; if it cannot, choose a suitable alternative before handling live data.
- Plan migration of database, attachments, configuration, scheduled jobs and DNS together, with tested backups, rollback and validation of data integrity. Specific AWS compute, storage and networking choices remain deferred.

### 16.1 Architecture constraints

- Public corporate hosting is isolated from application hosting and credentials. The marketing website should have no direct private application database access.
- Personal, organisation and internal administration surfaces have distinct authorisation boundaries, even where shared services are used.
- Shared identity and common services should avoid needless data duplication. The modular monolith is confirmed; detailed deployment mechanics await host verification.
- Use responsive, mobile-friendly interfaces; mobile-first usability is a proposed design priority for yard and event use.

### 16.2 Security design baseline (required; detailed mechanisms pending)

- Enforce access and tenant isolation on the server for every relevant record and operation. Never trust a client-supplied organisation/location identifier by itself.
- Use least-privilege roles and scoped access. Internal platform administration requires stronger controls, including mandatory MFA before production; mechanism, enrolment and recovery remain open.
- Use HTTPS, secure host-specific sessions, explicit cross-origin rules and CSRF protection. Separate subdomains are separate origins but are not necessarily separate browser sites; do not rely solely on SameSite cookies.
- Use secure, scoped, expiring invitation, verification, guest management and takeout links; protect against enumeration, replay and unauthorised claim/merge of records.
- Public endpoints must expose only published information and authorised transactional data. Design abuse prevention and rate limiting for guest/public workflows.
- External payment providers handle card details. Verify payment confirmations server-side and make recording idempotent.
- Prevent booking race conditions and double allocation through transactional server-side reservation checks.
- Audit security-sensitive, visitor status, entitlement and financial changes; establish backup/restore and recovery procedures.
- Define UK privacy obligations, lawful retention, children/representatives, data access requests, controller/processor responsibilities and communications preferences before production use.

## 17. Acceptance scenarios for the baseline

The following scenarios express observable product behaviour. They are starting points for future acceptance tests, not executable tests or a complete test suite.

| ID | Scenario | Expected outcome |
|---|---|---|
| A01 | A premises-free riding club is created | No location or facility is required; club can manage membership, teams and events |
| A02 | A yard adds a second location with two outdoor schools | Facilities are configured at that location, separately manageable; no duplicate original facilities |
| A03 | A person owns horses at two sites of one organisation and a third at another organisation | Each horse has its own location; one personal portal shows authorised records across all three |
| A04 | Owner onboards a horse at a new HorseLane yard | Must join/be authorised by the organisation before selecting its available location |
| A05 | A yard records a customer who never registers | Yard can manage their livery, charges and payments without a login |
| A06 | That customer later activates a login and then full horse management | Appropriate existing records are linked securely; no second account or re-entry |
| A07 | A customer leaves a yard or club | Historical authorised invoices, payments and results remain accessible; unrelated relationships unaffected |
| A08 | Ten-stable yard offers eight DIY and two Full spaces; both Full occupied | Vacant DIY stables do not create an extra Full Livery space |
| A09 | Yard owner keeps their own horse on site | Horse uses a physical space without mandatory livery rent/self-invoice |
| A10 | One customer books an hour for three riders | One reservation and one responsible booker; capacity displayed as a rule, no capacity-slot sales |
| A11 | A first-time guest requests public arena hire | No HorseLane account required; first-time approval required |
| A12 | Approved visitor books another location of same organisation | Approval recognised; individual facility restrictions still enforced |
| A13 | Visitor banned by organisation | New public bookings and competition entries blocked at all its locations; other organisations unaffected |
| A14 | Event uses Ring 1 and Ring 2 for a day | Both reserved for the event; indoor arena remains bookable if not otherwise reserved |
| A15 | Guest enters two jumping classes and one showing class | Entries recorded by class and horse/rider combination; fees payable to organiser, not automatically venue |
| A16 | Club selects an external venue and enters a free-text ring description | Event can be recorded without any integration with that venue |
| A17 | Yard records a cash hay expense and bank transfer for fencing supplies | Both recorded manually using correct methods/categories |
| A18 | Online provider confirms a payment | Payment may be auto-recorded without direct card handling; duplicate notifications must not create duplicate settlements (required security control) |
| A19 | Individual purchases tack from an external supplier | Personal expense can be recorded without supplier using HorseLane |
| A20 | Yard publishes public service and event pages | Guest can access public offerings; internal-only facilities cannot be booked by the public |
| A21 | User requests takeout and later account closure | Authorised records can be exported; final closure process includes takeout and respects lawful retention |
| A22 | Staff from one organisation attempt to access another's private records | Access denied; shared person/horse identity confers no automatic cross-tenant authority (required security control) |

## 18. Implementation roadmap and open decisions

### 18.1 Proposed dependency-led development order

This is a proposed roadmap, not an agreed MVP or instruction to build the entire platform in a single run.

1. **Architecture and identity design:** validate shared-host capabilities, verify selected PHP/MariaDB runtimes within the confirmed no-mandatory-full-framework foundation, and design tenancy, authentication, record authority, environments and access model. Produce reviewed architecture and schema decisions before coding.
2. **Platform foundation:** follow DEVELOPMENT_ROADMAP.md: M1 is the explicitly authorised local/test shell, reference page, migration infrastructure and isolated fixtures only; see M1_REVIEW.md for actual results. F47 authorises local M2 approved identity/organisation schema and workflows subject to documented schema/security prerequisites; horse functionality remains later scope. M0-B hosted readiness remains mandatory before any hosted deployment.
3. **Personal identity and livery foundation:** customer activation, horse relationships/residency, livery packages and capacity, location-scoped operations and historical access.
4. **Operational bookkeeping:** catalogue, recurring/ad hoc charges, invoices, manual cash/bank payments, expenses and exports.
5. **Public organisation pages and facility bookings:** guest flow, organisation-wide visitor approval/ban, reservation conflict handling and public publishing.
6. **Club and competition management:** memberships, team communications, external venues, event hire, multi-facility reservations, classes, guest entries and historical results.
7. **Full horse management and yard operations:** develop detailed health, diary, care, tasks, staff and service workflows following module design.
8. **Online payment integration and commercial launch readiness:** provider selection, refunds, subscriptions, takeout/closure, security testing, monitoring and production operational procedures. Move takeout and privacy controls earlier if real user data is processed earlier.

Each milestone must be independently tested. Determine MVP feature scope and dependencies before committing to a release. Financial, privacy and security safeguards are not optional post-launch work.

### 18.2 Open decision register

| ID | Decision | Notes |
|---|---|---|
| D01 | PHP/MariaDB implementation and deployment | MariaDB 11.8, modular monolith, Composer/PDO, no mandatory full framework initially confirmed; Freethought/Plesk and PHP 8.5.13 availability reported; runtime/deployment/recovery verification outstanding |
| D02 | Transactional public website hostname and publishing URL | `book.` proposed; public feature confirmed |
| D03 | Identity, contacts, horse authority and claim/merge | M2 email/account/session/two-party contact claims/minimal grants approved F42–F47; guardian/horse authority, disputes/merges/ownership transfer/recovery remain gated |
| D04 | Subscription pricing, activity granularity and location tiers | Multiple same-type activity instances and synthetic M2 entitlement model approved F45–F46; no automatic activity/subscription on location creation; prices/counting/commercial lifecycle still open |
| D05 | Detailed standard vs full personal portal functionality | Activation confirmed; feature and pricing boundaries open |
| D06 | Livery agreement, residency and capacity workflows | Grass livery, stable/grazing constraints, approval, waitlists, notices |
| D07 | Package allowances and pricing history | Effective dates, overrides, supply policy, service fulfilment |
| D08 | Billing run and invoicing rules | Manual/automatic, dates, pro-rata, arrears/advance, discounts |
| D09 | Bookkeeping design | VAT support and reasonable rounding delegation confirmed; exact tax/rounding examples, numbering, report basis, reconciliation/correction details open |
| D10 | Online payment provider and funds flow | Stripe preferred; Connect candidate only; account type, liability, onboarding, fees/payouts open; PayPal not required initially |
| D11 | Booking approval mechanics | Organisation-wide approval and editable service-provider refund template confirmed; holds, expiry, payment timing and cutoff/exception mechanics open |
| D12 | Facility policies and pricing | Internal/public eligibility, rates, hours, booking rules and exceptions |
| D13 | Event and competition detail | Discipline scoring/ranking and manual-result workflow deferred pending competition review; eligibility, schedules, entry capacity, teams, officials and exact refund mechanics open |
| D14 | Communications | Email, portal inbox, group membership, urgent notifications, privacy and preferences |
| D15 | Staff and yard operations | Rotas, tasks, care instructions, services, maintenance and grazing |
| D16 | Takeout, closure, retention and privacy | Export format, verification, closure timing, lawful retention, controller duties |
| D17 | UI, accessibility and branding | Owner approved HorseLane branding integration/visual design and accepted M1 on 16 Dec 2026; development-only design-system reference is canonical. Agreed outstanding browser/accessibility tests carry forward; final product workflows/customisation policies remain open |
| D18 | MVP/release plan and test strategy | M0-A and M1 formally accepted; M1 branding/docs publication and main merge authorised only with passing automated checks/no unresolved conflicts. M1_REVIEW.md records actual evidence and carried-forward requirements; pilot unselected; local M2 is authorised F47 with schema/security prerequisites; M0-B remains mandatory before hosted deployment |
| D19 | Public directory, membership applications and guest management details | Public bookings and entries confirmed; broader features provisional |
| D20 | Historical access when an organisation ceases trading or leaves HorseLane | Preserve authorised personal history subject to retention; exact operational/commercial process open |

### 18.3 Deferred or explicitly excluded from initial scope

- Full double-entry accounting, balance sheets and general ledger replacement.
- Direct card processing or storing card details.
- Shared-capacity individual rider slot sales or splitting hire costs among riders.
- Mandatory registration for public facility bookings or public competition entries.
- Cross-organisation external venue availability/calendar sharing and automated venue linking (future consideration).
- Stock control, automated bank feeds and accounting integrations unless subsequently agreed.
- Discipline-specific competition scoring engines until detailed requirements are agreed.

## 19. Instructions for Codex / development handover

- Treat this file as the product baseline. Do not silently turn proposed or open items into confirmed business rules.
- Treat PHP/MariaDB and shared-host deployment as fixed platform constraints. Do not introduce AWS-only dependencies or services that require persistent workers or server privileges without product owner approval.
- Before implementation, propose a technical architecture, a dependency-aware delivery plan and an explicit decision log. Identify gaps, conflicts, assumptions and acceptance criteria.
- Do not generate a complete application in one pass. Work on a reviewed milestone at a time, with migrations, tests, documentation and clear validation steps appropriate to the confirmed PHP/MariaDB stack.
- Do not hardcode illustrative prices, package inclusions, organisation names, facility lists, subscription thresholds or example user data as fixed business rules.
- Keep access control, historical continuity, guest participation and record ownership central to design, rather than adding them retrospectively.
- Maintain a versioned specification and decision log. Update this file or linked module specifications when the product owner approves a new decision. Superseded ideas (separate yard/club portals, location-specific visitor bans and individual shared capacity slots) must not reappear as requirements.

---

**End of HorseLane Specification v1.1.**

This baseline captures the agreed product direction as of 15 December 2026. Module drafts exist; M0_RESPONSE.md confirms foundation direction and specified policies. M0-A was verified and owner-accepted; local M1 was explicitly authorised, with results in M1_REVIEW.md. M0-B, remaining module decisions and pilot scope stay open. Local M2 is now authorised under F47; hosted deployment remains unauthorised and gated on M0-B.

## 20. Current approved M2 baseline — 16 December 2026

DECISIONS.md F42–F47 and M2_DECISIONS.md §10 supersede earlier open/proposed statuses for this subset. Local M2 implementation is authorised subject to documented schema review/security prerequisites; M0-B remains mandatory before any hosted deployment. No real customer data, live mail/payment, system changes, direct main merge/push or later milestone is authorised. F48 authorises routine branch publication and reviewed local dev/test migrations.

One person has one immutable account identity and unique verified email login. Independent registration from age 16 requires no invitation, organisation affiliation or commercial entitlement. my./app./future privileged admin use separately secure host sessions for the same identity; no duplicate role-based accounts. Initial personal/organisation sessions expire after 60 minutes inactivity or 12 hours absolute; approved E02 controls otherwise apply. Shared email remains allowed on tenant contacts, with no automatic canonical linking; two-party claims/confirmation is approved.

Full My Horse can be used entirely standalone. Personal horse locations may be privately/independently recorded, including non-HorseLane livery yards, without creating an organisation account/subscription. Later authorised yard association and subsequent departure preserve existing horse identity and authorised history. No organisation relationship is required for identity or future personal horse records. Horse-management implementation remains its later milestone; optional personal activation commercial details are not settled by this clarification.

An organisation may operate multiple instances of the same activity type. A new location does not automatically create an activity or subscription. Facilities belong to a location and may be used by multiple eligible activities. The approved M2 owner/capability/delegation model is in E04–E05; co-ownership, transfers and advanced delegation remain deferred. M2 entitlements/transport are synthetic; admin functions remain denied. Convenient activation/recovery email links are required later after the logging privacy gate; initial private code transport is not their cancellation.

D03 is resolved for the approved account/session/contact-claim/limited tenant-grant subset only; guardian/horse authority, disputes/merges/ownership recovery remain gated. D04 same-type activity cardinality and minimal synthetic entitlement semantics are resolved; commercial prices/counting/lifecycle/funds flow stay open. D16/D20 historical/privacy protections remain binding; production retention/closure/cessation policies are not inferred from M2 approval.

**Standing workflow (F48):** Within approved local M2, routine repository/code/docs/tests/tool use, reviewed dev/test migrations and designated synthetic fixtures, defect correction, milestone branch commits/pushes to existing origin and GitHub Actions run/repair are authorised without renewed owner confirmation. See AGENTS.md standing authorisation. Human approval remains mandatory for material product/architecture changes, new milestones, main merge/direct push, system/service/hosts/PKI/permissions/database-account changes, non-disposable destructive/genuine-data operations, unrelated projects, paid/substantial dependencies and hosting/live data/real mail/financial transactions. Tool approval is not owner approval. Consolidate restricted changes; retain tests/security/recovery and historical evidence. No Codex permission change.

## Fundamentals-first M3 refinement

Owner reports ten M3 functional UAT scenarios passed, with acceptance still withheld for usability work. Routine core record creation, viewing, searching, editing and management takes priority over advanced sharing/association workflows. Apply UI_Design.md shared components and progressive disclosure incrementally. Horse stable name is mandatory/primary; registered name is optional; previous names become stable names without loss of IDs/history. Do not infer ownership/access from either name. Care/health (farrier, dental, veterinary, vaccination, worming and other care) is queued for specification discussion only. Roadmap recommendations do not authorise M4 or any new milestone.

## M3 acceptance and next planning boundary — F53

Owner formally accepted M3 for local development on 17 December 2026 after reporting focused follow-up UAT passed and authorised its merge/main CI verification. Prior M3 acceptance holds are superseded; historical reports remain evidence. Next work is a proposal for comprehensive core record management in DEVELOPMENT_ROADMAP.md, not implementation authority. Outstanding privacy/accessibility/security checks and M0-B persist; no deployment, real data/mail/payment or care functionality is authorised.

## Current M4 authority — F54

The owner approves the complete local Core Record Management package in M4_CORE_RECORDS.md from accepted M3. It supersedes the proposed M3-C planning hold and replaces the original M4 finance slot; finance and subsequent deliverables remain on the revised roadmap. Extend existing scoped records, standalone personal horses, tenant Directory, contacts/emergency/kin, providers, private processed raster photos and consented existing-horse arrivals. Standing horse care facts are profile information, not authorisation for clinical chronology/reminders. No M4 merge, future milestone, system changes, hosting, real data/mail/payment is authorised. Historical acceptance records and all privacy/accessibility/M0-B gates persist.

## F55 owner UAT refinements

M4 remains unaccepted and locally authorised on its existing branch. Apply M4_CORE_RECORDS.md §14 and UI_Design.md F55: comprehensive horse/profile forms and appropriate media, controlled provider categories/nominations, live authorised customer contact/basic eligible-horse projections instead of manual current snapshots, scoped operational emergency access and consolidated context-aware navigation/breadcrumbs. Preserve all history/data/security. The owner identifies M5 as Horse Care and Extended Operations and requires a reusable calendar with month, week and upcoming-event agenda views; record this for specification only, with no M5 implementation authority.

## Current accepted M4 and approved M5 authority — F57

Owner final M4 UAT passed; M4 is accepted and merged to main with both MariaDB CI jobs passing. The owner approves complete local M5_HORSE_CARE.md under F48 on a dedicated branch, superseding the earlier care-planning/M4 acceptance holds only for this scope. Deliver shared care/documents/appointments/calendar/reminders/simple rota and the two carried UI refinements, with preserved identity/consent/tenant/history/privacy boundaries. Current forward sequence is M5 care/extended operations, M6 facilities/public hire, M7 clubs/competitions, M8 finance/payments/subscriptions, M9 operational launch; retain all deferred requirements. M5 is not accepted or authorised for merge/M6. No real data/live mail/payments/deployment, physical desktop control or unauthorised system changes; M0-B and carried testing/privacy gates remain.

## Current local M6 authority — F60

The owner approves M6_FACILITIES_AND_PUBLIC_HIRE.md completely from accepted M5 main. It governs local facilities/public hire, optional organisation-wide approval with first booking as request, safe public projection, verified guest/account access, recurring rules, exact quote/history, atomic slots/blocks and synthetic notifications. This supersedes conflicting older proposed booking/public-flow details only for the approved slice. M7 competitions, M8 finance/payment/subscriptions and M9 launch requirements remain retained and unauthorised here. No M6 merge, hosting, real data/mail/payment or restricted system changes are authorised before separate approval; preserve all backlog and launch gates.

## Current local M7 authority — F68

Owner approves M7_CLUBS_COMPETITIONS_AND_TUITION.md as one local milestone after accepted/passing M6/M6.5 main. Add premises-free equestrian instructor activities alongside livery, club and venue; support clubs/members/guardian representation/teams, common events and owned/external venue arrangements, competition entries/manual results, private lessons and clinics. An activity is not a person, operational location or subscription. Reuse current identity, Directory, horse consent, reservations, guests, calendars and notifications; exact GBP fee/terms snapshots are not payment. This approved slice supersedes earlier proposed/open module defaults only where explicitly settled in M7; finance/production/advanced scoring gates remain. See M7_REVIEW.md for actual results. No M7 merge, hosting or M8 authority.

## Organisation workspace standard — F69

Each organisation has a named, activity-aware dashboard and combined permitted navigation; organisation opening/breadcrumbs return there. Persist the last accessible organisation across app sessions with current-access revalidation and sole/chooser/eligible-onboarding fallback. Retain Choose / create organisation and enforce account-level creation allowances server-side, excluding employment/member access. Configurable local development entitlements prepare M8 without commercial pricing or subscription billing. See UI_Design.md and ARCHITECTURE.md for the shared-shell contract; organisation activities remain non-exclusive.
