# HorseLane — Identity and Permissions

**Date:** 15 December 2026  
**Status:** Confirmed product invariants; confirmed foundation direction with detailed workflows still requiring approval.
**Companions:** `HORSELANE_SPEC.md`, `ARCHITECTURE.md`, `DATA_MODEL.md`, `UI_Design.md`.

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Required behaviour

One individual can own horses, manage organisations, work for another yard, join clubs and enter events. No exclusive account type. Organisations must operate with unregistered customers, and public guests can book and enter competitions without registering. The standard `my.` portal is available to registered individuals at no separate charge; full My Horse is activation of additional features. Historical authorised records survive the end of relationships, including when full My Horse is deactivated. Account closure includes Takeout and does not extinguish debts, membership or livery contracts.

Tenant-local/canonical linking and session direction are confirmed in M0_RESPONSE.md. Detailed workflows below remain proposed unless explicitly confirmed. Detailed guardian verification, shared/loan amendment and transfer authority, retention, MFA for non-admin users, and exact invitation/session policies require approval before dependent production implementation.

## 2. Identity versus local records

| Concept | Meaning | Authority |
|---|---|---|
| Person | Canonical private platform identity for a verified or explicitly established individual | Identity service; not a public directory |
| Account | Credentials, verification, lifecycle and sessions linked to a person | Platform identity service |
| Organisation contact | Organisation's own record of a customer, guest, rider, staff member or other person | That organisation |
| Contact link | Approved association between a local contact and a canonical person | Controlled identity workflow |
| Relationship | Membership, staff assignment, livery customer, representative or other association | Relevant organisation or personal owner |
| Entitlement | Feature access from standard rights or subscription | Platform entitlement service |
| Horse profile | Personal horse record with explicit ownership/care authority | Authorised personal context |
| Organisation horse record | Local horse record used for operations, optionally linked to a canonical horse | That organisation |

An unregistered contact need not be a globally deduplicated person. This deliberately avoids turning a locally entered name/email into an authoritative identity shared with other tenants. A tenant can manage its own details even when the corresponding individual is not registered. Linking later creates an association, not a second login or automatic overwrite. A canonical person can have multiple local contacts pending reconciliation. Organisation operators cannot search all platform users by name or enumerate email addresses. Personal updates do not silently replace historic business records; decide which contact details can be proposed/shared and keep snapshots where needed.

Horse records follow the same principle: a yard can create a local horse before the owner registers. The eventual linked personal horse profile is not a permission grant to the yard's staff, and one local horse's notes do not become another yard's notes. Duplicate names, passport numbers or owner email are not sufficient proof of authority. Identity and access decisions must precede any merge.

## 3. Account lifecycle and authentication

Approved M2 account states are pending verification, active, suspended and closed; destructive closure remains deferred. Suspension denies existing as well as new protected actions without cancelling operational relationships. One canonical person has one immutable account ID and unique verified email login, with separate secure portal sessions, never duplicate accounts. Tenant-local contacts may share emails and need no account; email equality is not person/link proof. Independent registration from age 16 needs no invitation or organisation. See §11 and M2_DECISIONS.md E01–E02/§10.

### 3.1 Registration and login

1. User registers independently through the personal portal without invitation or organisation, or optionally follows an invitation into the same identity service. Standalone personal use remains valid with zero organisation associations.
2. Verify the login identifier via a short-lived single-use challenge. Activation of identity does not establish authority to claim unrelated contact or horse records.
3. Authenticate using an established PHP authentication library/API, with server-side session state. Use `password_hash`, `password_verify`, `password_needs_rehash` and an approved algorithm/cost benchmarked on shared hosting. Store only hashes; support long passwords, rate limits and generic error messages.
4. Resolve actual permitted contexts after authentication. The same credentials may authenticate `my.` and `app.`; staff privileges are scoped and not stored as an authoritative long-lived client claim.
5. Rotate session IDs after login/elevation; invalidate on logout, reset, closure or revocation as appropriate. Enforce idle and absolute expiry server-side. Use host-only `Secure`, `HttpOnly` cookies, preferably `__Host-` compatible, with appropriate SameSite policy and CSRF protection. Never set Domain to `.horselane.co.uk` for a shared login cookie.

Confirmed initial cross-portal approach: same identity service with separate host-specific sessions, allowing reauthentication if secure SSO is not ready. If SSO is implemented, use an established protocol/library or reviewed single-use handoff bound to recipient host, browser session, nonce and short expiry; allowlist return destinations. Do not send passwords/session IDs through URLs. No public `accounts.` frontend is needed. Seamless SSO, protocol and issuer location are deferred.

Password reset and identifier change require verified, expiring, single-use challenges; use generic responses, rate limiting and session revocation. Changes to sensitive credentials require recent authentication. Never log secrets, reset links or tokens. Define recovery paths for lost email and MFA without allowing support staff to bypass identity proof.

### 3.2 Privileged administration

`admin.` is the platform operator surface, not organisation accounts. Mandatory MFA for all platform admin access before production, with independent privileged grants and session/elevation. An ordinary login never gains admin access merely by possessing an organisation owner role. Admin grants require explicit controlled provisioning; no public signup as admin. Use least privilege for subscription operations, support, security and privacy requests. Avoid broad routine browsing of tenant data. Exceptional access must be purpose-bound, limited in time/scope, recorded and reviewed; no unrestricted impersonation. The same immutable account identity holds separately provisioned privileges; a second admin account is not permitted (F42). Actual admin functionality is deferred/denied in M2. MFA for organisation owners and financial administrators is recommended; final policy open.

## 4. Controlled linking and onboarding

### 4.1 Organisation creates a contact

Authorised staff enter only required customer details. The record is local to their organisation; no login, My Horse entitlement or global identity is created as a side effect. They may record horses, payments, membership and guest transactions. Invitations are optional. A person who never registers remains a valid customer.

### 4.2 Invite existing customer to activate

- Staff selects a specific contact and permissible relationship, confirms destination, and issues an invitation with scope, issuer, intended recipient, expiry and random high-entropy secret (store hash only). Do not include private record contents in invitation mail.
- Recipient signs in or registers and verifies the intended channel. Require evidence of the right to claim this particular contact, not simply the same email in another account. If channel mismatch, shared address, existing conflicting link, minor or disputed authority, suspend claim and route to authorised review.
- On explicit confirmation, transactionally consume token, check current authority and link contact to person. Record actor, scope, time and outcome. Repeated requests must be safe; no token replay. Avoid revealing whether another person's account exists.
- Existing permitted customer history appears in `my.`; private notes and other people's information stay restricted. Full My Horse activation is independent. Later changes of contact details do not break the established association.

### 4.3 Registered owner joins a new yard or club

The person can accept an invitation or request to join a published organisation. Administrators approve the correct customer/member relationship. No platform-wide directory of private contacts. For new horse onboarding, show only locations eligible through that owner's approved livery relationship. For a new organisation, complete join/approval before location selection. Placement is a separate request/confirmation subject to capacity and agreement; selecting a location is not a contractual commitment. Support home/private and external non-HorseLane locations. Booking as a visitor never creates livery membership.

### 4.4 Horse linking and duplicates

Use an explicit, audited link request between local organisation horse and existing or newly created personal profile. Verify the claimant's authority (owner or authorised representative), allow the organisation to verify its operational relationship, and do not disclose unrelated private profile fields. Do not auto-merge by name, description, passport/microchip identifier or owner email. Conflicts must remain separate until resolved by appropriately authorised parties. Prefer reversible alias/link reconciliation over destructive merges; preserve IDs, invoices, competition results and provenance. Cross-tenant deduplication is a restricted operation; never let one organisation edit another's contact/horse records. Multiple owners and loans are confirmed capabilities; care grants, amendment/termination authority, sale/transfer and disputes still require approved workflows. Until then, do not implement irreversible ownership transfer or expose unsupported sharing.

## 5. Roles, grants and authorisation

Use role-based permissions plus resource/context checks. Job title, employment type, membership and subscription are not permissions. One person may hold multiple roles, including scoped staff permissions and personal customer access. A staff assignment can be held by an unregistered contact; system actions require authenticated identity and active grants.

Proposed permission keys use stable `resource.action` names, e.g. `organisation.manage`, `location.manage`, `facility.manage`, `booking.approve`, `visitor.manage`, `livery.manage`, `horse.care.read`, `task.complete`, `finance.read`, `finance.record_payment`, `finance.issue_invoice`, `event.manage`, `result.publish`, `communication.send`, `staff.grant`, `subscription.manage`, `privacy.export`. Final catalogue is module-specific.

Grant scope is one organisation and optionally one business activity, location or operational group (team/event). Support organisation-wide role assignments and narrower assignments without assuming access at sibling locations. Multiple scopes on a resource must be checked against the action and policy, not a blind union of unrelated grants. Grants cannot cross organisations. A grant may have start/end/revocation dates. Delegation cannot exceed the grantor's authority or give platform admin access. Guard against removing the last organisation owner; ownership transfer requires explicit review. Role template changes must not silently escalate privileges; audit and confirm affected assignments.

| Example role | Suggested access | Explicit non-access |
|---|---|---|
| Organisation owner | Organisation settings, scoped business operations, staff and entitlements | Other organisations; platform admin |
| Yard location manager | Facilities, customers/horses, bookings and duties at assigned location | Other locations unless separately granted; finance unless granted |
| Groom / yard assistant | Assigned tasks and necessary care instructions; service completion | Customer finances, private owner diary |
| Club treasurer | Club finances, expenses, statements and exports | Unrelated yard finances, unrestricted horse records |
| Club secretary | Membership and approved communications | Financial write access unless granted |
| Team manager | Team members, team event coordination and communications | Other teams and whole-club finance |
| Venue ground staff | Assigned facility/maintenance tasks | Private guest financial details |
| Personal customer | Their authorised bookings, invoices, memberships, results and horse records | Staff notes and other customers' data |
| Guest | Own verified transactional link and public pages | Organisation portal and private records |
| Platform support | Narrow approved support action | Unrestricted tenant browsing or financial changes |

These are proposed templates, not hardcoded role labels. Personal authority arises from explicit subject, ownership or delegated relationship, not the organisation staff role. Entitlements gate module features in addition to permissions; subscription expiry must not erase records or deny required personal historical access. Commercial grace/read-only rules are open.

### 5.1 Mandatory authorisation evaluation

For each read/write/search/export/job/download, determine verified actor (or guest capability), surface, intended action, resource and authoritative tenant/subject. Check account/session status; grant scope and effective period; record relationship and visibility; required entitlement; resource status and specific restrictions (ban, booking rules, etc.). Reject when ambiguous or absent. Derive tenant from trusted membership plus verified target resource, never from a request header/ID alone. Re-evaluate on write within the appropriate transaction where revocation or a race matters. Public responses contain only deliberately published fields. A cross-tenant personal aggregate uses authorised subject-specific projections, not an unscoped organisation query.

## 6. Guests, approval and bans

Public event entry and facility hire never require a HorseLane account. Collect necessary contact, booking/entry and payer details only. A guest may pay for someone else's entry. A guest record is local to the organiser/operator; do not infer identity from a name. Use verified email or other approved channel and scoped booking management token. Store random token hash, intended transaction, action scope, expiry and revocation; protect from replay where single-use. Avoid referrer/log leakage, and exchange links for a short guest session where appropriate. Do not disclose other bookings based on supplied email. Guest link cancellation/payment actions require applicable verification and policy checks. A later authenticated claim follows explicit evidence and controlled link workflow.

Visitor approval and bans are **organisation-wide** and apply across existing and future locations. Proposed statuses: unapproved, pending, approved, banned. First-time public facility visits require approval; existing approval permits booking only where facility and booking policy allow. Internal-only facilities remain unavailable. A ban prevents new public bookings and competition entries across that organisation; it does not restrict unrelated organisations or erase historical records. Existing future commitments, membership and refunds are handled by authorised administrator review, not silent deletion. Existing contracts remain distinct. Proposed ban record includes reason (private), actor, dates, audit and optional expiry; policy on expiry and appeal remains open.

Match a visitor to an established local record using verified contact/account evidence. Apply existing bans during account linking and guest checks. Ambiguous matches are reviewed rather than auto-merging or publicly labelling someone banned. Do not claim that email verification prevents all evasion; manual review remains necessary for new identifiers. Do not create a platform-wide ban list from local bans. The exact guest anti-abuse and approval timing policy remains open.

## 7. Historical access, Takeout and closure

Keep dated relationship periods, record provenance and explicit access policies. Ending livery/club membership revokes current operational privileges, not access to authorised historic invoices, payments and results. Former yards cannot read new private horse records merely because they previously housed the horse. Personal history must remain available without full My Horse. Distinguish organisation-owned originals, personal records and customer-facing copies/projections. Private committee/yard notes are not ordinary portal-visible records; statutory data access requests need a separate review process, not automatic denial.

Takeout is available on demand and on account closure, independent of subscription. Proposed export: human-readable PDFs and machine-readable CSV/JSON plus authorised attachments in a ZIP. Reauthenticate, create a subject-scoped export job, check authorisation at generation and download, exclude other people's private records, store privately and send a time-limited secure download link. Log access and expire temporary archive under approved policy. Handle closure so the final archive remains accessible through a narrow verified mechanism after ordinary login ends, if needed. Explain active obligations and unresolved subscriptions; do not cancel real-world agreements or remove organisation records by default. Retain/erase/anonymise according to approved lawful policy, including backups. No destructive closure automation until retention, controller/processor obligations and handling of minors/representatives are reviewed. This is a product design, not legal advice or a completed GDPR assessment.

## 8. Acceptance tests

| ID | Scenario | Expected |
|---|---|---|
| ID-01 | Nonregistered local contact has livery and invoices | Normal operation, no login required |
| ID-02 | Verified invite claimed by existing account | One account; correct contact linked; no unrelated data |
| ID-03 | Invite replay, expired or wrong recipient | Rejected; no link |
| ID-04 | Two contacts have same email/name | No automatic merge or disclosure |
| ID-05 | Manager at A submits ID for location B | Denied unless expressly granted |
| ID-06 | Club treasurer requests unrelated yard finance | Denied |
| ID-07 | Former livery customer opens old invoice | Authorised access remains; current booking privileges do not follow |
| ID-08 | Former yard attempts to view new owner diary | Denied |
| ID-09 | Approved guest books sibling location | Recognised organisation approval; local facility rules still enforced |
| ID-10 | Banned guest/account attempts public entry or booking | Denied in banning organisation only |
| ID-11 | Guest token used to read another booking | Denied |
| ID-12 | Ordinary owner accesses admin host | Denied; privileged session/MFA required |
| ID-13 | Deactivate full My Horse | Standard history and Takeout remain accessible |
| ID-14 | Staff grant revoked while session active | Next protected action denied; no stale permission bypass |
| ID-15 | Export and account closure with active livery | Only authorised data exported; obligations/history handled separately |
| ID-16 | Organisation A searches/exports/caches B data | No leakage, including attachment and indirect queries |

## 9. Review gates

Tenant-local canonical linking and host-session direction are confirmed; shared/loan capability and independent account age 16 are confirmed in §10. Before dependent features approve detailed horse/guardian authority and claim workflows (D03), MFA mechanism/recovery, delegation/permissions, guest proof/ban reconciliation, shared email, account recovery, Takeout/retention/controller duties (D16/D20) and subscription lifecycle. Seamless SSO is deferred. Until approved, implement only independent foundations with safe defaults and synthetic data; do not guess authority to access private records.

References: https://www.php.net/password-hash ; https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html ; https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html

## 10. Confirmed shared/loan arrangements and junior representation

**Confirmed (15 December 2026, owner response §5):** Support multiple owners and loan arrangements without duplicating a horse solely because it has multiple owners/keepers. Record effective dates, historical arrangements, agreement documents and descriptive work/cost responsibilities. No mandatory chore rotation, automated daily allocation calendar or automatic cost split is implied. Explicit access grants are required; sharing or loan status does not expose private financial/personal records. Authority to amend, transfer or terminate arrangements, joint approval and disputes remain open (D03/F19).

**Confirmed (15 December 2026, owner response §5):** Minimum age for independent HorseLane account access is 16. Under-16 riders/members may participate through a parent or authorised guardian operating on their behalf, including memberships, entries and payments; this is not a minimum club-membership or competition age. Keep rider, member, horse owner, account holder and payer distinct; no child account or fake shared login is required. Verification, consent, guardian disputes, visibility and transition to independent access at 16 remain open (D03/F20).

Tenant-local contact/horse records with explicit canonical links are confirmed foundation direction. Final invitation/claim evidence, guardian grants, per-record historical visibility, shared email policy, granular permissions and recovery remain subject to approved workflows. MFA is mandatory before production privileged admin use; mechanism/enrolment/recovery remain open, but the same-account/separate-privileged-session choice is confirmed in F42/F43. Initial reauthentication between host-specific sessions is accepted; no seamless SSO requirement.

## 11. Approved M2 identity and authority baseline — F42–F47

M2_DECISIONS.md §10 is the current owner disposition and supersedes earlier open/proposed wording on these matters. One person has one immutable account ID and a unique verified **email login**, not a username or separate customer/staff/owner/admin account. Tenant contacts may share email and exist without accounts. Email equality is never proof of a contact link. Independent signup from age 16 requires no invitation, organisation, horse, location, subscription or tenant grant. Optional customer/membership/staff relationships do not define the account.

The owner approved E02 authentication defaults with **60-minute idle / 12-hour absolute** host-specific sessions, 5-minute recent authentication for sensitive actions, server-side revocation and separate host reauthentication. The approved password/challenge/rate defaults are specified in M2_DECISIONS.md E02; extension/cost/runtime and security checks precede implementation. Account states pending verification/active/suspended/closed are approved; destructive closure and lost-email adjudication remain deferred/blocked. Unique email changes require recent authentication, new-address verification, atomic uniqueness checks, old-address notification and appropriate session/challenge revocation. No public directory or support password bypass.

Two-party contact claiming/invitations and owner-only minimal delegation are approved (E03–E04). A specific authenticated claimant consents; the currently authorised issuer confirms individual authority before linking/disclosing. Revalidate invitation, tenant, scope and issuer authority transactionally; replay/conflict/minor/disputed cases fail closed. Staff grant acceptance is distinct from contact-link consent. Staff-only revocation does not erase independent customer/history authority.

The same account may later hold privileged grants, but admin sessions require separate authentication/elevation and approved MFA; no duplicate admin account. Actual privileged functions stay denied in M2. Co-ownership/transfer/advanced delegation/guardian proof and transitions remain deferred as in M2 §4. Existing role examples do not grant future module rights by wildcard.

Standalone My Horse/private or non-HorseLane locations are confirmed future capabilities, with no organisation account/subscription required. Joining/leaving subsequently preserves existing person/horse identities and authorised historical data; it never grants a former yard new private records. M2 builds independent identity, not horse management. Synthetic fixed-page codes are the initial delivery; convenient email activation/recovery links remain a requirement after logging privacy verification. No real mail/data, system changes or hosted deployment is authorised.

## Current M2 implementation evidence

The approved independent-account and optional organisation foundations are implemented locally on codex/m2-identity. Existing verified identity is reused across my/app and ownership/staff/contact associations. Two-party confirmation rechecks current issuer authority and verified recipient; customer-link consent and optional staff-grant consent remain distinct. Staff revocation/self-departure preserves independently authorised contact projection/history. Location-scoped commands/reads are filtered server-side; stale tabs carry explicit organisation IDs. Owner removal/transfer and privileged admin functions remain blocked; guardian/minor linking, lost-email adjudication and horse functionality stay deferred. Exact results and unexecuted checks are in M2_REVIEW.md. Fixed-page synthetic codes only; URL secret and real-data logging gates remain. No real mail/customer use or hosted readiness implied.

## M4 profile authority — F54

Core profiles retain the existing actor/session and organisation/site capability boundaries. Directory role labels and staff job titles are descriptive; they grant no access. Profile contact email never changes login email. Linked personal profiles are not automatically copied: an explicit current-account action shares only a snapshot of approved name/contact/address fields with a currently confirmed tenant contact. DOB, private notes, emergency contacts and photos are excluded. No background propagation; withdrawal stops new sharing while authorised historical copies remain. Horse-context emergency/provider projections expose only necessary authorised contacts, not private provider references/notes/payment details or private personal profiles. Every media read/write is independently authorised against its parent record and scope; knowing an opaque media ID is insufficient. Existing-horse admission requires owner choice/consent and yard confirmation, with live account link, site capability, primary-home and quota revalidation. No legal ownership, guardian authority or financial liability is inferred.

## Current customer contact authority — F55 supersedes snapshot updates

A current two-party confirmed customer contact link, active account/customer relationship and current actor capability authorise a live projection on every read. Project current display/structured name, telephone/contact email/methods and relevant primary/correspondence/billing addresses. Do not expose login credentials, personal DOB/notes, unrelated addresses, private provider references or private horse profiles. Emergency projection includes name, relationship, primary/additional telephone, email, priority and next-of-kin flag, excluding private emergency notes. Organisation-specific notes/status/financial preferences remain local and editable; personal projected fields are maintained by the person only. Unlinked non-user contacts remain locally editable; ended links stop new live access and old snapshots are historical, never current fallback.

Organisation-wide customer readers may view eligible owned/accepted current loan/shared horse stable/registered names and involvement only. These are not private profile links and grant no admission/control authority. Scoped operational readers require a current permitted site/customer residency context and see only corresponding authorised horse identities; revoking a staff/horse/contact grant takes effect on the next request. No similarity matching or global horse/person directory. F54 snapshot artefacts and audit/history are preserved; its manual sharing actions are disabled.

## M5 field and capability mapping — F57

Personal controllers access their own horse care; accepted co-owner/loan sharing needs explicit care-read/care-record flags, shown before the existing consent POST. Legacy basic-detail shares grant neither. Current share state/dates and canonical identity are rechecked; granting care record access does not expose private profiles, costs, notes or separately private documents. Contributions keep their originating person's context and recorded-by provenance, not a duplicate horse identity.

Organisation horse.read/horse.manage govern care in permitted sites. Location-free operational events require organisation.manage; the foundation reader role gains no module authority. Rota management reuses staff.grant organisation-wide or location.manage at a site; staff can additionally view their own shift while their assignment remains current. Scoped projections of a multi-location/shared appointment expose only eligible participants and omit unrelated notes/participant text; completion remains per authorised horse. Job titles/customer relationships alone grant no care/rota access.

Explicit operational care may be projected across a confirmed horse association. Private cost/notes are available only to recorder or originating organisation management; private organisation documents additionally require that recorder/management authority, and only recorder/management may amend document sharing/metadata. Each download/revision is independently authorised, including historical visibility. Bounded history receipts preserve previously authorised operational records after departure/revocation, but never later records or live due/appointment/contact access. Tenant membership/site capability is still checked for retained history. Reminder source/recipient/status/opt-out are checked again at execution and notification opening; stale inaccessible payloads become neutral. No real mail, secret URLs or broader support/admin authority.

## M5 sign-in and staff-selection refinement — F58

After successful organisation sign-in, one current accessible organisation is entered automatically at all permitted locations; several require choice and zero retain the setup/selection entry. Preserve explicit safe return destinations and organisation switching. This is navigation only: every subsequent request rechecks membership/capabilities and staff site restrictions.

An organisation-wide rota manager may see all active eligible staff as candidates, including site-scoped assignments. Saving a site-scoped staff member’s shift requires that site and its current assignment; the candidate list does not grant cross-site or organisation-wide scheduling authority. No account duplication or broader customer access is introduced.

## M6 authority and guest privacy — F60

Reuse facility.manage at the permitted site for operational booking/customer-data reads, rules/blocks, approval/decline/cancellation; organisation.manage alone controls organisation-wide booking policy, manual customer booking creation and customer recognition/bans/internal grants. Foundation facility.read permits appropriate availability/profile reading, not booking customer details or internal booking entitlement. Current operational staff facility.manage, current site-specific livery residency, or an explicit organisation-admin internal-customer grant can establish internal hire eligibility. A customer relationship, role label, email or self-selected checkbox alone cannot. Internal eligibility and first-time booking approval are separate.

Private internal hire remains available to genuinely entitled registered customers/staff without publishing a venue/facility. Anonymous views require explicit organisation/facility publication and visitor access, and exclude private records/rates. Inactive/archived resources cannot accept new reservations; authorised history remains accessible. Scoped staff stay restricted to their sites; public business projections never confer operational authority.

Registered public hire uses the existing my session/immutable account; public guests use a separate host-only book session, 15-minute single-use challenge (five attempts plus peer/email limits), and one-hour organisation-scoped hashed grant. No account is created or claimed from a typed email, including an address already registered. Preserve selection through validated relative return state; reference/ID links are non-secret lookups and require authentication or a fresh guest challenge. Opening a link does not cancel. Existing two-party customer activation can authorise historical guest bookings; bounded receipts preserve read-only history after withdrawal, not later data or new management rights. Account-owned bookings retain their own direct booker authority independently of optional affiliation.

Bans are organisation-wide at submission/confirmation and use the selected contact and verified booking identities/channels, not unrelated unverified/shared contact emails. They do not silently cancel existing reservations; the administrator sees future bookings for explicit review. Guest optional reminder preferences do not disable essential lifecycle messages. Existing admin/MFA, no impersonation, logging/real-data and M0-B gates remain.

## M7 participation and teaching boundaries — F68

Organisation management governs club configuration/members and instructor designation; location management can manage events only at its permitted operational sites, with no manufactured location for a premises-free activity. A team-manager designation grants only that current team's management/communication, never tenant-wide Directory, finance or unrelated teams. Revalidate current staff/member/guardian relationships and dates. A guest's verified email grants only its existing organisation-scoped guest identity; it is not proof of membership or another person's identity. Staff-confirmed guardian references do not create independent under-16 accounts.

Explicit self-rider selection uses the verified booker's identity; separately represented riders need a permitted guardian/member selection or authorised staff action. Typed names remain event-scoped descriptions, not account links. Check membership for the participating rider and event date. Personal horse reuse needs current owner/accepted-share authority; entry history receipts retain only the appropriate participation record after authority ends, without unrelated booker/contact/horse care/diary data. Public start/results projection requires explicit consent and excludes junior display in this local first release. Existing privacy/age/admin/M0-B/logging/launch gates remain.

M7 instructor designation plus a current compatible staff assignment grants the named instructor their own roster, current teaching calendar, app-session attendance recording and own unavailability only. It grants no wider Directory, other instructors' rosters, event/club administration or finance rights. Revocation is rechecked on each command, read and notification delivery. Personal sessions can read their own teaching schedule but cannot perform these organisation writes.

Existing two-party contact activation can expose appropriate old guest entries/memberships; email equality alone cannot. Capture bounded per-entry customer receipts and immutable membership account identity when verified, retaining read-only history after unlinking without later records. Linked-history access never becomes original-booker cancellation authority. Active account-bound club membership remains independent of an optional customer relationship. Known/declared juniors and protected guardian-represented riders cannot bypass public-display restrictions by clearing a browser checkbox.

## Organisation selection and creation — F69

Persist last active organisation by immutable account ID across separate app sessions. Recheck current capability assignments and dates on each request and login; revoked/expired preferences never grant access. Fallback: valid last selection, sole accessible organisation, multiple-choice chooser, or eligible creation/onboarding. Membership alone remains a personal association, not operational staff permission.

Server-side account creation allowances govern additional organisation creation; employment/membership/access elsewhere do not consume them. Local configurable development entitlements prepare the M8 boundary without commercial plans/pricing. Account row locking serialises allowance checks/creation; idempotent retries do not consume additional allowance. Sidebar/dashboard visibility follows enabled/non-archived configured activities plus actual capabilities/site scope; it never replaces service authorisation.

## F70 membership, organiser entry and lookup boundaries

Club edits never write persons or unrelated tenant contacts. CurrentContacts still decides whether an established authorised live personal projection is available; such details remain read-only in the club editor. Entering a participant inline creates only a tenant-local contact, not an account/claim/link; guest verification remains mandatory for guest self-service. Actual rider membership/guardian scope is revalidated rather than inferred from payer/booker, a typed name or email similarity. Competition confirmation does not approve hire/tuition eligibility. Lookup administration remains denied pending separately approved privileged MFA/provisioning, per the owner's explicit hold; ordinary organisation ownership grants nothing on admin.

## Account theme privacy — M7.5

An authenticated account may choose its own allowlisted appearance through the existing CSRF/Origin-protected settings POST. Resolve the target only from the locked session's immutable account ID; an input account_id or organisation ownership confers no access to anyone else's preference. Fresh personal/business sessions read the same stored setting. Revoked/expired sessions cannot write it. Theme selection never changes permissions, tenancy, entitlements or published organisation identity. Anonymous/public and unavailable preference contexts use the default. No cross-host cookie/SSO shortcut or privileged admin activation is introduced.
