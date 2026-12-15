# HorseLane — Technical Architecture

**Date:** 15 December 2026  
**Status:** Foundation direction confirmed in M0_RESPONSE.md; detailed mechanisms and readiness checks remain qualified below.
**Companion documents:** `HORSELANE_SPEC.md`, `UI_Design.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`.

## 1. Scope and decisions

This document describes a deployable architecture, not implementation code. PHP, MariaDB, Bootstrap, GitHub, shared hosting at launch, and the option to migrate to AWS/RDS are confirmed. Corporate marketing must be isolatable from transactional applications and private data. The confirmed design is a modular monolith with server-rendered PHP, shared services, Composer-managed dependencies and PDO, without a mandatory full framework initially. Target MariaDB 11.8 (11.8.9 reported). Freethought/Plesk and PHP 8.5.13 availability are owner-reported; selected HorseLane web/CLI runtimes and host capabilities need verification. Stripe is preferred; funds flow and mail transport remain open. No AWS service is a launch dependency.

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

Use MariaDB InnoDB, foreign keys, explicit transactions, `utf8mb4`, strict SQL modes and PDO bound parameters (prefer native prepares; allowlist dynamic identifiers). MariaDB 11.8 is approved, with 11.8.9 reported on the host. Use PDO `pdo_mysql`; verify server version, SQL modes and privileges. Oracle MySQL compatibility is not a release requirement. Avoid gratuitous engine-specific dependencies. Store UTC instants and local business dates separately. GBP initially; exact money representation and date/price history are defined in `DATA_MODEL.md`.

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

Use ordered forward migrations with schema history and single migration runner; review DDL locks, MariaDB implicit commits and compatibility. Test on staging with representative volume. Prefer additive changes before removing old schema. Back up before risky changes; rollback means compatible application revision or tested restore/forward fix, not assuming every DDL is transactional. No production sample fixtures.

## 10. Shared-host readiness gate (D01)

Before finalising dependencies or accepting customer data, verify and document:

- Actual PHP and MariaDB product/version, support lifetime, PHP CLI path, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `intl`, `curl`, `zip`, image processing and any selected library requirements.
- Subdomain roots, PHP execution and account/filesystem isolation; private writable paths, upload size, disk/inode quotas, memory/time limits, concurrent requests, DB connection limits and error logs.
- TLS certificates and renewal, cron frequency/runtime, outbound HTTPS/SMTP, webhook ingress, rewrite rules and deployment via secure transfer/SSH; Composer availability or prebuilt vendor upload.
- DB privileges, InnoDB/transactions, foreign keys, timezone/SQL modes, backup/export and restoration access. Test a non-production restore including files and compare counts/checksums.
- Host incident/security support, data location, contractual privacy terms, recovery objectives and resource monitoring. If inadequate, choose different hosting before processing live records; do not weaken privacy controls to fit a cheap package.

Freethought/Plesk is the reported initial platform; PHP 8.5.13 availability and MariaDB 11.8.9 are owner-reported. The supplied PHP 8.3.37 export describes a different configured domain, not the selected HorseLane runtime. See §13 for evidence limits; M0 readiness remains open.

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

WampServer and separate Composer installation belong on the physical Windows machine, not the VM. Installation is pending. Verify `php -v`, `php -m`, `php --ini`, `composer --version`, database client and actual server connection. Confirm which tools Codex can execute from its own environment without exposing host services/credentials. Prefer loopback-only web/database binding, private admin tools, distinct synthetic development/test schemas and non-root runtime users. Resolve service/port conflicts. Keep this repository outside public roots; future virtual hosts point only at M1 public entry points. WampServer is a development convenience, not production architecture.

M0 establishes deployment/scheduler/backup/restore feasibility and records limitations. Actual hostname TLS, isolation, production configuration and isolated database-plus-attachment restore must be demonstrated before live use. Do not treat either environment as verified merely from these documents. No M1 implementation is authorised by this update.

## 14. Accepted operational risks

Historical access uses resource-level policies rather than current membership alone. Guest identity changes require reviewed matches, not automatic merging or a global blacklist. All related writers follow consistent lock order and revalidation. An outbox cannot guarantee exactly-once email after ambiguous provider acceptance; distinguish queued/sent/delivered states and use provider deduplication where supported. Suppress scheduled/external side effects during restore until reconciliation. Verify trusted hosts/proxies, session storage, rate limits and redacted logs. These are future implementation risks, not discovered application vulnerabilities.
