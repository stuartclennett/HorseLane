# HorseLane — Platform administration

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D01, D03, D04, D10, D16, D20 (master decision register).

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Confirmed boundary
`admin.horselane.co.uk` is exclusively for HorseLane operator/business administration, not customer account settings or organisation bookkeeping. Personal account settings in my.; organisation finance/staff/subscription settings in app. Admin interface independently protected; no ordinary tenant admin access. Platform revenue separate from customer funds.

## 2. Proposed modules
| Module | Purpose |
|---|---|
| Organisation directory | Status, activities/entitlements, billing contact, support references; minimal data |
| Account support | Lookup verified account status, invitation/recovery state, closure request; no password viewing |
| Subscription operations | Plan versions, entitlement state, billing references, exceptions |
| Support cases | Requester, tenant/subject, scope, assigned agent, action audit |
| Job health | Failed/leased jobs, queues, retries, last successful run, alerting |
| Payment exceptions | Platform billing and scoped customer integration metadata, not unrestricted funds control |
| Privacy operations | Takeout/closure requests, legal retention holds and reviewed actions |
| System configuration | Safe feature flags, templates, provider config references; secrets not exposed |
| Audit and health | Privileged activity, service status, backup/restore evidence, deployment version |

## 3. Privilege and support controls
Mandatory MFA for production privileged administration per foundation baseline; separate session context, host-only cookies, short privileged sessions and reauthentication for high-risk actions. Default deny; roles platform operator/support/finance/security proposed, no shared operator account. Support should start with metadata and tenant-provided context; access to customer content only through approved, scoped, time-limited and audited workflow with reason. No unrestricted impersonation, password reset bypass or silent tenant-wide access. Audit actor, target, reason, scope, timestamp, outcome; protect logs and avoid tokens/payment card or sensitive medical info. Export and destructive actions require stronger review; retention and legal holds policy approved before automation.

## 4. Operational workflows
Organisation onboarding support: inspect draft status, resolve entitlements without changing unrelated data. Subscription issue: verify provider state, reconcile exception, record approved adjustment with reason, no manual marking paid without evidence. Account recovery: use approved verification and standard recovery, not setting known password. Jobs: retry only idempotent jobs with safe dedupe; expose error summary and correlation ID, not raw secrets. Privacy: review verified request and applicable authority, generate export through scoped service; account closure not deletion of lawful organisation records. Organisation cessation: D20 policy must maintain authorised historical personal access; export/notice/offboarding and data retention needs explicit agreement. No unilateral cancellation of real-world agreements.

## 5. Monitoring and operations
Proposed health checks for DB, storage, cron, email queues, payments and application errors; redact personal data. Document backup schedule, restore verification, recovery objectives, incident contacts, rollback and deployment procedures. Shared-host readiness gate before real data. Separate dev/test/prod and provider credentials; no production data in support screenshots/test fixtures. Independent corporate site must not gain database access. Status page optional later, independently hosted if implemented.

## 6. Acceptance criteria
- PA-01: ordinary organisation owner cannot access admin even by direct URL or API.
- PA-02: operator session requires MFA; app session alone insufficient.
- PA-03: support metadata view exposes no arbitrary horse notes/financial data; privileged access audited and expires.
- PA-04: retrying failed jobs is idempotent for local invoice/payment/notification records; ambiguous external email acceptance follows the documented exception/deduplication limits (§8).
- PA-05: platform subscription receipt does not appear in organisation customer revenue.
- PA-06: privacy request and organisation cessation preserve authorised history and lawful retention under approved policy.
- PA-07: restore test demonstrates data and file recovery without leaking customer data; secrets absent logs.

## 7. Gates and exclusions
Approve admin role/MFA/recovery, support access process, billing provider, operational alerting, backup recovery targets, retention and controller responsibilities, suspension/cessation policy. No unrestricted impersonation, global data export, production SQL console, or destructive retention job without explicit approved design.

## 8. M0 operational evidence boundary

Admin MFA before production and separate privileged host-only sessions are confirmed; exact MFA mechanism, enrolment and recovery remain open. Freethought/Plesk, PHP 8.5.13 availability and MariaDB 11.8.9 are reported; selected web/CLI runtimes, account/filesystem isolation, permissions and backup/restore are not verified. The 8.3.37 export is from another configured domain. WampServer/Composer are installed on physical Windows, not the VM; baseline Codex CLI/web/PDO access is verified in M0_ENVIRONMENT.md. Local account isolation/vhosts/HTTPS and final M0-A readiness checks now pass; see M0_ENVIRONMENT.md §8. LocalSystem services limit adversarial process isolation; hosted isolation remains M0-B.

M0-A covers local readiness; M0-B establishes hosted recovery feasibility and remains mandatory before hosted deployment without blocking authorised local M1; production readiness needs an isolated database/attachment restore and agreed recovery targets. Suppress restored jobs/external effects until reconciliation. PA-04 cannot promise exactly-once email after ambiguous provider acceptance. Support access, retention and organisation cessation remain open. No M1 implementation or deployment is authorised by this update.

## 9. Current M2 privileged boundary — F42/F43/F46

The previously open separate-admin-account choice is resolved: one immutable person/account identity, potentially with separately provisioned privileged grants and a distinct secure admin session, never a duplicate account. Organisation owner/staff/customer status grants no platform rights. M2 privileged administration remains deferred and denied, including support lookup/recovery and provisioning UI; the fictional shell is not an authenticated admin tool. Production MFA and separate privileged controls remain mandatory. Mechanism/enrolment/recovery/session policy must be approved before enabling privileged functionality; ordinary my./app. 60-minute/12-hour policy does not approve admin timeouts. No unrestricted impersonation, support password bypass or owner-transfer workaround.
