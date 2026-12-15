# HorseLane — M0 response and decision record

Date: 15 December 2026

Status: Updated following owner confirmation of MariaDB, independent account age 16, and standard configurable refund policy. Hosting PHP export reviewed; local tools now installed and independently baseline-verified in M0_ENVIRONMENT.md. M0-A local setup and verification now pass (M0_ENVIRONMENT.md §8); M0-B hosted checks remain open. No implementation authorisation is implied by this document.

## 1. Purpose and authority

Responds to `docs/M0_REVIEW.md` (M0-001–071). Place this file in `docs/`. Root `AGENTS.md` remains at repository root. Preserve existing filenames; Git is the version history. The actual master filename reported by Codex is `docs/HORSELANE_SPEC.md`. The owner accepted the preceding documentation and technical recommendations via the review checklist. Reconcile references to that existing filename; do not rename the file or rewrite unaffected requirements. The existing Country Estate UI specification remains the design baseline.

Status terminology: **Confirmed** = owner decision; **Reported** = owner-provided environment information, not a test result; **Recommended** = implementation proposal requiring approval where material; **Open** = not settled; **Deferred** = not required for the current milestone. Where this document records a new confirmed decision, update the relevant master/module documents and DECISIONS.md. Do not treat proposed details as approved simply because they appear here or in an acceptance scenario.

## 2. Review disposition

| Findings | Response |
|---|---|
| M0-001–007 | Accept the review outcome and evidence limits. Recheck current Git status and runtime discovery on the development machine. Do not claim readiness from the document review alone. |
| M0-008–016 | Retain confirmed product invariants. The owner explicitly approved MariaDB as the database platform; apply the superseding decision in section 4. |
| M0-017–022 | Accept the documentation corrections below. |
| M0-023–031 | Accept foundation recommendations from the preceding review, with the confirmed MariaDB engine change and remaining environment checks below. |
| M0-032–037 | Record the new owner decisions in section 5; defer remaining policy questions until their dependent milestones. The pilot is not yet selected. |
| M0-038–047 | Use the reported hosting evidence and readiness checks in sections 3–4. |
| M0-048–054 | Accept as implementation risks to address in the relevant milestones, not existing vulnerabilities. |
| M0-055–057 | Accept the simplicity recommendations: no speculative tables, generic workflow engine, unnecessary infrastructure, or premature integrations. |
| M0-058–068 | Accept the proposed M1 shell scope and acceptance evidence, with database tests targeting the approved engine. M1 requires separate implementation authorisation. |
| M0-069–071 | Database target approved; keep M0 open pending verified readiness evidence and separate M1 authorisation. |

### Documentation changes (approved)

- M0-017: correct broken master specification references to `HORSELANE_SPEC.md` without renaming files.
- M0-018: update the stale statement in DECISIONS.md: all planned module drafts exist, but open decisions remain.
- M0-019: mandatory MFA for privileged platform administration before production; exact mechanism, enrolment and recovery are open.
- M0-020: M1 creates migration infrastructure and isolated test fixtures only; M2 introduces relevant identity and organisation business schema. Do not freeze all conceptual tables in M1.
- M0-021: distinguish mandatory security properties (host-only sessions, separate privileged context, MFA and authorisation) from optional mechanisms such as seamless SSO.
- M0-022: explicitly link acceptance criteria to approved policies; proposed class capacity, receipt-free expenses and completed-service charging must not become requirements through test wording alone. The owner previously agreed capacity for facilities is informational, not per-rider booking inventory; do not confuse this with class entry limits.

## 3. Initial hosting: Freethought / Plesk

Owner-reported information and direct inspection of the supplied `PHP 8.3.37 - phpinfo().mhtml` export (15 December 2026):

| Capability | Status / evidence needed |
|---|---|
| PHP | PHP 8.5.13 is available on the hosting platform per owner clarification. The supplied web phpinfo export relates to a different domain currently configured for PHP 8.3.37 (CloudLinux LSAPI). These are distinct facts, not conflicting measurements of HorseLane. Select and verify HorseLane web and scheduled/CLI runtimes/extensions separately. |
| Database | MariaDB 11.8.9 reported. Verify through SELECT VERSION(), engine support and SQL modes. Not Oracle MySQL. |
| SSH | Available to configure; verify actual access. |
| Scheduled jobs | Plesk Scheduled Tasks can execute PHP scripts; verify correct interpreter, extensions, execution user, frequency, limits and overlap prevention. |
| Private filesystem | Storage outside document root available; verify access boundaries and non-public downloads. |
| TLS | Available; verify each real hostname and renewal before use. |
| Outbound SMTP | Available; verify actual transport when selected. Brevo is an optional alternative, not a selected dependency. |
| Outbound HTTPS | Unknown; verify certificate-validated HTTPS requests to external services from PHP (no production secrets). |
| PHP extensions | All initially requested extensions are present in the supplied PHP 8.3.37 web export (see evidence below). PHP 8.5 and CLI extension availability remain unverified. Do not publish phpinfo publicly. |
| Separate document roots | Not yet verified. |
| Marketing/application account isolation | Not yet verified; separate DNS names alone are insufficient. |
| Database credentials and permissions | Not yet verified; separate runtime and migration permissions where practical. |
| Backups/restores | Not yet verified. Confirm database and attachments, and perform an isolated restore before live use. |
| Capacity | Owner intends to upgrade as needed. Detailed sizing deferred, but actual limits and compatibility must be established for deployment. |

### PHP configuration evidence

The supplied PHP 8.3.37 web-runtime export contains module sections for PDO, pdo_mysql (PDO drivers mysql and sqlite), mbstring, intl, curl, openssl, fileinfo, gd, imagick, zip, sodium, bcmath, dom, xml and Zend OPcache. This covers the initial extension checklist for that runtime. It also reports file-based sessions and the following local/master PHP settings:

| Setting | Reported value |
|---|---|
| memory_limit | 1G |
| max_execution_time | 90 seconds |
| post_max_size | 1G |
| upload_max_filesize | 1G |
| max_file_uploads | 20 per request |

These are PHP configuration values, not guaranteed effective host limits or measured capacity. Set much smaller application-specific upload limits appropriate to each file type. A loaded curl/OpenSSL module does not demonstrate outbound HTTPS connectivity. Verify the selected HorseLane PHP 8.5 runtime (8.5.13 is available on the platform per owner) and the scheduled/CLI runtime separately, including `php -v`, `php -m`, `php --ini` and Composer platform requirements. Verify actual requirements of selected Composer packages rather than treating this list as exhaustive. Keep the raw phpinfo export out of Git and public web roots; it may contain sensitive configuration. Check session storage, trusted host/proxy configuration, private logs and redacted errors. Do not weaken security controls to fit a host.

Separate marketing from application execution accounts/credentials and document roots; verify filesystem isolation before live use. No real users or payment activity during M1. Determine deployment, scheduler, backup and restore feasibility for M0; perform production-specific checks at the deployment gate.

## 4. Technical foundation and local development

### Confirmed foundation direction from the review checklist

- PHP, Bootstrap 5.3, GitHub, server-rendered PHP templates and vanilla JavaScript.
- Modular monolith; Composer dependencies; PDO; no mandatory full PHP framework initially. Use maintained libraries for security-sensitive functions, do not construct custom cryptography or a bespoke framework.
- Shared relational schema with explicit organisation tenancy, tenant-scoped repositories and appropriate composite foreign keys; personal authority is separate. Tenant-local contacts and horse records may be linked to canonical identities only through explicit authorised workflows; no automatic merging by name/email. Full negative authorisation tests are mandatory as features are introduced.
- Shared identity with host-specific secure sessions, separate privileged admin context, initially allow reauthentication rather than requiring seamless SSO. SSO protocol deferred. No production privileged admin access without MFA.
- Private local file storage behind a small storage boundary, portable to S3 later; scheduled PHP CLI jobs; introduce durable jobs/outbox as actual workflows require them.
- Versioned migrations, PHPUnit compatible with selected PHP runtime, real database integration checks, GitHub Actions CI, dependency checks and lint. Verify selected packages against the actual runtime; pin Composer dependencies and commit the lock file. No production build server requirement.
- Integer minor units for monetary totals, fixed precision decimal quantities/rates, UTC instants, local business dates and half-open booking intervals. See section 5 for delegated rounding defaults.
- Approve existing Country Estate UI defaults for the M1 reference page, subject to accessibility and responsive verification.

### Database target — confirmed owner decision

MariaDB is the official HorseLane database platform from now on, superseding the original Oracle MySQL requirement. Target MariaDB 11.8, matching the owner-reported Freethought version 11.8.9 where practical. Development, integration tests, staging and production must use MariaDB, with PDO's `pdo_mysql` driver and InnoDB. Verify the actual database version, SQL modes and privileges. MySQL compatibility is not a release requirement; favour portable SQL where practical but do not claim support for an untested engine. Avoid gratuitous engine-specific dependencies.

The planned AWS migration is now to Amazon RDS for MariaDB; recheck engine versions and regional availability at migration time. Update all active specifications, AGENTS.md, decision records, migration and testing instructions to reflect the approved engine change. Preserve historical M0_REVIEW.md and any historical decision records as evidence; do not mechanically replace legitimate references to `pdo_mysql` or other MySQL-named interfaces.

### Recommended Windows developer setup

The owner installed WampServer and Composer on physical Windows, NOT inside the development VM. Codex verified baseline PHP 8.5.13 CLI/web, Composer 2.11.4 and MariaDB 11.8.10/PDO on port 3307; the approved scoped schemas/accounts, loopback vhosts and trusted HTTPS now pass M0-A in M0_ENVIRONMENT.md §8. If Codex runs in a different environment, establish where it can execute PHP, Composer and database tests; do not assume it can access host services or credentials. Prefer local-only binding and avoid exposing the development database or web server unnecessarily.

WampServer 64-bit (Apache, PHP and database), with Composer installed separately. Current distribution at https://wampserver.aviatechno.net/?lang=english includes PHP 8.5.13; MariaDB 11.8.9 is available as an add-on (or use a maintained compatible 11.8 patch and verify). Follow installer prerequisites for Visual C++ redistributables; install at C:\wamp64 or another supported short path. Install the applicable WampServer manager update before database add-ons when required. Use the tray menu to select PHP 8.5 and the approved database server; stop unused database service or configure distinct ports. Check for conflicts with existing development database or web services. Do not expose WampServer to the internet or LAN; bind development services to loopback and keep default admin tools private.

Composer Windows installer: https://getcomposer.org/download/ ; select the installed PHP executable. Add the selected PHP and database client bin paths to PATH as necessary and reopen terminal/Codex. Verify `php -v`, `php -m`, `php --ini`, `composer --version`, `mariadb --version` (or `mysql --version` if that is the installed client), and an actual connection with `SELECT VERSION()`. Do not use a client version as evidence of the server version.

Keep repository in its current Git working directory rather than copying it into a public web root. Once M1 defines entry points, configure Apache virtual hosts pointing only to their public directories. Use local-only names such as my.horselane.test, app.horselane.test, admin.horselane.test; use loopback mappings and a local trusted certificate where HTTPS is needed. Use separate local development/test schemas and non-root runtime users; allowlist test targets. Do not use production credentials/data. WampServer is a local developer convenience, not the production architecture. Codex must verify setup on the user's machine before claiming readiness.

## 5. New owner decisions — functional modules

### Shared ownership and loan horses (confirmed)

Support multiple owners and loan arrangements. Sharing/loans commonly involve written agreements defining responsibility for work and costs. Allow agreements/documents and descriptive responsibilities to be recorded; no mandatory chore rotation or automated daily allocation calendar for co-owners or loan parties. A horse's record must not be duplicated solely because there is more than one owner or keeper. Preserve effective dates and historic arrangements. Explicit access grants are required: sharing/loan status does not automatically grant every party access to private financial or personal records. Exact authority to amend/transfer/terminate records, approval of joint changes, disputes, and automatic cost allocation remain open. References: IDENTITY_AND_PERMISSIONS.md, DATA_MODEL.md, MY_HORSE.md, LIVERY_MANAGEMENT.md; M0-032.

### Junior members and parents (confirmed)

Minimum age for independent HorseLane access is 16; younger participants are represented by a parent or authorised guardian who operates on their behalf, including memberships, entries and payments. The owner explicitly confirmed this is a minimum HorseLane account age, NOT a minimum age to join a riding club or compete. Under-16 riders may participate through a parent or authorised guardian. Keep rider, member, horse owner, account holder and payer distinct. Do not create a fake shared login or require the child to have an account. Verification, consent, guardianship disputes, visibility, and transition to independent access at 16 remain to be specified. References: IDENTITY_AND_PERMISSIONS.md, DATA_MODEL.md, RIDING_CLUB_MANAGEMENT.md, EVENTS_AND_COMPETITIONS.md, MY_HORSE.md; M0-032.

### VAT and financial rounding (confirmed scope; delegated implementation default)

Support VAT within Level 2 bookkeeping. Organisations may be VAT registered or not; use configurable effective-dated tax codes and rates, inclusive/exclusive prices as appropriate, distinguish zero-rated/exempt/outside-scope where needed, and preserve historical invoice tax values. Do not apply VAT to a non-registered organisation merely because the software supports VAT. No full tax-return or general-ledger implementation. Rates, legal invoicing details and tax treatment must be verified for actual use before billing is released.

Owner delegates reasonable financial rounding. Proposed working convention: decimal arithmetic (not binary floats); integer pence for posted monetary totals; fixed precision for quantities, unit prices, rates and intermediate calculations; round to nearest penny, half away from zero at the defined line/tax calculation boundary. Sum recorded line totals consistently; document and test treatment of VAT-inclusive prices, discounts, split allocations and credits. Allow a compliant alternative rounding strategy if needed after verifying applicable UK VAT rules. Do not round every intermediate step; never silently alter issued documents. Define exact rounding and invoice examples before implementing billing. Invoice numbering, billing anchors, pro-rata, automatic billing runs and reporting basis still open. References: FINANCE_AND_BILLING.md, DATA_MODEL.md, TESTING.md; M0-034.

### Competition scoring (deferred)

Do not invent discipline-specific algorithms. Dressage, show jumping and eventing use different rules. Retain classes, entries and results as concepts; define scoring and ranking in the competition milestone with relevant expertise. No generic points engine or premature schema for scoring. Any proposed manual results workflow needs review before implementation. References: EVENTS_AND_COMPETITIONS.md, DATA_MODEL.md; M0-057.

### Subscriptions (confirmed principle; pricing open)

Subscriptions and entitlements are required. Exact pricing, location thresholds, packages and discounts do not block M1. Do not hardcode commercial terms. Standard personal access, authorised history and Takeout remain free. Full personal horse management is optional activation. Business activity subscriptions remain part of the model. Same-type activity cardinality and detailed subscription expiry/downgrade rules remain open before dependent features. References: SUBSCRIPTIONS.md, ORGANISATION_MANAGEMENT.md; M0-033.

### Cancellation and refunds (confirmed standard policy and configurability)

Organisation customers (the service provider, not the individual booker) define their own cancellation/refund policies. The owner accepted the previously proposed standard refund policy: use an editable starting template of more than 48 hours notice = 100% refund; 24–48 hours inclusive = 50%; less than 24 hours = 0%. This is an interpretation of the accepted example as a default template, never a compulsory platform-wide policy. The recommended structure is organisation defaults with optional facility/event overrides. Apply the policy disclosed and accepted at booking/entry; preserve its historical version. Exact cutoff implementation, payment timing, exceptions and administrator overrides remain to be specified before implementation. Policies must respect applicable consumer rights; do not assume every charge is non-refundable. Audit cancellations and refunds, do not erase historical records. References: FACILITIES_AND_BOOKINGS.md, EVENTS_AND_COMPETITIONS.md, PUBLIC_WEBSITES.md, FINANCE_AND_BILLING.md; M0-035.

### Payment provider (owner preference: Stripe)

Stripe is preferred for online payments. Retain exactly the supported payment method categories: cash, bank transfer (manual entry) and online payment (verified provider confirmation). No collection/storage of card details by HorseLane. Use provider-hosted payment flow and sandbox during development; verify signed webhook events, idempotency, transaction references, refunds, fees and reconciliation. Stripe Connect is a candidate for organisation payments; do not choose account type, liability model, onboarding, fee flow, or payout mechanics without review. Keep HorseLane subscription income distinct from customers' receipts. No live payment calls in M1. PayPal not required initially. References: FINANCE_AND_BILLING.md, SUBSCRIPTIONS.md, ARCHITECTURE.md; M0-034–035.

## 6. Security and deferred work

Accept M0-048–054. Design historical access as resource-level permissions, not current membership alone. Guest ban checks cannot guarantee identity across changed identifiers; uncertain matches need manual review, no global blacklist. All booking/placement/payment writers must share transaction and lock rules. Email retries may duplicate when provider acceptance is ambiguous; do not promise exactly-once delivery. Restores must suppress scheduled side effects until reconciliation. Verify trusted hosts/proxies, session protection, rate limits and redacted logs. Apply privacy and security requirements before real data is processed, irrespective of milestone numbering.

Still open: detailed retention and controller policies, horse authority/disputes, guardian verification, billing and VAT detail, refunds and price precedence, guest verification/holds, Stripe funds flow, actual pilot scope, and production resource/recovery targets. These do not block an isolated M1 shell unless a dependent capability is introduced.

## 7. M0 exit and next instruction

1. MariaDB approval is complete. Record the confirmed decision in all active specifications and target MariaDB in the development/test harness.
2. Local WampServer/Composer installation and baseline Codex execution are verified; the explicitly approved isolated dev/test/demo accounts, loopback hosts/roots/HTTPS and negative privilege/session checks are complete (M0_ENVIRONMENT.md §8).
3. Record PHP 8.5.13 availability separately from the other-domain PHP 8.3.37 export; select and verify HorseLane web/CLI runtimes and modules, then collect remaining hosting capability evidence in M0-B, distinguishing feasibility from actual production verification. Record limitations and any required mitigation. Do not deem physical isolation or backup restoration verified without evidence.
4. Update existing specification references and statuses as agreed; preserve filenames and historical review. Record any newly identified contradictions separately.
5. Present M0-A exit evidence and a concise M1 implementation plan; M0-B remains mandatory before hosted deployment but does not block explicitly authorised local M1 after M0-A. Do not claim all checks passed or begin M1 without explicit owner authorisation.

M1 remains the local/test shell: minimal structure, trusted routing and security primitives, Country Estate design reference and representative fictional portal layouts, migration runner and test harness. Protected routes deny by default until identity exists. No business schema beyond isolated fixtures, production deployment, real mail, live payments or actual customer data. Adopt M1-AC-01–08 from the review with the approved database engine substituted explicitly for MySQL where applicable.

## 8. External reference links (retained from previous response)

- WampServer distribution and prerequisites: https://wampserver.aviatechno.net/?lang=english
- WampServer MariaDB add-ons: https://sourceforge.net/projects/wampserver/files/WampServer%203/WampServer%203.0.0/Addons/MariaDB/
- Composer Windows installation: https://getcomposer.org/doc/00-intro.md#installation-windows
- Plesk PHP settings: https://docs.plesk.com/en/customer-documentation/domains/hosting-settings/web-scripting-settings/php-settings/
- RDS MariaDB versions: https://docs.aws.amazon.com/AmazonRDS/latest/UserGuide/MariaDB.Concepts.VersionMgmt.html

The preceding response revision inspected the supplied PHP configuration export. This documentation reconciliation records the later owner clarification: PHP 8.5.13 is available, the export is from another domain configured for 8.3.37, and both WampServer and Composer belong on physical Windows rather than the VM. Active specifications and DECISIONS.md are being aligned; historical M0_REVIEW.md remains unchanged. No fresh phpinfo inspection, runtime/hosting probe, local installation, application implementation or live deployment is claimed.

## 9. Subsequent owner instruction — split readiness gates

The later owner instruction supersedes the single combined M0 gate: M0-A is local readiness; M0-B is hosted readiness, mandatory before any hosted deployment without preventing local M1 after M0-A and explicit authorisation. Baseline local tools/access are now independently verified (PHP CLI/web 8.5.13, Composer 2.11.4, Apache 2.4.71, MariaDB 11.8.10/PDO on 3307). Hosted 11.8.9 remains reported. The owner subsequently approved the complete local setup, including MySQL 3306 loopback binding and MariaDB 3307 InnoDB defaults; clarification confirmed those ports. M0_ENVIRONMENT.md §8 records applied changes, backup/recovery and passing M0-A evidence. All future HorseLane table migrations explicitly specify ENGINE=InnoDB. M1 implementation remains unstarted/unapproved.
