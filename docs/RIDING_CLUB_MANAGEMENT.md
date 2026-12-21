# HorseLane — Riding club management

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D03, D04, D08, D09, D13, D14, D19 (master decision register).

## 1. Confirmed scope
A riding club may have no permanent premises; it may organise events at multiple external venues, operate teams attending competitions and require rider communications. Clubs can be part of a multi-activity organisation or standalone. Membership fees annual or monthly. Record venue hire and other club expenditure in accounts. Public events and guest entries supported; membership is not implied by participation. Members may have no HorseLane login. Historical membership, payments and competition results survive departure and later activation.

## 2. Proposed club model
Club activity under organisation; membership types with configurable names, fees, duration, effective dates and eligibility; membership periods referencing contact; renewal/cancellation state; role assignments (chair, secretary, treasurer, team manager, committee/volunteers); team, team membership/selection, competition participation; external venue address record; event references and financial allocations. Do not assume incorporated business or paid staff. A parent/payer may differ from rider/member; child/guardian authority open D03. No hardcoded affiliation or membership number format. Use same tenant contacts across activities while restricting role access.

## 3. Membership workflows
Proposed: administrator creates/invites contact or accepts membership application; selects membership type and start/expiry; confirms agreed fee and billing period; records payment via Finance; membership activation policy configurable after review. A member can renew or leave; retain each term and associated fees. Distinguish membership eligibility from payment status and from account activation. Annual membership may be anniversary-based or fixed club year (open); monthly option recurring, not necessarily one-year commitment. Clarify grace periods and lapsed member rights before automation. No auto deletion when expired. Public application (proposed) supports guests, approval and confirmation; not same as public competition entry. A member without account can receive email and appear in club/team records; account linking via secure invitation.

## 4. Teams and competitions
Team manager creates team (e.g. dressage/show jumping), selects eligible member/rider records, records event/date/location and participating horse/rider combinations, maintains team communications group. Proposed availability responses, selection status, reserve riders and team itinerary. Club may attend an externally organised event without creating public HorseLane competition entries; record external event reference and manual result if known. Team management is not event organiser role. When club runs show, use EVENTS_AND_COMPETITIONS for classes, entry fees/results and facility descriptions. Team scoring, qualification, selection rules, affiliation and public visibility are open; no assumed discipline algorithm. Use communications service for targeted messages including unregistered recipients; avoid sending unrelated team data.

## 5. Venues and accounts
Initial external venue directory: name/address/postcode, optional contacts/directions. Event selects venue plus free-text facility/ring e.g. Main Arena; multiple ring labels allowed. No live external facility availability or calendar integration. External venue does not become club location or consume location subscription limit (proposed). Record actual agreed hire charge per event and supplier, plus instructor/official fees, rosettes, medals, insurance, miscellaneous expenses. Use shared financial engine; event report compares income/expenditure without duplicating invoice settlements. No fictitious self-charge when club/venue same organisation. Budget/forecast optional later.

## 6. Screens and roles
Club dashboard, member directory/status, membership types, renewals, committee/staff, teams and team participants, external venues, events/entries links, communications, accounts and event reports. Treasurer finance scope, secretary/member admin, team manager own team and delegated messaging; role names templates not privileges. Personal portal shows memberships, authorised history, entries/results, payments and notifications across all clubs. No disclosure of member contact directory to public or unrelated members.

## 7. Acceptance criteria
- RC-01: club created without premises, holds events at two external venues without locations.
- RC-02: unregistered member added, annual/monthly dues supported, email notifications possible.
- RC-03: member leaves and rejoins; separate periods and historic payments retained.
- RC-04: team manager can communicate with own riders but cannot view other teams' restricted contact data or accounts.
- RC-05: public competition accepts non-member guest; no membership created automatically.
- RC-06: hire expense and rosettes included in event report; no duplicate financial record.
- RC-07: event at external venue has free-text ring, no remote reservation claim.
- RC-08: parent paying for rider is not automatically identified as rider/owner; authority enforced after D03 resolution.

## 8. Gates and exclusions
Membership types/term anchors, renewal/lapse, eligibility, family/junior membership, guardian access, committee role policy, team selection/qualification and results privacy. No affiliation-body integrations, external competition feed or calendar sharing initially. Detailed events/competition design in companion spec.

## 9. Confirmed junior representation

**Confirmed (15 December 2026, owner response §5):** Minimum age for independent HorseLane account access is 16. Under-16 riders/members may participate through a parent or authorised guardian operating on their behalf, including memberships, entries and payments; this is not a minimum club-membership or competition age. Keep rider, member, horse owner, account holder and payer distinct; no child account or fake shared login is required. Verification, consent, guardian disputes, visibility and transition to independent access at 16 remain open (D03/F20).

Family/junior membership pricing, eligibility, guardian verification/visibility and renewal/lapse rules remain open. Club fees and participant minimum ages are not inferred from the HorseLane independent-account age.

## Current sequencing and calendar integration — F57

DEVELOPMENT_ROADMAP.md now places facilities/public hire in M6, clubs/competitions in M7, finance/payments/subscriptions in M8 and operational launch in M9. Retain all existing requirements/gates. M5 manual external events are not bookings/entries; when this module is authorised, project eligible source records into the existing shared calendar/reminder service rather than duplicating manual events or schedulers. No implementation of this module is authorised by M5.

## Approved local M7 implementation — F68

M7_CLUBS_COMPETITIONS_AND_TUITION.md supersedes earlier proposed membership/team workflow defaults for the approved local slice: configurable annual/monthly exact fees (including zero), dated terms/history, manual renewal, simple verified applications, explicit staff-confirmed junior/guardian representation, scoped team management and audience-previewed synthetic operational messages. No email-only identity linking or public member/contact directory. Membership eligibility is date-aware and concerns the participating rider, independently of the booker/payer. Finance, automatic subscriptions, advanced team scoring and launch guardian/privacy gates remain deferred.
