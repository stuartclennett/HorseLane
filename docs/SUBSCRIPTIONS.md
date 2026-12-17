# HorseLane — Subscriptions and entitlements

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D04, D05, D08, D10, D16, D20 (master decision register).

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Confirmed commercial principles
Standard personal portal and authorised history/Takeout free. Full My Horse activation optional on same account and portal; precise pricing/features open. Organisation selects initial activity (livery/club/venue), each business type attracts subscription; more activities/locations added later. Possible higher subscription at 5 or more locations discussed, not agreed threshold or price. Guest public booking/entry not a paid subscription requirement. No venue subscription merely because a yard has a facility. Do not confuse HorseLane billing with livery rent/membership/entry fees.

## 2. Proposed entitlement design
| Record | Purpose |
|---|---|
| Plan/version | Owner-approved commercial terms, effective dates, activity/features and configurable limits |
| Subscription | Subject (organisation/activity or personal), plan version, state, provider references, start/end |
| Entitlement | Granted module/feature, scope, effective period, limit metadata, provenance |
| Usage metric | Eligible active operational locations and other agreed metrics; external venue records excluded (proposed) |
| Billing event | Platform charge/settlement/refund and provider identifiers, separate from organisation finance |

Do not hardcode monetary prices or location threshold. Multiple same-type activity instances are approved F45; shared-location counting and commercial charges remain D04. A new location creates neither an activity nor a subscription automatically. Entitlement check independent of user permission: both required for paid operational action, neither confers cross-tenant data access. Standard personal access independent of organisation subscription expiry where historical authorisation applies. Verify entitlement on server, not just hide navigation. Use feature flags separate from commercial entitlement.

## 3. Proposed lifecycle
Draft organisation → selected activity and plan → activation pending → active → cancellation scheduled/expired/suspended per approved policy. Trial, grace period, renewal, proration and upgrade/downgrade timing are open. Avoid automatic deletion or revocation of required historical access. Additional location or activity displays commercial impact before creation/activation; enforce approved limits transactionally. Do not remove existing locations/horses automatically on downgrade; resolve over-limit operation policy explicitly. Full personal activation adds capabilities to same identity; deactivation removes only approved entitlements, preserves standard records. Account closure distinct from subscription cancellation.

## 4. Provider integration and billing
Stripe is preferred; PayPal is not required initially. Merchant setup and Connect account/liability/fee/payout design remain open. Platform billing uses separate merchant context/records from customer bookings. Server validates provider notifications, idempotency, amount/currency and subscription reference; no card capture. Browser callback not proof. Manual operator adjustments require permission, reason and audit. Proposed plan version retained for historical charges; no retroactive repricing. Billing, renewal and dunning email separate from customer organisation communications. Price display clear about cadence and applicable taxes after D09/D10 decisions. No assumed trial length or cancellation refund.

## 5. Screens
Organisation activity/subscription overview, add activity/location flow, plan/terms confirmation, invoices/payment status, cancellation request and entitlement exceptions. Personal settings full activation and subscription management. Platform admin plan/version, subscription exceptions, revenue and audit. Feature gating communicates what is unavailable without exposing other tenant details or forcing purchase to access historic records. Public services remain guest-friendly under active published service policies.

## 6. Acceptance criteria
- SU-01: premises-free club starts with club entitlement, no location required.
- SU-02: yard with arena uses livery entitlement; adding venue activity follows separate activation.
- SU-03: location threshold configurable, not hardcoded; external venue not counted under proposed policy.
- SU-04: user with valid entitlement but no role cannot access tenant; authorised user without paid feature cannot invoke restricted operation.
- SU-05: full My Horse activation uses same account; standard history and Takeout free after deactivation.
- SU-06: platform provider replay cannot duplicate settlement/entitlement or alter customer financial record.
- SU-07: expiry/downgrade does not delete locations, horse records or historic invoices.

## 7. Gates
Pricing/charging for approved multiple same-type activity instances, shared location counting, bands, staff limits, discounts, trials, renewal/cancellation, grace and suspension policy, payment provider/funds flow, tax, post-deactivation access and cessation. Do not launch paid subscription or automated restrictions before approval. No price recommendations in this spec.

## 8. Confirmed commercial direction and remaining decisions

Subscriptions/entitlements are required. Standard personal access, authorised history and Takeout remain free; full My Horse is optional activation on the same account/portal. Business activity subscriptions remain part of the model. Pricing, location thresholds, packages and discounts do not block M1 and must not be hardcoded. Multiple same-type activity instances are approved F45; commercial charging/shared-location counting, trials, grace, renewal, expiry and downgrade behavior remain open before dependent implementation.

**Owner preference (D10/F23):** Stripe is preferred; PayPal is not required initially. Retain only Cash, Bank transfer (manual) and Online payment (verified provider confirmation) as method categories. Use hosted provider payment and development sandboxes; HorseLane collects/stores no card details. Validate signed webhooks, ownership, amount/currency, references and idempotency, and reconcile fees/refunds. Stripe Connect is a candidate only: account type, liability model, onboarding, fee flow and payouts require review. Keep HorseLane subscription revenue separate from organisation customer receipts. No live provider calls in M1.

The service-provider booking/entry refund template in FACILITIES_AND_BOOKINGS.md does not silently establish HorseLane subscription cancellation, trial or refund terms.

## 9. Approved M2 commercial boundary — F44–F47

Multiple same-type activity instances are now confirmed. Adding an operational location does not automatically add a business activity or subscription. Facilities stay location-owned and usable across eligible activities; a yard owning an arena does not itself trigger venue licensing. How existing activities/locations affect future price/usage bands remains open, including shared-location counts and duplicate-type charging. No automatic subscription creation or hardcoded charge follows from these decisions.

Standalone personal My Horse requires no organisation account, organisation subscription, membership or customer relationship, including horses kept at private/non-HorseLane locations. Optional personal full-activation feature/pricing decisions remain distinct; do not silently interpret this as all full functionality being free. Standard personal identity/history/Takeout remain independent of paid organisation entitlements.

M2_DECISIONS.md E06 is approved: explicit activity-scoped synthetic feature grants in local/test/demo, no web grant-minting endpoint or production fallback. Draft owner setup/remediation and authorised personal reads do not require a paid operational entitlement. Operational readiness checks permission **and** current relevant entitlement; expiry/revocation cannot delete records/history. No plans, provider subscriptions, real charges or commercial trial/grace claims in M2. SU-04 is an M2 target; other full subscription scenarios stay future targets.

## Current milestone sequencing — F57

Financial foundations/manual transactions, provider payments, subscriptions, platform subscription income and reports/exports are consolidated into M8 under DEVELOPMENT_ROADMAP.md, preserving existing decisions and gates. M5 care costs are informational integer-pence values and create no expense, charge, invoice, payment or payer liability. Earlier milestone numbers remain historical. Live financial transactions and detailed unapproved finance policy remain separately gated.
