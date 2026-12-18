# HorseLane — Communications and notifications

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D03, D14, D16, D19 (master decision register).

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Scope
Rider/team communication is essential for premises-free riding clubs as well as clubs with premises. All organisations need to contact people including those who never register. Shared communications service is proposed: email to contacts and portal inbox for registered users; transactional messages for guest bookings and entries. Exact channel, preference and legal/privacy policies remain open. No assumption that WhatsApp/SMS integration is required.

## 2. Proposed model
Groups are tenant-scoped: all members, committee, team, event participants, active liveries at location, staff, volunteers and manually selected contacts. Dynamic groups use current eligibility at send time; manual groups explicit memberships. A message records tenant, sender, audience definition, content/template, category, state, and time. Delivery rows snapshot intended recipient and channel; minimal contact/address snapshot, dedupe key and attempts. Portal notifications reference authorised source record; revoking access prevents opening private resource. Historical notification policy subject to retention. Do not use email distribution lists that reveal other recipients.

## 3. Workflows
1. Authorised sender chooses group/individual and message type (operational announcement, transactional, marketing, urgent operational).
2. Preview audience count and exclusions, subject and body; require appropriate scope. For sensitive recipients or minors, apply approved contact/guardian policy.
3. Send or schedule only after explicit confirmation. Snapshot resolved recipients and deduplicate within channel. Do not accidentally send to former members or former liveries unless explicitly selected and permitted.
4. Outbox records queued deliveries transactionally with business event or send request. Scheduled PHP job leases bounded batches, retries transient failures, stops on permanent failure, audits outcomes. Sending is not proof of reading.
5. Inbox lists notifications; unread state is per account. Guest messages contain minimum information and secure scoped links. Revalidate permissions at link open; email cannot be recalled.

Proposed templates: booking request/approval/confirmation/cancellation, competition entry confirmation/times/change, invoice issued, payment receipt, membership renewal, livery notices, team briefing. No financial or medical details in subject lines; avoid attachment leakage. Marketing preferences separate from operational messages; do not claim a single consent checkbox covers all processing. Manage bounce/suppression, unsubscribe where applicable, sender identity and abuse limits. Exact policies approved before live email.

## 4. Screens and permissions
Organisation inbox/send history, composer with audience filters, group management, delivery exceptions and templates. Personal inbox and preferences. Staff can send only to granted audience; team manager restricted to own team. Platform support communications separate from customer organisation messaging. Proposed urgent messages use clearly marked importance, but not a guaranteed emergency communication service. Replies/conversations are a separate proposed capability; initial announcements may be one-way with reply-to configured.

## 5. Acceptance criteria
- CM-01: team manager sends to own team including unregistered email contacts; unrelated team excluded.
- CM-02: person in two selected groups receives one email for same message.
- CM-03: former member excluded from current announcements; retains permitted historical messages.
- CM-04: repeated job/webhook does not double-enqueue the same local notification; retries auditable, with provider acceptance ambiguity and deduplication limits recorded (§7).
- CM-05: public guest gets confirmation without account; link reveals only their booking.
- CM-06: recipient names/emails not visible to other recipients; cross-tenant group ID rejected.
- CM-07: failed email visible to authorised operator; no claim of receipt when queued.

## 6. Gates and deferred
Choose mail provider, sender/domain configuration, channel preferences, transactional/marketing classification and suppression policy, minor contacts, retention, reply handling, delivery metrics and urgent communication wording. SMS, WhatsApp, push, chat and read receipts deferred unless approved. No real email in development by default.

## 7. M0 security and representation clarifications

Independent account access starts at 16; under-16 participation uses approved parent/guardian representation. Recipient selection, consent, visibility and transition rules still require D03/D14/D16 review. No email retry system can promise exactly-once delivery when provider acceptance is ambiguous. CM-04 tests local deduplication and applicable provider support; CM-07 distinguishes queued/sent/delivered. Suppress restored sends until reconciliation. Mail transport is not selected; reported SMTP availability is not delivery verification.

## 8. Approved M2 synthetic identity delivery — F42/F46/F47

Use private synthetic delivery for verification/recovery/invitations, initially fixed HTTPS code-entry pages with CSRF/Origin protection and no URL secrets. Account login/recovery uses unique verified email; tenant contacts may share addresses but email alone proves neither individual identity nor authority. Two-party invitation confirmation is independent of account registration, which must work without organisation affiliation. No live SMTP/provider/email is authorised; no mandatory queue/service is added.

Convenient activation and recovery email links remain future requirements, not permanently replaced by manual code entry. Complete and verify remaining logging privacy scope before introducing secret-bearing URLs; policy/investigation approval permits no system edit. Keep synthetic outbox private/outside Git/public roots and separate from audit/request logging; no web list-all-codes fallback. Real delivery/provider/retention/minor-representation policy remains gated before live use.

## M5 reminder subset — F57

M5_HORSE_CARE.md approves fixed internal 7-day/1-day calendar offsets, in-app read/dismissed state, email opt-out and a CLI-driven durable reminder lifecycle using the existing private synthetic transport only. No custom lead-time UI, real SMTP/Brevo, marketing/broadcast messaging or new guest token URLs are authorised. Minimal payloads exclude clinical/private/payment/attachment content; grouping is by authorised source/recipient, not an exposed distribution list. Recheck permission/eligibility/status/opt-out at execution and opening, retain uncertain outcomes, and never claim exactly-once real email. Future booking/entry reminders reuse this service. Logging privacy, real-data/transport operations and M0-B remain launch gates.

## M6 local booking notifications — F60

Use the existing durable worker/queue for customer and designated authorised organisation lifecycle messages and confirmed 7/1-day reminders. Dedupe stable source/revision/recipient/channel outcomes; recheck status, recipient authority, current verification and optional preferences at processing and immediately before email delivery. Cancellation/decline/expiry suppress outstanding reminders. Essential booking decisions/security messages are independent of optional reminder opt-outs; verified guests manage optional venue reminders without an account. Native delivery uncertainty is retained for review rather than blindly replayed.

All delivery remains private synthetic files, including booking-guest fixed-page codes. Management URLs contain only organisation/booking lookup IDs and require real account/guest authorisation; no capability secret is placed in a URL. Include correct pending/confirmed state, time, quoted price and conditions without claiming payment or exposing ban notes/other customers. M8 payment links and real mail remain separately gated, including the outstanding logging privacy review.
