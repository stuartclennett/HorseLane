# HorseLane — Technical Architecture

**Date:** 15 December 2026  
**Status:** Foundation direction confirmed in M0_RESPONSE.md; detailed mechanisms and readiness checks remain qualified below.
**Companion documents:** `HORSELANE_SPEC.md`, `UI_Design.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`.

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Scope and decisions

This document describes a deployable architecture, not implementation code. PHP, MariaDB, Bootstrap, GitHub, shared hosting at launch, and the option to migrate to AWS/RDS are confirmed. Corporate marketing must be isolatable from transactional applications and private data. The confirmed design is a modular monolith with server-rendered PHP, shared services, Composer-managed dependencies and PDO, without a mandatory full framework initially. Target MariaDB 11.8 (local 11.8.10 verified; hosted 11.8.9 reported). Freethought/Plesk and PHP 8.5.13 availability are owner-reported; selected HorseLane web/CLI runtimes and host capabilities need verification. Stripe is preferred; funds flow and mail transport remain open. No AWS service is a launch dependency.

## 2. Application surfaces and trust boundaries

| Host | Purpose | Trust boundary |
|---|---|---|
| `horselane.co.uk` | Corporate marketing | Independent deployment; no private application DB credentials, sessions or file storage |
| `my.horselane.co.uk` | Personal portal and optional full horse-management features | Individual identity and authorised personal/relationship data |
| `app.horselane.co.uk` | Organisation portal | Verified organisation context and scoped roles |
| `admin.horselane.co.uk` | Internal platform operations | Separate privileged login context, MFA, limited administrative capabilities |
| `book.horselane.co.uk` (proposed) | Public organisation pages, guest bookings and entries | Published read models and narrow transactional commands only |
| `horselane.uk` | Secondary domain | Proposed HTTPS redirect to canonical marketing domain |

Do not add separate yard, club or accounts frontends. A public API hostname is not required. APIs can be internal PHP services or same-origin JSON endpoints. Never use a subdomain name as proof of permission. Public organisation sites are transactional application pages, not corporate marketing content; unlike the latter they need constrained operational access. Prefer separate entry points and runtime credentials where supported, especially for public and admin surfaces. A modular monolith shares code and may share process and database infrastructure initially; it is not a physical isolation guarantee. Separate hosting accounts or servers are preferable for the corporate site. Validate shared-host filesystem permissions and execution isolation before accepting live data.

```mermaid
flowchart TD
  M[Corporate marketing - independent hosting] -->|Public links only| B[Public booking portal]
  P[Personal portal] --> S[Shared PHP domain services]
  O[Organisation portal] --> S
  A[Internal admin portal] --> S
  B --> S
  S --> D[(MariaDB)]
  S --> F[Private file storage]
  S --> E[Mail and payment adapters]
  J[Scheduled PHP CLI jobs] --> S
```

## 3. Proposed source layout

One Git repository for application code and docs; deploy only required artefacts to each surface. Corporate marketing can be a separate deployment/repository if desired. Example tree (not an existing codebase):

```text
AGENTS.md
README.md
composer.json
composer.lock
.gitignore
.env.example
config/                  # non-secret defaults; runtime secrets external
src/
  Core/                  # routing, DB, HTTP, security, clocks, logging
  Identity/
  Organisations/
  Horses/
  Livery/
  Facilities/
  Clubs/
  Events/
  Finance/
  Subscriptions/
  Communications/
  Tasks/
  PublicSite/
  Privacy/
  PlatformAdmin/
  Infrastructure/        # provider and storage adapters
views/
  layouts/
  components/
  my/
  app/
  admin/
  book/
assets/                  # shared Country Estate sources
public/
  my/                    # front controller and deployed public assets
  app/
  admin/
  book/
  marketing/             # deploy without operational code or credentials
bin/                     # CLI-only scheduled jobs, migrations and maintenance
database/
  migrations/
  seeds/                 # non-sensitive fixtures/reference data only
tests/
  Unit/
  Integration/
  Acceptance/
docs/
  HORSELANE_SPEC.md
  UI_Design.md
  ARCHITECTURE.md
  IDENTITY_AND_PERMISSIONS.md
  DATA_MODEL.md
  DECISIONS.md
```

Private writable storage, logs, secrets, backups and vendor/source files must be outside all document roots. The paths above are conceptual, not permission to place the repository under `public_html`. Each host maps to its own public directory or isolated minimal entry-point deployment. If rewrite rules or custom roots are unavailable, design a safe explicit routing fallback; deny rules are defence in depth, not a substitute for private placement. Validate that source, `.git`, environment files, migrations and backup files cannot be downloaded. Do not expose CLI job runners over HTTP.

## 4. Code and request architecture

- Prefer Composer PSR-4 autoloading, namespaces, typed PHP and consistent error handling. Maintain `composer.lock` for application reproducibility. Use an approved supported PHP 8.x release. Use structured PHP without a mandatory full framework initially; do not invent a comprehensive framework. Use mature libraries for mail, MFA, payments and PDF generation where justified.
- Entry points establish trusted surface, HTTPS policy, request ID, session/actor and route. Resolve organisation and location from verified memberships and grants. Validate input and CSRF, then call an application service. Services apply authorisation, entitlement and business invariants, define transaction boundaries, and coordinate repositories. Controllers render escaped templates or narrow JSON responses. Repositories are not accessible directly from templates; never rely only on controller-level access checks.
- Keep domain logic independent of HTTP, template, storage and external provider APIs. Use explicit dependencies and narrow interfaces; avoid global mutable tenant state and generic abstractions that obscure security. Use one transaction per coherent state transition. Do not call remote providers while holding database locks.
- Reuse Bootstrap views/partials and theme tokens from `UI_Design.md`. The development reference page is an early deliverable. Use progressive enhancement and same-origin requests; no mandatory Node/Sass runtime or SPA. Use POST/redirect/GET where appropriate. Use stable public error messages; never expose stack traces, SQL or secrets.
- Define interfaces around file storage, mail, payments, job dispatch and clock. Provide local/test adapters and production implementations. External side effects should be triggered after durable state change (outbox pattern where necessary); retries must be safe. Avoid distributed services and mandatory queues in the initial host.

## 5. Persistence and isolation

Use MariaDB InnoDB, foreign keys, explicit transactions, `utf8mb4`, strict SQL modes and PDO bound parameters (prefer native prepares; allowlist dynamic identifiers). MariaDB 11.8 is approved, with local 11.8.10 verified on port 3307 and 11.8.9 reported on hosting. Use PDO `pdo_mysql`; verify server version, SQL modes and privileges. Oracle MySQL compatibility is not a release requirement. Avoid gratuitous engine-specific dependencies. Store UTC instants and local business dates separately. GBP initially; exact money representation and date/price history are defined in `DATA_MODEL.md`.

Confirmed tenancy direction is a single shared schema with explicit organisation identifiers on tenant-owned records and scoped repository operations; personal data has its own authority. This is simpler to operate on shared hosting but requires rigorous negative tests. Use composite tenant foreign keys where appropriate to reject inconsistent same-tenant links. Shared identities and authorised cross-tenant associations are explicit exceptions, not general unscoped joins. Separate DB credentials for runtime, migrations, reporting and public/admin surfaces as feasible. Never let an ordinary account perform schema changes. MariaDB application-level isolation is not automatic row-level security; test every boundary including reports, search, caches and jobs.

## 6. File storage and document delivery

Store attachment metadata in MariaDB; bytes in private filesystem storage initially. Use opaque stable storage keys, checksum, MIME type, size, upload state and retention classification. Never store absolute host paths or permanent public links as business identifiers. Authorise every download through the associated resource, including thumbnails and generated invoices. Public images are separately published, stripped of unnecessary metadata and served through a restricted asset path. Private photos/documents remain private by default.

Validate extension and actual file type, size and quotas. Reject executable content and unsafe active formats unless specifically supported and sanitised. Generate safe server-side filenames; do not trust user paths. Quarantine and scanning strategy is open; do not claim malware scanning if the shared host cannot provide it. Handle failure between file write and metadata commit using staged state and cleanup. Store backups outside the webroot. The storage adapter must permit later S3 migration, with private objects and short-lived authorised access where appropriate.

## 7. Scheduled jobs, messaging and payments

Shared hosting must provide PHP CLI and scheduled execution or a reviewed equivalent. Proposed MariaDB job/outbox tables support bounded batches, unique deduplication key, eligible time, lease expiry, attempt count, retry schedule, last error and dead-letter state. Use an atomic claim or row lock; prevent overlaps and recover abandoned leases. Schedule recurring billing, reminders, notifications, takeout generation and cleanup through the same services used by interactive requests. Jobs must enforce tenant/subject scope and entitlement rules, and must not resurrect revoked access. Do not use public cron URLs as a default.

Use a mail provider adapter; queue and retry transactional messages, record delivery attempts, and distinguish marketing preferences from service messages. Use configured sender identities, SPF/DKIM/DMARC and monitored bounce handling. Avoid exposing recipient lists or sensitive records in email. Rider/team communications and templates belong in a later module specification.

Cash and bank transfer are manual entries; online payment uses hosted provider checkout (Stripe preferred; PayPal not required initially). Keep provider credentials and account binding separate by organisation and environment. Validate webhook signatures and event ownership, currency, amount and provider references; use unique event and settlement IDs to protect against repeat/out-of-order notifications. Browser redirects are not evidence of settlement. Separate customer funds from HorseLane subscription revenue. Stripe Connect is a candidate only; account type, liability, onboarding, fees, payouts and refund mechanics require review. No platform custody of funds is assumed.

## 8. Authentication, public boundaries and operational security

Implement the scoped authorisation model in `IDENTITY_AND_PERMISSIONS.md`. Use host-only secure sessions and an approved authentication handoff or reauthentication between portals. Do not share a wildcard session cookie across subdomains. Seamless SSO is deferred; initial reauthentication is accepted; admin is a distinct privileged session with MFA. Use CSRF tokens and origin validation, not SameSite alone. Prefer same-origin requests; explicit CORS only where necessary. Validate Host and forwarded headers against trusted configuration, avoid open redirects, and set appropriate CSP, anti-framing, referrer and caching policies. Enable HSTS after verifying HTTPS readiness for affected hosts. Do not permit secrets or private records in logs, public caches or analytics. Use rate limiting and abuse controls on login, guest, claims, booking and upload flows.

Use public publication projections, not arbitrary serialisation of organisation entities. A booking request may invoke narrow transactional services; it cannot access the private organisation portal. Guest management tokens must be resource- and action-scoped. See identity spec for guest verification and bans.

## 9. Environments, Git and deployment

| Environment | Requirements |
|---|---|
| Local | PHP/MariaDB matching production compatibility; synthetic fixtures; developer-owned config outside version control |
| Test/CI | Isolated database, deterministic tests, fake external providers; no production data or live payments |
| Staging | Separate DB, credentials, files, domain and payment sandbox; access restricted; test migration and backup restore |
| Production | HTTPS, least privilege, controlled deploys, monitored jobs, backups and verified recovery |

Pin dependencies and review vulnerabilities. Use GitHub for source and stable spec names; never commit real secrets. GitHub Actions CI with PHP lint, compatible PHPUnit, real MariaDB integration tests and dependency checks is confirmed. Exact versions, commands and release mechanics remain subject to runtime verification. Deploy a tested immutable revision, with production dependencies prebuilt if Composer is unavailable on host. Separate environment settings from release artefact. Record release commit and migrations. Use atomic release switching if supported, otherwise a documented maintenance-window deploy. Never deploy automatically from a coding session without approval.

Use ordered forward migrations with schema history and single migration runner; every HorseLane table migration (including infrastructure tables) explicitly specifies ENGINE=InnoDB regardless of the server default; review DDL locks, MariaDB implicit commits and compatibility. Test on staging with representative volume. Prefer additive changes before removing old schema. Back up before risky changes; rollback means compatible application revision or tested restore/forward fix, not assuming every DDL is transactional. No production sample fixtures.

## 10. M0-B hosted readiness gate (D01)

Before any hosted deployment (including staging), verify and document the hosted requirements below. These do not prevent local M1 after M0-A passes and explicit M1 authorisation; production/live-data safeguards remain mandatory:

- Actual PHP and MariaDB product/version, support lifetime, PHP CLI path, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `intl`, `curl`, `zip`, image processing and any selected library requirements.
- Subdomain roots, PHP execution and account/filesystem isolation; private writable paths, upload size, disk/inode quotas, memory/time limits, concurrent requests, DB connection limits and error logs.
- TLS certificates and renewal, cron frequency/runtime, outbound HTTPS/SMTP, webhook ingress, rewrite rules and deployment via secure transfer/SSH; Composer availability or prebuilt vendor upload.
- DB privileges, InnoDB/transactions, foreign keys, timezone/SQL modes, backup/export and restoration access. Test a non-production restore including files and compare counts/checksums.
- Host incident/security support, data location, contractual privacy terms, recovery objectives and resource monitoring. If inadequate, choose different hosting before processing live records; do not weaken privacy controls to fit a cheap package.

Freethought/Plesk is the reported initial platform; PHP 8.5.13 availability and MariaDB 11.8.9 are owner-reported. The supplied PHP 8.3.37 export describes a different configured domain, not the selected HorseLane runtime. See §13 and M0_ENVIRONMENT.md for evidence limits; M0-B remains open independently of M0-A.

## 11. AWS migration path (deferred)

Trigger review on sustained capacity limits, growing attachment volume, reliability/security needs or unacceptable operational constraints, not an invented customer threshold. Keep PHP application modular; choose AWS compute at migration time. RDS for MariaDB is the intended managed database; recheck engine versions and regional availability at migration time; S3 private storage is a candidate. Plan VPC/private DB connectivity, TLS, secrets, service permissions, monitoring, backups and region/privacy requirements. Do not bake AWS credentials or object URLs into domain logic.

Rehearse database and attachment migration, verify schema compatibility, row counts, balances, reservation history, file checksums, permissions and tenant tests. Plan DNS/certificate change, stop writes/jobs or implement a reviewed replication/cutover strategy, ensure exactly one scheduler/payment webhook consumer path or shared idempotency, validate mail/provider callbacks, then resume traffic. Define rollback criteria and how post-cutover writes will be reconciled; never revert DNS to stale data without a plan. Recovery point/time targets and exact topology are open.

## 12. Operational acceptance and unresolved choices

Before first real deployment: negative cross-tenant and guest access tests pass; private files and secrets cannot be fetched; admin MFA works; session revocation and CSRF tested; bookings and settlements withstand concurrent/repeated requests; scheduled jobs recover; staging restore verified; public pages cannot reach private data; logs/alerts are usable; Takeout and approved privacy processes exist. Establish performance budgets and recovery targets before launch. No claim of production readiness is made by these documents.

Confirmed: modular monolith, Composer/PDO, shared-schema tenancy, private storage boundary, scheduled CLI, compatible PHPUnit and GitHub Actions. Add durable jobs/outbox when needed. Open: runtime/host verification, routing details, scanning, mail transport, Stripe funds flow, deployment, recovery targets and monitoring. SSO is deferred. See DECISIONS.md and §13.

## References for implementation review

- PHP PDO prepared statements: https://www.php.net/PDO.prepare
- OWASP multi-tenant security: https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html
- OWASP session management: https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html

## 13. M0 hosting evidence and physical Windows development

**Authority/status:** M0_RESPONSE.md §§3–4 and owner clarification, 15 December 2026. Freethought/Plesk is the reported initial platform, not a verified readiness result. PHP 8.5.13 is available on the hosting platform; the supplied phpinfo evidence is from a different domain currently configured for PHP 8.3.37 (CloudLinux LSAPI). There is no requirement to reconcile those as the same domain/runtime. Still select and verify HorseLane's web runtime and scheduled/CLI interpreter independently.

The response records PDO/pdo_mysql, mbstring, intl, curl, openssl, fileinfo, gd, imagick, zip, sodium, bcmath, dom, xml and OPcache in the 8.3.37 web export. That evidence does not prove 8.5 or CLI extension availability. Its PHP limits (1G memory/post/upload, 90-second execution, 20 uploads) are configuration values, not capacity guarantees; apply smaller per-file application limits. Loaded curl/OpenSSL does not prove outbound HTTPS.

MariaDB 11.8.9 is reported; verify `SELECT VERSION()`, InnoDB, SQL modes and permissions. A MariaDB/MySQL-named client version alone is insufficient. SSH can be configured; scheduled tasks, private paths, TLS and SMTP are reported available but actual execution, identity, limits and boundaries need checks. Outbound validated HTTPS, separate document roots, marketing/account filesystem isolation, least-privilege credentials, deployment and backup/restore feasibility remain unverified. Mail transport remains open; Brevo is optional only.

WampServer and separate Composer are installed on physical Windows, not the VM. Codex verified CLI/web PHP 8.5.13, Composer 2.11.4 and MariaDB 11.8.10/PDO on TCP 127.0.0.1:3307. The approved setup now has InnoDB as global/new-session default, loopback listeners, five dedicated accounts, three isolated schemas and five trusted HTTPS vhosts. M0-A passes with 38 database checks, 140 web checks, traversal/hostname/grant/cleanup audits and a browser trust check; see M0_ENVIRONMENT.md §8 and its limitations. Prefer loopback-only web/database binding, private admin tools, distinct synthetic development/test schemas and non-root runtime users. Resolve service/port conflicts. Keep this repository outside public roots; future virtual hosts point only at M1 public entry points. WampServer is a development convenience, not production architecture.

M0-A establishes local readiness; M0-B establishes hosted deployment/scheduler/backup/restore feasibility and records limitations. Actual hostname TLS, isolation, production configuration and isolated database-plus-attachment restore must be demonstrated before live use. Do not treat either environment as verified merely from these documents. The owner subsequently explicitly authorised local M1 after accepting M0-A; see §15 and M1_REVIEW.md. No hosted deployment or M2 is authorised.

## 14. Accepted operational risks

Historical access uses resource-level policies rather than current membership alone. Guest identity changes require reviewed matches, not automatic merging or a global blacklist. All related writers follow consistent lock order and revalidation. An outbox cannot guarantee exactly-once email after ambiguous provider acceptance; distinguish queued/sent/delivered states and use provider deduplication where supported. Suppress scheduled/external side effects during restore until reconciliation. Verify trusted hosts/proxies, session storage, rate limits and redacted logs. These are future implementation risks, not discovered application vulnerabilities.

## 15. Local configuration approval and readiness gates

M0-A covers verified local PHP/Composer/Apache/MariaDB execution, isolated dev/test/demo credentials and negative grants, InnoDB capability, local-only public document roots/private storage and trusted HTTPS/session testing. M0-B covers §10 hosted readiness and remains mandatory before any hosted deployment (including staging); it does not prevent explicit local M1 authorisation after M0-A. Local 11.8.10 and reported hosted 11.8.9 are patch targets, not a claim of exact parity.

M0_ENVIRONMENT.md records verified baseline facts, observed MyISAM default/wildcard listeners and remaining checks. Its §4 package was explicitly approved and applied with backups, protected credentials/PKI, loopback listeners, five vhosts/hosts entries, trusted TLS and controlled restarts. Temporary probes were removed and M0-A evidence passes (§8). Future system changes still require owner approval/elevation. These changes prepare the environment, not M1 application code. Preserve the repository path and historical review.

## 15. Implemented M1 foundation — 15 December 2026

The owner accepted M0-A and authorised local M1, subsequently accepting the Country Estate reference direction for four fictional layouts. This supersedes the previous implementation hold, not future policy gates. Actual commands/results and remaining checks are in M1_REVIEW.md; reproduction is in root README.md. The §3 tree remains a conceptual future module map; M1 does not create empty business modules or domain tables.

Implemented source areas are `src/Core`, `Http`, `Security`, `Support`, `View` and `Database`; `bootstrap/web.php`; shared `views/layouts`, `components`, `portals`; four minimal fixed-surface controllers under `public`; and independently static `public/marketing`. PSR-4 maps `HorseLane\\` to `src/`. No application framework, ORM, dependency-injection container, API layer, queue or provider adapter was added. Domain services/repositories belong to approved later features, not placeholder abstractions.

M1 engineering decisions within the authorised scope: explicit `/index.php/...` PATH_INFO routes avoid global rewrite changes; exact host/surface allowlists and native HTTPS/peer fields ignore forwarded headers. Production defaults deny development pages; local/test plus explicit opt-in plus loopback peer are all required. Every protected example denies access because M1 has no actor/tenant/entitlement authority. Fictional admin presentation confers no privilege and creates no privileged session. Only the form reference starts a host-only secure native session; separate admin session storage is retained for future approved authentication.

Request primitives provide exact method routing, escaped templates, server validation, random session-scoped expiring CSRF tokens and exact Origin validation when present, body bounds, atomic private-file rate limiting, generic errors, request IDs and private structured logs without raw URLs/queries/input/headers/IPs. Security headers prohibit inline/remote scripts and framing. Reference form timings/limits are engineering defaults for a synthetic demonstration, not approved authentication/booking policies. Authentication/MFA/session-timeout/token-recovery workflows remain gated.

The application configuration is selected by an external environment path or ignored local pointer; defaults contain no secrets, no development enablement and no provisional production booking hostname. Runtime storage must be absolute and outside the checkout. Current machine storage/credentials/PKI remain in the protected external root from M0-A. Normal M1 pages load no database credential. CLI migrations select explicit scoped credentials. Tests load only an allowlisted canonical test JSON/endpoint/account and reject dev/demo/root/alternate service before connecting.

Only `schema_migrations` persists, with explicit InnoDB, immutable checksums, status tracking and a per-schema MariaDB named lock. Non-transactional DDL failures block reruns pending reviewed recovery. No automatic down/reset, business schema or fixture seeding into dev/demo. Test fixture tables deliberately prove composite-tenant-FK rejection/rollback and are removed after tests.

Bootstrap/Icons/fonts and their licences are checked-in local snapshots. Shared source assets are copied into each public root by an optional release-time PHP copier and checked for drift; deployed marketing needs neither this copier nor PHP/Composer/database access. No frontend build or external runtime request is required. PHP/Composer dependencies and verified action commit pins are recorded in the lock/workflow. Authorised baseline CI now passes PHP 8.5.13 and both MariaDB 11.8.9/11.8.10 service targets (M1_REVIEW.md §13); actual hosted compatibility/isolation remains M0-B. Git attributes preserve snapshot/migration byte hashes across checkouts.

Application log redaction is not server log redaction. Following explicit owner approval, the five HorseLane HTTPS access logs use `horselane_safe` with only time/method/status/bytes; synthetic path/query/header exclusion and exact unrelated-configuration preservation were verified (M1_REVIEW.md §11/F35). Private historical logs, Apache error logs, global/localhost logs and HTTP redirect logging remain separate; no blanket log-safety claim is made. Keep secrets out of URLs, review remaining local/hosted/proxy logging before secret-bearing workflows, and verify hosting in M0-B.

Browser form compatibility requires Referrer-Policy `same-origin`, which retains exact Origin for same-origin navigation POSTs while omitting cross-origin Referer. The former `no-referrer` policy caused browser form Origin to become opaque `null`, conflicting with strict validation. The token/session checks and exact Origin allowlist remain unchanged; literal `Origin: null` is rejected. Same-origin Referer may include path/query, so no raw header logging or secrets in URLs; see M1_REVIEW.md §11 and F36.

## 16. Approved local M2 architecture and gates — F42–F47

Local M2 implementation is now authorised with the amended M2_DECISIONS.md baseline. Earlier M2 holds describe prior checkpoints. Keep the accepted modular PHP/PDO/Bootstrap foundation; add no mandatory framework, service, external identity provider, queue or frontend build tool. Accounts/persons/sessions are platform identity records without required tenant relationships; tenant modules add optional explicitly authorised associations. Unique verified email login maps to immutable account ID, shared across secure host-specific sessions with 60-minute idle / 12-hour absolute expiry and cross-host revocation. Admin functions stay denied; later privileges/MFA use that same identity with separately provisioned grants/session context.

Private synthetic email artefacts and fixed-page POST codes are the initial approved local delivery. Convenient email activation/recovery links remain required later, only after the logging privacy gate. Approved investigation/policy direction is not authority to edit Apache/PHP/Xdebug/global configuration. Present the concrete logging package separately with exact scope, diagnostic reduction, protected backup/recovery and verification; no CSRF/Origin/cookie/TLS relaxation. Existing five safe HTTPS access logs remain; raw global/HTTP/error/debug sinks need actual investigation/testing. No provider/hosting readiness claim follows from local CI.

Owner approved the logical M2 model/criteria/deferrals, not unreviewed DDL or passing tests. Document physical constraints/lock order/forward recovery, verify runtime extensions/hash cost/private paths/scoped MariaDB and isolated test credentials before dependent implementation. No real customers/mail/payment, hosting, direct main merge/push or later milestone. F48 authorises routine branch commits/pushes and reviewed local dev/test migrations. M0-B open and mandatory before hosted staging/production; carried M1 accessibility checks continue against the canonical design reference.

**Standing workflow (F48):** Within approved local M2, routine repository/code/docs/tests/tool use, reviewed dev/test migrations and designated synthetic fixtures, defect correction, milestone branch commits/pushes to existing origin and GitHub Actions run/repair are authorised without renewed owner confirmation. See AGENTS.md standing authorisation. Human approval remains mandatory for material product/architecture changes, new milestones, main merge/direct push, system/service/hosts/PKI/permissions/database-account changes, non-disposable destructive/genuine-data operations, unrelated projects, paid/substantial dependencies and hosting/live data/real mail/financial transactions. Tool approval is not owner approval. Consolidate restricted changes; retain tests/security/recovery and historical evidence. No Codex permission change.

## Current M2 implementation detail — F49/F48

Reviewed 0002–0004 now apply additively in local dev/test with existing scoped accounts; demo unchanged. Runtime never migrates automatically. Schema status/checksums/recovery and actual results are in M2_SCHEMA_REVIEW.md/M2_REVIEW.md. Identity uses private native host sessions containing opaque database-reference tokens; password/email changes revoke all references and outstanding challenges without changing account/person ID. UI is local/test loopback only and uses fixed-page POST codes, exact Origin/CSRF and the shared canonical visual components. Admin/book reject identity routes; no privileged/MFA bypass or real delivery adapter.

Sorted account locks precede session/tenant/children; current capabilities are explicit snapshots, not role-label authorisation. Tenant writers serialize on organisation rows; final confirmation locks issuer/claimant and rechecks recipient identity, scope and active contact pointer. Atomic setup keys bind tenant/actor/payload. MariaDB 11.8 default snapshot conflicts were actually reproduced: retry entire transaction at most three attempts for driver codes 1020/1205/1213, only before a non-transactional delivery attempt. Native isolation/service settings unchanged; no retry for arbitrary errors or uncertain commits. Protected synthetic delivery can leave an unusable orphan on later rollback; it is not an outbox or exactly-once promise.

F49 permits only the applied named/default HTTP access logging and Apache-specific Xdebug mode/startup-display amendments. Native PHP/Apache diagnostics remain enabled/protected; structured application request/error and database audit events supplement them. URL-secret and real-customer privacy gates remain mandatory, alongside M0-B before hosted deployment. Runtime private paths/persistent throttle key and explicit bounded CLI maintenance are documented in README.md. No new mandatory dependency or scheduler/service installed.

## M4 local core records

CoreRecords reuses the existing PDO/session/actor and explicit capability transactions, fixed table allowlist and tenant/resource checks. Optional profile fields and bounded contact collections are validated JSON extensions of existing records; no parallel person/horse identity model. Existing-horse requests reuse HorseService.admitInTransaction so primary residency and package quotas remain atomic. PrivateImages uses installed GD (Composer platform requirement) and optional EXIF orientation, bounded raster decode/re-encode, private primary/card JPEG renditions and separately authorised metadata. Uploads have a scoped 9 MiB HTTP request ceiling; other routes retain 16 KiB. Browser uploads remain subject to the existing PHP runtime limits. No public filenames, new service, frontend framework or cloud storage. Media and value-free audit records never confer access themselves. Historical native logging privacy gate remains open.

## M4 UAT refinement — F55

CurrentContacts is a bounded projection called inside existing actor/tenant transactions by shared record, organisation and horse readers; it revalidates confirmed customer links and active grants rather than copying personal profiles into tenants. ProviderCategories supplies seeded/private scoped lookups and membership/category checks. Comprehensive horse/person forms save profiles and optional processed-image metadata in the same transaction; newly processed unreferenced files are discarded on failure, old media/history retained. Shared breadcrumbs/layouts and existing CSRF/Origin/host/session/TLS controls remain unchanged. No system services, frameworks, paid dependencies, public publishing or secret-bearing URLs are introduced.

## M5 care, calendar and worker implementation

CareService reuses the same PDO/IdentityService/OrganisationService actor transaction; CareAccess checks current canonical identity, tenant/site capabilities and explicit care grants. Shared operational history receipts retain only a particular previously authorised source, not future care/contact access. Private care_revisions preserve corrections/document identifiers separately from value-free audit logs. PrivateDocuments stores original bounded attachments under privateRoot/care-documents/<environment>, never public roots or primary-photo renditions.

Calendar projects authorised appointments, due records and shifts, rather than storing duplicate events. Future M6/M7 source adapters extend Calendar.entries and ReminderService's source/status/recipient projection in the same scheduling/worker path; extend the source-kind constraint with a versioned migration when those real modules exist, not by copying bookings into manual events. No booking module is implemented now.

ReminderService uses unique durable source/revision/recipient/offset/channel outcomes and short SKIP LOCKED claims. It rechecks current authority/recipient/status/opt-out, suppresses linked due reminders, and releases database locks before synthetic delivery. FileSyntheticDelivery.sendReminder writes minimal private fixed-name previews, with stable delivery keys; uncertain external effects are not blindly replayed. bin/care-worker.php is CLI/local-test only; no external queue, OS task or live transport is introduced. Existing Origin/CSRF/host/session/TLS and logging privacy gates persist.

## M6 booking integration — F60

BookingService extends the existing PDO/identity/capability transactions. Every reservation/policy/rule/block writer locks its organisation, then facility IDs in ascending order. Explicit current reads avoid an earlier identity-session snapshot hiding a reservation committed while waiting under InnoDB REPEATABLE READ; no server/session isolation setting changes. Guest transactions retry definite deadlock/lock-timeout rollbacks only. Quotes and access are re-evaluated in the same transaction; side effects are queued, not mailed under locks.

Calendar projects the same hire_bookings and hire_blocks source IDs alongside M5 care/events; it creates no duplicate manual appointments. Public daily multi-resource availability uses the shared hire-availability component, also shown read-only in the canonical development reference. Booking collections apply permission predicates before keyset-batched pagination; local date filtering does not require server timezone tables. Calendar hire projection has an explicit 2,000-source display bound and a narrowing/list notice; authoritative availability/conflict queries have no such inventory cap.

BookingNotifications adapts the existing care_notifications queue and care-worker entry point for lifecycle and 7/1-day reminders, including guest recipients/preferences, stable delivery keys and delivery-time source/authority checks. Existing account preferences apply to optional emails; essential lifecycle/security messages remain enabled. No second queue, framework, paid service, real-mail transport or OS task is introduced. Private fixed-page guest codes use existing synthetic transport. The book surface uses its own host-only secure native session and scoped one-hour guest grant. Marketing remains static and independently deployable.

## M6.5 personal diary — F62

DiaryService uses existing authenticated transactions and CareAccess for current creation authority; read/edit/export are strictly author-account scoped, independent of later horse grants. DiaryPortal reuses AccountPortal Origin/CSRF/rate/session handling. Local DOMPDF (owner approved, Composer locked) generates download bytes without remote/PHP/JavaScript execution; operation-specific private temporary directories are cleaned in finally. Shared asset publishing now targets only four application roots and never marketing.

## Shared organisation workspace — F69

AccountPortal establishes a validated OrganisationService workspace before delegating to domain portals. A request-scoped Renderer copy carries shared shell context through nested components; no cross-request global selection or page-specific navigation authority. OrganisationNavigation composes one menu from current activities, capabilities and permitted sites. OrganisationDashboard reuses authorised domain projections; raw aggregate queries use the same validated tenant/site scope and do not include private personal data. Domain services still authorise every read/write independently of menu visibility.

Migration 0023 adds account_workspace_preferences (last organisation, not a grant) and account_creation_entitlements (development-only per-account creation allowance). Creation checks and insert share the existing account-locked transaction, including idempotency. Count organisations created by that account, not employment, club membership or other access assignments; archival does not silently replenish the allowance. The existing local/test identity configuration accepts organisation_creation_limit (integer 0–10000, development fallback 25), overridden by a designated account entitlement row. No production plan limit, billing, subscription workflow or public entitlement editor is introduced. An unconfigured production integration must deny creation until M8 supplies approved entitlements.

## Business lookups and competition adapters — F70

BusinessLookups provides one stable (list_key, code) read/validation boundary with labels, sort order, retirement and revisions. Versioned seeds are deployment data; class/discipline composite FKs protect references. Active choices serve new records; an existing retired code may be retained. Future approved admin commands must audit label/retirement changes transactionally, retain stable identifiers, prohibit referenced deletion and enforce a separately provisioned privileged MFA session. Owner keeps that activation pending: no administration writer/ordinary-owner grant has been enabled.

Lookup inventory: competition class types and equestrian disciplines now use the central source; provider categories retain existing global/tenant/person scoped IDs and nomination-role adapters; emergency/next-of-kin relationship values retain the approved shared source pending a stable-code admin adapter; care categories and facility/activity kinds have behaviour-bearing codes requiring controlled semantic adapters, not arbitrary changes to permission logic. Free-text breed/colour/notes are not lookup lists. Security capabilities/role templates, internal lifecycle states, currencies and billing/validation semantics remain system-controlled. Admin maintenance adapters for the remaining configurable lists and their privilege/MFA gate are outstanding; do not claim all lists are administrable now.

CompetitionInput maps the simple show/class forms to existing event/reservation commands. Publication, operational status and visibility are distinct; legacy status remains a compatible runtime projection. ParticipantInput validates an inline organiser draft without inserting contacts during review; final confirmation creates one tenant-local contact in the order transaction, with operation-bound retries and no email/name identity linking. Booker/rider/payer distinctions remain. ClubContacts writes only tenant Directory profiles and uses CurrentContacts for the established live-sharing boundary. No new identity, queue, reservation engine or framework.

## M7.5 presentation composition

The Country Estate experience is composed by shared PHP components and locally published CSS/vanilla JavaScript. Experience selects allowlisted seasonal artwork and validates session-local personal horse context. PersonalOverview is a request-local read projection over existing authorised horse, care, diary, booking and event services; it is not a second diary/calendar or a new persistence model. It never derives access or identity from display names. Shared horse access does not expose another author's diary. Existing media routes continue to authorise every photo read; the client search only filters the permitted choices already rendered by the server. No browser-storage drafts, remote assets or new mandatory services are introduced. Marketing remains excluded from application asset publication.

## M7.5 second-pass presentation and settings

Keep the existing account workspace settings table for the single additive appearance preference. IdentityService reads/sets its allowlisted key within established account/session transactions; the renderer emits a safe root data-theme key before paint. themes.css centralises the five semantic palettes and Bootstrap overrides; editors.css and shared PHP partials compose the revised forms. Client feedback never substitutes for the server preference write. No theme localStorage, new service, framework or production build step.

Diary and horse editors still call existing services and the private image pipeline. Native radios implement visual choice tiles; native ranges retain independent deliberate-rating flags. Image previews use existing permitted data-image CSP support, remain in memory and are neither persisted nor uploaded before Save. Server decoding, limits, revision checks and transactional image/profile updates remain authoritative. Mockup files and embedded example assets remain outside runtime/public roots; marketing remains excluded.


## M7.5D operational presentation views

BusinessDashboard composes already-authorised organisation, care, member/event and booking projections and revalidates workspace access before use. It creates no business state. BookingService::planner remains inside the existing tenant/actor transaction and facility.manage boundaries, reading authoritative slot generation, active reservations/holds and blocks; informational event publications are separate. ShowWorkspace requires a manager-authorised competition projection and preserves stable entry/class IDs. No additional permission system, reservation writer, database table, service or dependency is introduced. All changes still go through existing CSRF/Origin-protected POST/revision/conflict/consent checks. Allowlisted query return context is navigation state, never authority or an arbitrary redirect URL.


## Optional onboarding projection — M7.5G

GettingStarted composes existing actor-scoped person/horse/organisation/event/booking services on demand. It stores no parallel user/profile/tenant or mandatory wizard-completion model. Only saved authorised records count as progress; reading/clicking a suggestion grants no authority, publication, consent, entitlement or booking. Revalidate the current organisation and account/session on every request; restricted staff receive guidance within their existing scope. Existing command services retain age/creation allowance, tenant/resource access and historical/concurrency rules. No new dependency/schema/system service is introduced.
