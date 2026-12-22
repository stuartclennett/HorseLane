# HorseLane — M4: Core record management

**Owner-agreed scope:** 17 December 2026  
**Destination in repository:** `docs/M4_CORE_RECORDS.md`  
**Purpose:** Deliver a usable, comprehensive foundation for everyday horse ownership and organisation operations in one local development milestone.

## 1. Milestone position and implementation authority

M3 has passed the owner's functional and follow-up usability UAT. Begin M4 from the accepted, merged M3 baseline on main, after confirming the main CI result and clean starting point. If M3 acceptance/merge has not actually completed, finish the previously authorised handover first; do not assume it occurred.

This specification inserts core record management ahead of operational finance. Update DEVELOPMENT_ROADMAP.md and relevant forward references to give the new M4 its place; resequence subsequent milestones consistently without rewriting historical milestone reports or losing existing outstanding requirements. Preserve deferred horse care as a separate specification discussion. Finance, booking, riding club/event and other future scope remains valid.

The milestone is a single implementation package, not six gated subprojects. Reuse the existing PHP, MariaDB/InnoDB, Bootstrap, repository, shared components, identity model, scoped capabilities, local test environment and F48 standing routine development authority. Do not introduce a new framework or reconstruct working modules. The owner will authorise implementation with a separate handover prompt referencing this document.

The fields and product behaviour below are the agreed requirements. Specific schema names, indexes, control details, reasonable validation limits and component implementation are routine engineering decisions. Record them succinctly; do not seek repeated approvals for routine choices. For a material conflict with existing approved authority or a genuine blocker, consolidate the question and progress independent work.

M0-B, real-data/logging privacy, outstanding accessibility and deployment gates remain open. All new development and demonstrations are local and synthetic only. Existing security and historical retention policies remain binding.

## 2. Principles applying to all records

- Fundamentals first: intuitive create, view, edit, search/filter and appropriate archive/deactivate operations. Use dedicated list, detail and editing views; no inline editors in collections.
- Keep initial registration minimal. Do not require completion of all optional profile sections before saving.
- Use a single person identity where appropriate, separate from account credentials and organisation-scoped contact/customer/staff/member relationships. A person may have no HorseLane account, or may use personal HorseLane without joining any organisation.
- Keep horse identity, permission grants, declared ownership/loans, care responsibility, financial responsibility, residency, package and historical records distinct. Do not infer verified legal ownership from a descriptive field or grant authority from a job title.
- Reuse existing entities and relationships rather than adding parallel directories, duplicate horse/person records, duplicated profile columns or new financial models. Where a standalone or organisation-local record must exist independently, retain the previously approved explicit linking/consent rules and historical identifiers.
- Organisation and location scoping, access capabilities, actionable permissions and historical visibility must remain enforced on the server, including search results, linked labels, media and direct URLs. Neither a guessed ID nor a shared record name grants access.
- Allow safe archival/inactivation without erasing relevant history or leaving invalid references. Do not add hard-delete or account-closure workflows. Check existing references before inactivation, explain impact, and preserve history.
- Shared contact/address, directory, field validation, formatting, record cards and media components should be reused across portals.
- Use realistic fictional fixture names and coherent relationships. Keep UAT identifiers in documentation/technical metadata, not customer-facing names. Preserve manually entered local data.

## 3. Horse profiles

A single horse's profile is available in the personal portal and, within its authorised scope, the organisation portal. The existing M3 stable/registered names, residency and relationship flows must be retained.

### 3.1 General details

| Field | Requirement |
|---|---|
| Stable name | Required; primary everyday display name |
| Registered name | Optional; passport/competition identity |
| Primary photograph | Optional; replaceable, one primary image per horse for M4 |
| Sex | Optional; Mare, Gelding, Stallion, Unknown |
| Date of birth | Optional exact date, or known/estimated year if full date unavailable |
| Age | Derived from available birth information; identify approximate ages |
| Breed | Optional text, accommodates crossbreeds |
| Colour | Optional common values with Other/free-text provision |
| Height | Optional hands and inches, e.g. 16.2hh (16 hands 2 inches, not decimal hands) |
| Distinguishing markings | Optional text |
| General notes | Optional multiline text, subject to visibility rules |

Retain the existing minimum context requirements for creating a personal or organisation horse. Do not invent dates for incomplete birth information. Store height in a representation that preserves valid hand/inch notation; inches portion must be 0–3. Search both stable and registered names in the authorised scope. Use the stable name as the main card/title and the registered name as subordinate information when supplied.

### 3.2 Identification and passport

All optional:

- Passport number
- UELN
- Passport issuing organisation
- Microchip number
- Passport issue date
- Country of origin
- Passport held by / stored at (descriptive text)

Identification numbers are text, preserving leading zeros and relevant punctuation. Do not imply official verification, invent required passport fields, automatically merge horses from a matching identifier or expose identifiers in broad lists. Passport scans, detailed passport verification and vaccination-specific fields may be revisited in the care specification.

### 3.3 Ownership and residency

Show permitted linked records with meaningful names and clearly distinguish current and historical relationships:

- Declared owner(s), responsible person(s) for daily care and responsible payer(s)
- Current yard/location, package, admission date and residency history
- Existing sharing and loan arrangements (contextual under relevant horse detail sections)

Reuse M3 relationships and explicit authority rules. A descriptive nominated owner, keeper or payer is not an account-access grant. One horse can be part of more than one person's permitted view without duplicate horse registration. Existing independent records may be linked only through the approved explicit matching/consent process; no silent destructive merge or cross-tenant disclosure.

### 3.4 Standing care and emergency details

Optional nominated veterinary practice, farrier and equine dentist using the service-provider directory where permitted. Optional allergies, known medical conditions, important dietary requirements and emergency care instructions. These are profile facts, not treatment or diagnostic records.

Make authorised owner/responsible-person contact details, emergency contacts, selected emergency instructions and nominated vet emergency number easy to find from the horse detail. Restrict private personal data and care information to its approved operational audience. No clinical recommendations, vaccination scheduling, treatment logs, document scans, calendar/reminder automation or automatic financial postings in M4.

### 3.5 Horse collection and profile UI

One shared photo-led card component for personal and authorised yard collections:

- Primary photograph or consistent placeholder
- Stable name, optional registered name
- Current authorised ownership/responsible-person, yard/location and package summary where relevant
- Meaningful link to detail; current versus historical context clear

Keep all horses in the permitted collection, including owner-owned/zero-cost-package, unallocated and independent horses. Filters may include location/package where applicable. Detail sections may use record-specific tabs for Overview, Horse details, Ownership, Livery and standing care; do not imply unimplemented treatment/competition/finance screens through dead links. Actions such as arrival, move/change livery, departure and contextual sharing/loan remain integrated with actual record context.

## 4. People and the Directory

### 4.1 General model and UI

Introduce an organisation **Directory**: one authorised contact/person record can be a customer, staff member, rider, club member or guardian concurrently. Reuse existing people/organisation-contact/account links; offer filtered operational views without maintaining separate duplicate people lists. Individual profiles should also be manageable through the personal portal where authorised.

A HorseLane account, login email, verified authentication identity and person profile are distinct. Preserve the existing age-16 account requirement, guardian representation, invitation, verification and access-link policies. A recorded child, contact or practitioner is not automatically an account holder. No automatic global search of registered users or merge by name/email/phone.

### 4.2 Person fields

| Field | Requirement |
|---|---|
| Title | Optional |
| First name | Required |
| Middle names | Optional |
| Surname | Required |
| Preferred name | Optional |
| Date of birth | Optional; sensitive, appropriate visibility |
| Primary photograph | Optional |
| General notes | Optional; distinguish personal versus organisation-private notes |

Preserve existing persons without fabricating components of a previously stored display name. Use a non-destructive compatibility strategy and a straightforward way to complete their structured name at edit time. Use preferred name where appropriate for everyday display. Retain account/display-name compatibility.

### 4.3 Multiple contact methods and addresses

Shared, reusable contact model:

- Multiple telephone numbers and email addresses; label e.g. Mobile, Home, Work, Personal, Reception.
- Primary contact entry per applicable type; optional preferred contact method.
- Multiple addresses with purpose/label (including correspondence and billing); address lines 1–3, town/city, county, postcode, country (default UK for new addresses); primary/selected address where needed.
- Optional emergency contact instructions.
- Flexible international contact/address values; avoid unnecessary restrictive UK-only validation.
- Editing a contact email does NOT change the verified login email or bypass the existing login-email change workflow.

Personal account holders maintain their own profile; organisations maintain their local contacts for customers without accounts. Where an account is linked, enable intentional sharing and updating of approved contact details, without copying all private fields or overwriting another organisation's records. Make the source/scope apparent. Revoking operational access must not erase historical authorised records or grant ongoing access to newly changed private data. Use existing scoped permissions; do not broaden access simply because a person is in a Directory.

### 4.4 Emergency contacts and next of kin

Multiple contacts per represented person:

- Full name (required)
- Relationship (e.g. spouse, parent, friend)
- Primary telephone, additional telephone
- Optional email
- Contact priority/order
- Next-of-kin designation (distinct from being an emergency contact)
- Optional instructions

Emergency contacts need no login. Existing authorised contact/person links may be reused where appropriate; recording an emergency contact must not create an account or grant permissions. Allow authorised yard staff to find necessary contact information directly from relevant horse/customer details, subject to permission and purpose. Do not expose emergency records publicly.

### 4.5 Associated records

Directory detail links to the person's authorised horses, livery/customer arrangements, existing organisation staff roles/locations, dependants represented under the existing policy, and financial responsibility descriptions. Riding-club membership views are future work: use existing relationships if available, do not implement a new membership subsystem or meaningless placeholder screens in M4.

## 5. Customers

A customer is an organisation-scoped commercial or operational relationship with a person or business. Link to the existing Directory contact/identity; for business customers support a business name and nominated human contact(s), reusing the existing organisation-local customer/contact structures where practicable. This is not an automatic link to another tenant organisation.

| Field | Requirement |
|---|---|
| Customer reference | Automatically generated; optionally editable, unique within organisation |
| Customer | Linked Directory contact/person or business contact |
| Customer since | Date |
| Status | Active, Inactive, Prospective |
| Billing contact | Customer or nominated alternative |
| Billing address | Selected appropriate address |
| Preferred payment method | Cash, Bank transfer, Online payment (preference only) |
| Customer notes | Organisation-private |

A customer belongs to an organisation, not an individual location. Derive location-specific views from horses' current residency and relevant associations. Customers may have no horses (e.g. facility-hire customers). Prospective status is not a booking/waitlist system. Former customers retain history.

### 5.1 Horse relationships and packages

Show all permitted associated horses, relevant declared owner/keeper/payer responsibilities, and the horse-specific location, package, arrival date and residency history.

Owner, daily care and payer may differ. Default them to the same selected customer/person for straightforward cases; permit intentional alternatives within scope. No automatic joint liability, split charges, account access or ownership transfer. Each horse retains its selected versioned livery package and capacity checks, including zero-cost packages for organisation-owned horses. Show existing weekly/monthly package charges accurately, respecting cycle and version; no invoice or balance calculation. If totals are shown, group by billing cycle rather than adding unlike periods.

### 5.2 Straightforward horse admission and customer selection

Correct the M3 UAT problem: when selecting an existing customer, do not display a redundant new customer name field. Display new-customer input only for the create-new option, and validate/process only the chosen path.

Support the following everyday cases via the existing admission workflow:

1. Customer has no account: create or select Directory/customer record, register/select the relevant organisation-authorised horse record, choose location/package and admit.
2. Customer has a HorseLane account but no horse record: register an appropriate record and offer the approved account/horse-link process.
3. Customer has already registered the horse: reuse the existing horse through explicit permission and linking. Offer **Select an existing horse** for records already properly authorised, or **Register a new horse**. Where access does not yet exist, offer a request to the linked customer to select/share the relevant horse; never expose the customer's other private horses while obtaining consent. The owner can approve/select in the personal portal.
4. Owner-initiated: personal owner chooses their existing horse and requests admission to an appropriately identified/linked yard; the yard confirms location/package and admission under existing manager/owner scope rules.

The request/selection/approval journey should be short and contextual. Reuse existing consent and explicit linking controls rather than inventing a wide-open identity search or new complex invitation system. A request or profile link is not itself an admission or capacity reservation; revalidate permissions, package capacity, residency conflicts and applicable departure requirements at the actual admission. Preserve M3 controls against duplicate active admissions, unauthorised access and cross-organisation overlap. Do not silently terminate an existing residency, apply a livery package or create a financial contract.

### 5.3 Customer detail UI

Contact and emergency details, authorised linked horses with location/package, current recurring package rates (informational only), livery history and record actions. Retain separate list/edit views. Invoices, balances, statements, charge generation, booking history infrastructure and payments are future work.

## 6. Organisations

The organisation is the existing top-level operating and administrative entity. Extend its profile, do not replace it or create separate tenant records for each activity.

| Field | Requirement |
|---|---|
| Organisation name | Required |
| Trading name | Optional |
| Organisation reference | Automatically generated |
| Primary logo | Optional |
| Description | Optional; suitable for future public introduction |
| Website | Optional URL |
| Date established | Optional |
| Registered company name | Optional |
| Company registration number | Optional text |
| VAT registration number | Optional text |
| Status | Active, Inactive |

Support sole traders, voluntary associations and companies without requiring company/VAT details.

Reuse shared contact and address structures for main correspondence/registered business address, general telephone/email, accounts email, emergency telephone. Allow intended visibility (internal, customer-facing, public) for appropriate business fields only. Visibility labels do not publish anything in M4, do not override existing access, and must not be used to make sensitive operational details public.

### 6.1 Business activities

Preserve the current livery yard, riding club and competition venue activity model, including premises-free riding clubs. Allow each activity's display name, description, optional contact overrides (fall back to organisation details), linked locations where applicable, and active/inactive status. Optional activity logo. Reuse current location/activity/role management.

### 6.2 Staff and operational profile

Link authorised Directory people to existing staff appointments and location scopes. Configurable descriptive job title (yard manager, groom, chairperson, secretary, treasurer, team coordinator, ground staff, etc.) is separate from security role/capabilities; editing a title never changes permissions. Organisation overview may summarise actual counts of activities, locations, resident horses and staff, with links to the respective collections.

Organisation and activity images provide future limited branding; do not replace HorseLane navigation identity, Country Estate palette or theme. Deferred custom colours, bank/Stripe details, invoice terms, subscription management, public website publishing and cancellation policies remain out of scope.

## 7. Locations and facilities

### 7.1 Operated locations

Each physical site belongs to its organisation, may support multiple activities and has its own facilities, horse residencies and package quotas.

| Field | Requirement |
|---|---|
| Location name | Required |
| Description | Optional |
| Primary photograph | Optional |
| Address | Shared address fields |
| Latitude / longitude | Optional manually entered, validate ranges |
| What3words address | Optional manually entered text; no external lookup/integration |
| Telephone / email | Optional; reuse shared contacts |
| Location manager | Optional authorised linked staff record |
| Emergency contact | Optional authorised contact/details |
| Status | Active, Inactive |

Optional arrival/access details: directions, vehicle access instructions, horsebox/trailer parking, opening hours (simple descriptive hours initially), visitor instructions, emergency access instructions. Restrict security-sensitive details such as gate codes; no public publishing. Manager contact linkage does not grant security access.

Location detail links to resident horses, relevant customers, packages/quotas, facilities, assigned staff and activities in scope.

### 7.2 Facility profiles

Extend existing per-location facility records rather than creating new parallel ones.

| Field | Requirement |
|---|---|
| Facility name | Required (e.g. Main Outdoor School) |
| Facility type | Standard list with Other/custom provision |
| Description | Optional |
| Primary photograph | Optional |
| Dimensions | Optional descriptive value (e.g. 20 × 40 m) |
| Maximum capacity | Optional positive whole-number limit where applicable |
| Surface type | Optional |
| Access | Internal use only / Available to visitors |
| Status | Operational, Temporarily unavailable, Inactive |

Initial facility types (reuse existing vocabulary and identifiers, supplement where needed): indoor arena, outdoor arena, dressage arena, jumping arena, lunge pen, horse walker, cross-country course, horse shower, stable, paddock, field, isolation stable, field shelter, tack room, feed room, hay/straw storage, horsebox parking, toilets, clubhouse, viewing area and car park. Extensible/custom labels must not alter security or booking policies.

Preserve the agreed future single-booker model: no separate shared/exclusive booking modes or split-cost logic; the rider capacity informs the customer of facility rules. Access labels prepare future booking eligibility but do not introduce public bookings, calendar availability or visitor approval workflows in M4.

### 7.3 Capacity boundary

Keep existing transactionally enforced per-location/per-package quotas and admission/departure rules, including zero-cost resident packages. Distinguish these commercial quotas from physical stabling/grazing capacity. If recording aggregate physical provision (e.g. number of stables) as optional descriptive information, do not infer stable occupancy from resident horses or package counts. Do not introduce new physical-capacity enforcement, individual stable/paddock assignment, allocation maps, waitlists or automatic availability calculations in M4. The owner explicitly deferred individual stable/paddock allocation.

### 7.4 Non-operated locations

Reuse standard name, address, contact and directions fields for independent personal locations (private land or non-HorseLane yard) and a minimal organisation-local external venue directory. External venues are descriptive records, not operated/verified locations and not linked automatically to another tenant. No organisation onboarding, subscription, calendar integration or mandatory HorseLane membership is required for these records.

## 8. Service-provider directory

A provider can be a sole trader, practice, supplier or company. Personal and organisation directories remain independently scoped. Providers need no login. Reuse the same contact/address/image patterns; do not implement a marketplace, public supplier search or external lookups.

| Field | Requirement |
|---|---|
| Business/trading name | Required |
| Categories | One or more; extensible |
| Contact name(s) | Optional multiple named/labeled contacts |
| Address | Optional shared address fields |
| Telephone numbers | Multiple |
| Email addresses | Multiple |
| Emergency telephone | Optional |
| Website | Optional |
| Account/customer reference | Optional (private to record holder) |
| Preferred payment method | Optional (Cash, Bank transfer, Online payment) |
| Notes | Private to record holder |
| Status | Active, Inactive |

Initial categories:

- Horse care: veterinary practice, farrier, equine dentist, physiotherapist, equine massage therapist, nutritionist, worm egg count laboratory.
- Supplies/maintenance: hay, straw, feed, bedding, fencing contractor, machinery contractor, waste removal.
- Other: riding instructor, horse transporter, saddle fitter, insurance provider, accountant, photographer, event official.
- Other/custom categories, with support for multiple categories per provider.

Practice or business may have several named contacts (reception, named vet, etc.). A nominated provider can be associated with an organisation or specific location (including preferred provider designation), or with an individual horse (preferably linked for vet, farrier, dentist). Suggestions may default to the organisation/location preferred provider but the individual horse may have a different provider; no mandate or automatic override. Personal and organisation owners maintain their own directory records. Expose nominated provider details only to appropriate permitted horse/organisation scope. Do not leak unrelated notes, private payment/account references, other personal providers or lists across tenants.

No appointment, reminder, treatment, payment, purchase, recurring service or invoice automation at this stage.

## 9. Cross-cutting UI improvements (owner M3 feedback)

Update UI_Design.md with the following permanent rules.

1. **Responsive forms:** centre sign-in with a comfortable maximum width (approximately 480px); shorter record forms have an appropriate content width and remain fully responsive. Use the available width for data-rich collections. Do not stretch short forms edge-to-edge on desktop.
2. **Search clearing:** clearing a horse search field, including through an obvious clear control, restores the unfiltered authorised results without requiring a hidden additional submit action. Preserve unrelated filters unless explicitly cleared. Apply shared behaviour to comparable collection searches.
3. **Conditional entry:** existing-customer choice never displays unrelated new-customer fields. See §5.2.
4. **Sticky footer:** keep footer at bottom of viewport when content is short, naturally after longer content. Use shared shell layout, not a fixed overlay that covers content. Allow entire page to reflow without horizontal clipping.
5. **Consistent visuals:** retain approved Lora serif typography, Country Estate palette, existing HorseLane artwork, primary sidebar/offcanvas navigation, record-specific tabs only, one main heading, clear primary actions, immediately adjacent clickable checkbox labels and direct secure POST sign-out.
6. **Formatting:** dates e.g. 16 Dec 2026; times 14:30; combined 16 Dec 2026, 14:30 using Europe/London display where appropriate; GBP £125.00 (existing exact monetary handling). Preserve input and machine storage formats. Use shared helpers.
7. **Accessible responsive controls:** labels, keyboard/focus, error feedback, meaningful alt text, active state with non-colour indicator, link target clarity, no overflowing actions/panels and no document-wide horizontal scrolling at ordinary or narrow viewport/200% zoom. Allow local table scroll when necessary. Do not hide overflow to mask defects.
8. **Efficient everyday navigation:** keep advanced association/loan workflows contextual; minimise repeated selections, duplicate headings, duplicated navigation and unnecessary intermediate prompts. Keep meaningful consent and consequential-action checks.
9. **Development fixtures:** realistic names, cards and photos/placeholder states. No artificial UAT prefixes in user-facing names; retain synthetic-development safeguards internally and in private instructions.

## 10. Primary photographs and logos — bounded local implementation

M4 expressly includes optional primary photographs for horses, people, operated locations and facilities, and optional organisation/activity logos. Use a single shared local media mechanism and replacement/removal workflow; no galleries, passports, attachment/document system, cloud storage, CDN, external media service or public publishing.

Implementation defaults for fast, secure delivery: accept common raster images (JPEG, PNG, WebP where supported by installed image processing); verify decoded image type rather than trusting extension or browser MIME; reject SVG, executable/polyglot or unsupported content; bound upload size and decoded dimensions, re-encode and strip metadata, including embedded location data; generate an appropriately sized card rendition. Use sensible limits, proposed starting defaults 8 MiB input, 24 megapixels decoded, 2048px maximum dimension for processed primary image, and a smaller rendition for cards. Document actual supported limits, formats and implementation choices. Correct orientation where feasible.

Reuse configured private storage outside public roots, opaque generated identifiers and authorised delivery endpoints. Enforce owner/tenant/record permissions on upload, replace, remove and read, including direct image URL requests. No executable uploads, user-supplied storage paths, publicly enumerable images, public unapproved caching or original filenames/secrets in logs. Fail safely when storage or image processing is unavailable; retain existing valid image on failed replacement. Clean up only newly generated unreferenced milestone-owned files under an appropriately scoped safe lifecycle; never delete unrelated or user-created media. Exclude runtime media from Git. Existing artwork is unchanged.

Use already installed/approved capabilities. If missing capabilities require Wamp/system changes, substantial dependencies, external services or permission changes, report the exact blocker and proceed with unaffected work. Do not modify system configuration without explicit approval. Photograph capability is not considered delivered merely because placeholders exist.

## 11. Implementation, migration and verification

- Update the roadmap, decisions, relevant domain/identity/data/UI/testing specifications and AGENTS.md if needed to reconcile the approved scope. Preserve existing filenames except this new spec and new milestone review; no historical report rewrite.
- Implement from the current accepted baseline on a dedicated M4 branch (suggest `codex/m4-core-records`). Reuse shared services, templates, permissions and routes. Deliver coherent full slices but do not stop for intermediate owner approvals of routine work.
- Make reviewed, non-destructive MariaDB migrations explicit `ENGINE=InnoDB`; preserve existing rows, relationships, prices, effective periods, permissions and fixtures. Avoid fabricated personal details, invented dates, lossy name splitting and duplicate identities. Follow current migration/recovery rules and run against designated local development/test schemas only. Existing records remain usable without optional fields.
- Maintain separation of personal and tenant-local data. Explicitly document field visibility and authority mapping for linked profiles, emergency contact views, provider nominations and images. Preserve M2/M3 session, TLS, CSRF, Origin, prepared statements, validation, historic isolation, audit and logging protections. Do not introduce secret-bearing URLs or log sensitive values/attachments unnecessarily. No changes to approved system/logging settings.
- Extend existing tests, exercise actual MariaDB on both CI target versions, check scoped reads/writes/search/media, role and location bypass attempts, inactive/archive effects and linked/unlinked cases. Use focused browser/headless checks instead of takeover of the owner's physical desktop. Native accessibility/manual checks not actually performed must remain explicitly recorded.
- Follow F48 for established tests, scoped local migrations/synthetic fixtures, milestone commits/pushes to existing origin and CI corrections. Run targeted checks during development and one consolidated regression/CI pass before handover. No redundant full suite solely to generate repeat status reports.
- Preserve manual development data. Private synthetic UAT desk outside document roots/repository should use realistic scenario names, direct URLs and exact accounts/steps/expected results; approved synthetic mail mechanism only. Never expose codes or credentials in Git or public pages.

## 12. Acceptance criteria and consolidated UAT

| ID | Outcome |
|---|---|
| M4-01 | Independent owner can create a horse with minimal required data, complete optional profile, search both names, update primary photo, and see correctly rendered card/detail. Existing horse names and history survive. |
| M4-02 | Authorised users edit structured person profiles, multiple labelled contact methods and addresses; one Directory record appears in each appropriate role-filtered view. A local non-user contact remains usable without an account; login email is independent. |
| M4-03 | Multiple emergency contacts, next-of-kin designation and priority are retrievable quickly from authorised horse/person/customer context; unauthorised users and other tenants cannot access them. |
| M4-04 | Customer can be created from existing contact or new contact, with correct conditional form fields, notes/status/billing preference and independent declared responsibility links. Location-specific lists and historical package values remain accurate. |
| M4-05 | Yard-initiated and owner-initiated admission can reuse an existing personal horse via permitted selection and explicit consent. No unauthorised horse discovery, duplicate active residency, automatic transfer or quota bypass; no account required for traditional non-user customer path. |
| M4-06 | Organisation and activity profiles, contacts, logo, descriptive staff title and existing location/activity roles work across premises-free and multi-location organisations without broadening permissions. |
| M4-07 | Operated location and facility profiles are editable in proper scope; personal independent location and external venue records remain distinct; commercial quotas remain enforced without inferred physical stable occupancy. |
| M4-08 | Each portal's service-provider directory supports categories, multiple contacts and nominated/preferred providers at applicable organisation/location/horse scopes. Personal override works; other private provider records remain inaccessible. |
| M4-09 | Authorised image upload/replacement/removal and rendition retrieval work; invalid/oversized uploads and unauthorised cross-record/tenant media access are rejected; placeholders render where no media exists. |
| M4-10 | Desktop and narrow viewport forms, immediate search clearing, checkbox/actions, sticky footer, Country Estate styling and record-context navigation work consistently; verify available automatic checks and record any manual/native accessibility gaps. |
| M4-11 | Existing M2/M3 acceptance and regression protections remain intact; migrations preserve user data; CI passes both MariaDB versions; no secrets/real customer data or runtime media in Git. |

Provide **one consolidated owner UAT walkthrough** with a small set of practical scenarios covering these outcomes. Avoid asking the owner to manually reproduce automated permission/security tests or repeat all previously accepted scenarios. Suggested grouping: personal horse/profile; Directory/customer/emergency details; existing-horse admission; organisation/location/facility profiles; provider nomination; responsive forms/search/photo UX. Preserve realistic fiction and provide direct links and expected outcomes.

Create `docs/M4_REVIEW.md` recording completed scope, migration evidence, tests/CI, design choices, outstanding/manual verification, and any deviations/gaps. Report concise handover with links to working local routes/private guide. M4 is not automatically accepted by automated testing.

## 13. Explicitly deferred and approval boundaries

- Detailed horse care chronology, passport/competition-specific verification fields, vaccination/other treatment-specific data, clinical documents, reminders, medication and appointments: separate upcoming horsecare specification.
- Individual stable/paddock allocation and advanced physical capacity; future waitlists/resource reservations.
- Commercial finance (charges, invoicing/payments, statements, accounting/export), full public booking/calendars, visitor approval changes, competition/events/member workflows, live notifications, provider marketplace, subscriptions, account takeout/closure expansion and advanced sharing/loan policies outside existing requirements.
- Public publishing, real customer data, live SMTP/payment, external APIs/paid services and any hosting/deployment.
- No unauthorised Windows/Wamp/Apache/MariaDB service, account, privilege, hosts/certificate, trust-store, logging or permission changes. No physical computer/desktop control without explicit approval. No destructive operations on non-disposable data, main merge/direct push or subsequent milestone implementation without separate approval.
- Consider the milestone a single authorised local package once the owner sends the implementation instruction. Stop at ready-for-review on the M4 branch after verification; do not merge M4, deploy or start the next milestone until the owner accepts.

## 14. Owner UAT amendments — F55 (binding over earlier implementation defaults)

The owner requires comprehensive horse create/edit with integrated optional photo management; signed-in own-person My profile; collapsible emergency/NOK before additional contacts/addresses; horse/person photos and organisation logos only, with other existing media preserved. Providers use controlled extensible multi-category lookups and category-filtered/server-validated nominations, without person emergency/NOK sections. Current registered-customer contacts and basic eligible owned/accepted-loan/shared horse identification are live, field-limited, consent/tenant/site-authorised projections, not manual snapshots. Appropriate operational emergency access is required; private DOB/notes/horse data and unrelated information remain excluded. Local non-user contacts and historical snapshots remain independently retained.

Remove duplicate Directory/Organisation profile navigation in favour of Customers/shared Directory and Organisation setup. Correct arrivals highlighting, contextual arrival entry points, shared navigable breadcrumbs and default owner all-location collections with scoped filters/operations. See UI_Design.md F55 and IDENTITY_AND_PERMISSIONS.md for the field/authority contract. All earlier history/security/hosted gates remain; M4 is unaccepted. M5 is now identified by the owner as Horse Care and Extended Operations, including a reusable month/week/upcoming-event agenda calendar, specification only. Do not implement the calendar or start M5 here.

## 15. Owner UAT pass 2 — F56

Apply UI_Design.md F56: deliberate structured/legacy name completion, the exact shared nine-choice emergency/NOK lookup with Other description, Label/Value contact inference, clear UELN label and prominent permission-limited veterinary telephones. Keep existing customer/person identity fixed; show current authorised personal values read-only in view and edit, retain separate intentional nominated contacts and organisation-specific editable metadata. Remove the redundant login success banner, place Edit near record summaries, constrain tenant logos and show them modestly on overview; collapse optional Preferred providers. These are focused M4 refinements, not M5 scope or formal M4 acceptance. Preserve existing data, media, consent and historical records.

## 16. Formal acceptance — F57

The owner reports final M4 UAT passed and formally accepts this local milestone. The authorised M4 merge/main CI completed successfully; see M4_REVIEW.md §9. Earlier acceptance/merge holds describe prior checkpoints. Complete local M5 is separately authorised by M5_HORSE_CARE.md/F57; no M5 acceptance/merge, M6 or deployment is implied.

## Approved M7.5 profile editor presentation

Edit profile uses the comprehensive existing horse save, a shared shallow meadow header, About [stable name] fields and adjacent/stacked photograph management. Retain every current profile field and allowed unknown/optional value, including full date of birth, separate known/estimated birth year, identifiers, standing care facts, declared responsibilities, preferred providers, notes and status. Passport/microchip and other optional sections open for their own errors. Buttons for Sex are native radio controls, including Unknown; Colour remains the approved controlled list. Current 8 MiB/24-megapixel private image safeguards supersede the illustrative 20 MB mockup caption. Replacement/removal is staged until atomic Save, and Cancel/failed validation leaves saved data/image intact. No placement, ownership, linking or care-access changes are part of this editor.
