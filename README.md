# HorseLane

M1 local foundation: PHP 8.5, MariaDB 11.8, Composer PSR-4, server-rendered templates and Bootstrap Country Estate. Read [AGENTS.md](AGENTS.md), the [specification](docs/HORSELANE_SPEC.md) and [M1 review](docs/M1_REVIEW.md). Local M2 implementation is authorised under [M2 decisions](docs/M2_DECISIONS.md#10-owner-disposition-and-local-implementation-authority--16-december-2026), subject to schema/security prerequisites and separate system-change approvals. M0-B remains open; hosting is not authorised.

## Requirements

PHP 8.5 with PDO/pdo_mysql, mbstring, intl, fileinfo, OpenSSL and sessions; Composer 2; MariaDB 11.8/InnoDB. PHPUnit also checks its extension requirements through Composer. PHP curl is needed only for optional HTTP/asset-maintenance probes. No Node, frontend compiler, Docker or additional service is needed for local or production application runtime. Docker is used only by GitHub-hosted CI's ephemeral MariaDB service.

The verified physical Windows setup uses WampServer, PHP 8.5.13 and MariaDB 11.8.10 at **127.0.0.1:3307**. Do not use the alternate MySQL service on 3306. Repository location remains `D:\OneDrive\Websites\HorseLane`. See [M0 environment](docs/M0_ENVIRONMENT.md) for approved system configuration, protected recovery files and limitations. A new machine needs equivalent approved HTTPS/root/account setup; Composer does not provision system settings.

## Configure a checkout

1. Run `composer install --no-interaction --prefer-dist`, `composer validate --strict` and `composer check-platform-reqs`. Commit the lock file with intentional dependency updates; do not commit `vendor/`.
2. Keep private configuration, runtime logs and sessions outside the checkout, OneDrive and every public root. Create a private PHP configuration file (example below) and select it using process/server environment variable `HORSELANE_CONFIG`, or an ignored `config/local.php` containing `return require '/absolute/private/application.php';`. No dotenv library reads `.env` automatically. `.env.example` documents environment names only.
3. Create private `logs` and `sessions/my`, `sessions/app`, `sessions/admin`, `sessions/book` directories writable by the web identity, with restrictive filesystem permissions. Use an absolute `private_root`. Invalid/missing private configuration fails closed; no auto-created public storage or root credential fallback.
4. Point each HTTPS virtual host exclusively at its matching `public/my`, `public/app`, `public/admin` or `public/book` directory; corporate marketing gets only `public/marketing`. The entire repository must never be a document root. Configure trusted certificates, fixed HTTP-to-HTTPS redirects and private-file/Wamp-alias denial. This existing machine already has that approved setup. Do not change global Apache, hosts, services, trust or accounts without approval.
5. Open [design reference](https://app.horselane.test/index.php/design-system) and the four `/index.php/preview` pages. Explicit `index.php` PATH_INFO routes work without rewrite configuration. Root URLs redirect locally. Previews/reference require both explicit local/test development configuration **and a loopback peer**. Production cannot enable them.

Example private application configuration, containing no database password:

```php
<?php
return [
    'environment' => 'local',
    'development_pages' => true,
    'private_root' => '/absolute/private/runtime/dev',
    'hosts' => [
        'my.horselane.test' => 'my',
        'app.horselane.test' => 'app',
        'admin.horselane.test' => 'admin',
        'book.horselane.test' => 'book',
    ],
];
```

Windows may use forward-slash absolute drive paths in PHP. The existing private configuration and ignored pointers are machine-specific and deliberately absent from version control. `book.` remains provisional for production. Forwarded host/protocol headers are not trusted; any future proxy requires an explicit trust design. Runtime surface derives from its fixed front controller and exact host allowlist, never a query parameter.

## Database and migrations

Maintain three separate databases: `horselane_dev`, `horselane_test`, `horselane_demo`, all utf8mb4. Runtime accounts `hl_dev_app`/`hl_demo_app` receive SELECT, INSERT, UPDATE, DELETE only on their own schema. `hl_dev_migrate`/`hl_demo_migrate` additionally receive CREATE, ALTER, DROP, INDEX, REFERENCES on their own schema. `hl_test` receives those same nine privileges **only** on test. No global privileges, grant option, roles, proxy or root fallback. Escape literal underscores when granting database patterns. Account creation requires owner approval; the current machine is already provisioned.

Private JSON credential files have `host`, `port`, `database`, `username`, `password`, `environment` (`dev`, `test` or `demo`); PDO always uses utf8mb4 and native prepares. Obtain credentials through approved provisioning, never examples committed to Git. Server identity must be MariaDB. Host/port remain configurable for dev/demo and future hosting. Test target is deliberately stricter: **127.0.0.1:3307, horselane_test, hl_test, environment=test**, with canonical configuration path ending `/secrets/test/database.json` or `/horselane-test/database.json`. Changing test endpoints requires an explicit reviewed guard change, never pointing tests at development.

```text
php bin/migrate.php --environment=dev --config=<private-dev-migration.json> --status
php bin/migrate.php --environment=dev --config=<private-dev-migration.json>
```

Choose scoped migration credentials, not runtime credentials. The CLI never reads a default database credential. M1 creates only `schema_migrations`, explicitly InnoDB; no accounts, organisations, horses or business fixtures are seeded into dev/demo. Migration files return ordered SQL arrays, have fixed version filenames and recorded SHA-256 checksums. Applied migrations are immutable. A per-database MariaDB named lock prevents concurrent runners; failed/incomplete DDL blocks reruns.

MariaDB DDL can implicitly commit. There is no automatic destructive down/reset operation. Inspect failure/status with the authorised scoped migration account, preserve evidence, assess partial objects and use a reviewed forward repair or verified restore/compatible application revision. Obtain approval before destructive recovery. Do not change an applied checksum to conceal a failed/edited migration. Integration fixtures are temporary test-schema tables, cleaned in `finally`; interrupted runs require inspection and explicit test-only cleanup before retry.

## Checks

Select only the test JSON using `HORSELANE_TEST_CONFIG` or ignored `config/test.local.php` returning that absolute filename. The test bootstrap does not load application/dev/demo credentials. Missing/unsafe test configuration fails, rather than skipping integration or substituting SQLite.

```text
composer lint
composer test:unit
composer test:integration
composer test
php bin/publish-assets.php --check
composer validate --strict
composer check-platform-reqs
composer audit --locked
php bin/verify-http.php --ca=<local-public-CA.pem>
php bin/verify-access-logs.php --ca=<local-public-CA.pem> --logs=<private-Apache-log-directory>
```

On this Wamp installation, use process-only `php -d xdebug.mode=off -d xdebug.log= ...` if needed. No global Xdebug setting needs to change. HTTP probes target only the five fixed loopback HTTPS names, verify certificate/hostname and keep cookies in memory; they submit synthetic form examples only. They do not load database credentials. No `--insecure` switch is provided. `composer check` combines lint, the full suite, asset-copy verification, Composer validation and advisory audit; run platform checks separately.

GitHub Actions defines PHP 8.5 and real MariaDB 11.8.9/11.8.10 jobs. CI creates a fresh test-only credential inside an ephemeral service, stores the JSON outside the checkout with mode 0600 and passes only it to PHPUnit. It never uses local secrets or deploys. Actual CI results require an authorised push/run; a workflow file is not evidence of a passing remote run.

PHP request logs omit query strings, inputs, tokens and exception messages. Following separate owner approval, the five HorseLane HTTPS access logs now use `horselane_safe` (time/method/status/bytes only). Protected backups and exact configuration-diff checks are retained; see M1_REVIEW.md §11. Historical records, Apache error logs, global/localhost logging and HTTP redirect logging are separate and were not rewritten. Keep secrets out of URLs and verify hosted/proxy logging in M0-B.

## Theme and independent marketing

Shared sources live under `assets/`; checked-in copies under each public root keep releases and marketing deployable without symlinks/build tools. `php bin/publish-assets.php` copies changed assets; `--check` detects drift. Bootstrap 5.3.9/Icons 1.13.1 (MIT) and Inter/Lora Latin variable fonts (OFL) are local snapshots with licences and SHA-256/source URLs in `assets/vendor-manifest.json`. Pages make no CDN/font-service requests. Icon glyphs are decorative; meaningful labels remain text.

`php bin/fetch-assets.php --download` is an explicit developer maintenance tool, not an install hook or runtime step. Review upstream versions, licences and content, regenerate/review the manifest, republish assets and rerun checks. Composer does not audit these static assets; inspect their upstream security notices separately. Font licence URLs on `main` are source provenance; Git and recorded byte hashes pin the actual snapshot. Non-Latin glyph coverage remains a later review item.

Approved HorseLane identity sources are the seven runtime files under `assets/branding/`, published by the same copier to every public root. The supplied outlined navy/white wordmarks, compact monograms, SVG/ICO favicons and Apple touch icon retain exact archive bytes; provenance and usage are in [UI_Design.md §15](docs/UI_Design.md#15-approved-horselane-artwork--local-integration-16-december-2026). The original ZIP is ignored, and preview/unused exports are excluded from public assets. Markup is shared by PHP components; marketing uses equivalent static markup. The owner approved the integration/visual design and formally accepted M1 on 16 December 2026. The development-only [design-system reference](https://app.horselane.test/index.php/design-system) is canonical for future work. Outstanding browser/accessibility testing continues; M0-B remains required before hosting; local M2 authority is F47.

Deploy `public/marketing` alone to any static host for the corporate site, independently of Composer/PHP/databases/configuration. This is capability documentation, **not deployment authorisation**. Fictional examples do not approve product policies, prices or subscriptions. No mail/payment adapter, authentication/onboarding workflow or M2 schema exists in M1.

## Accepted M2 foundation

One immutable account identity, unique verified email login, independent registration from age 16, 60-minute idle / 12-hour absolute host-specific sessions, optional organisation associations and approved synthetic M2 slice. Standalone My Horse/private or non-HorseLane locations are later-milestone requirements without organisation dependency. No real data/mail/payment/deployment or direct main merge/push authority. F48 authorises routine branch publication and reviewed local dev/test migrations. See [M2 decisions](docs/M2_DECISIONS.md), [schema review](docs/M2_SCHEMA_REVIEW.md) and [logging package](docs/M2_LOGGING_APPROVAL.md) for actual prerequisites and status; approval is not an implemented feature/test pass.

**Standing workflow (F48):** Within approved local M2, routine repository/code/docs/tests/tool use, reviewed dev/test migrations and designated synthetic fixtures, defect correction, milestone branch commits/pushes to existing origin and GitHub Actions run/repair are authorised without renewed owner confirmation. See AGENTS.md standing authorisation. Human approval remains mandatory for material product/architecture changes, new milestones, main merge/direct push, system/service/hosts/PKI/permissions/database-account changes, non-disposable destructive/genuine-data operations, unrelated projects, paid/substantial dependencies and hosting/live data/real mail/financial transactions. Tool approval is not owner approval. Consolidate restricted changes; retain tests/security/recovery and historical evidence. No Codex permission change.

The local M2 implementation now includes reviewed dev/test identity/tenant migrations and synthetic browser account/organisation workflows; the current implemented-local section below supersedes prior backend checkpoints. Standalone account identity has no organisation dependency. Public offline common-password screening resources/licence/provenance live outside public roots under resources/security; no runtime provider/dependency added. See [M2 evidence](docs/M2_REVIEW.md) for actual results and remaining HTTP/logging/tenant work. M2 is not owner-accepted; the limited revised [logging system package](docs/M2_LOGGING_APPROVAL.md) is approved/applied under F49, with native diagnostics retained and privacy gates open.

## M2 implemented local slice — current engineering disposition

The local M2 branch now implements standalone email-code registration, login/recovery/password and verified-email change, separate my/app sessions, draft organisations, multiple same-type activities, optional sites, location-owned facilities, capability snapshots, two-party contact invitations and synthetic entitlement checks. Routes are loopback/local-or-test only; admin/book account functions remain denied. Reviewed migrations 0002–0004 are applied to dev/test, not demo. See docs/M2_REVIEW.md for actual checks and acceptance gaps; M2 is not owner-accepted.

Local review URLs:
- https://my.horselane.test/index.php/account/register
- https://my.horselane.test/index.php/account/login
- https://app.horselane.test/index.php/account/login
- https://app.horselane.test/index.php/account/organisations (separate sign-in required)
- https://app.horselane.test/index.php/design-system (canonical reference)

No accounts are pre-seeded. Use fictional .example addresses. Codes are available only to the owner in the protected runtime/dev/delivery JSON artefacts outside the repository/public roots; there is no public mailbox. Never paste delivery files/passwords into Git or diagnostics. Existing ignored config/local.php points at private application.php. identity_enabled and identity_config opt in; the latter private JSON identifies database_config, rate_key_file (32 random bytes), delivery_directory, all outside public roots. Local requires hl_dev_app on horselane_dev; test requires the canonical TestTarget file/hl_test/horselane_test/127.0.0.1:3307. No fallback, automatic schema application or production identity enablement.

Scheduled maintenance is an explicit local CLI operation, not a request side effect:
```text
php bin/maintain-identity.php --environment=dev --config=<private-dev-runtime-JSON> --delivery=<private-runtime-delivery-directory>
php bin/maintain-identity.php --environment=test --config=<canonical-test-JSON> --delivery=<private-m2-test-delivery-directory>
```
It removes at most 100 rows per ephemeral class per run: expired challenge/request/rate rows after 24 hours, expired session registry rows after 36 hours, synthetic identity audit after 30 days, and at most 100 typed synthetic delivery files older than 24 hours. It does not delete accounts, organisation/link history, native logs or arbitrary JSON. Run hourly during sustained synthetic use and inspect backlog; no Windows task/service or hosting cron was installed. Hosting cadence/capacity/retention and real-data policy remain gates. Do not apply these synthetic retention defaults to genuine data.

The test-only HTTPS harness is `php bin/verify-m2.php --config=<canonical-test-JSON> --ca=<public-local-CA> --delivery=<private-m2-test-delivery> --logs=<private-runtime-logs>`. The application must temporarily select test environment and only guarded test credentials; the harness refuses before fixture POSTs unless each response identifies test. Snapshot/restore the exact private application configuration in finally; use fresh cookies, never share owner sessions. Apache locks native session paths to existing per-host directories, so these test sessions use those directories but only test-scoped database/configuration state. The private restoration helper records and removes only its cookie IDs. This command is not a dev/demo fixture runner.

F49 approved limited HTTP/default access logs and Apache-only Xdebug startup changes, now applied and verified; CLI INI, useful native diagnostics and unrelated-site logging remain. Access-log probes now cover twelve HTTP/HTTPS sinks. Native raw error logs may contain sensitive material; fixed-page synthetic code tests are not complete redaction. URL secrets, genuine data and hosted deployment remain gated. Historical earlier statements about no browser routes/unapproved logging describe prior checkpoints and are superseded by this section and M2_REVIEW.md.

## M2 practical UAT

The current M2 build is ready for local synthetic user acceptance testing; it is not formally accepted. Start at https://my.horselane.test/ or https://app.horselane.test/; the canonical design reference remains /index.php/design-system on app.

`php bin/seed-m2-uat.php --create` explicitly creates additive local **dev** fixtures only. It never runs with the test suite, changes schema/privileges, resets existing fixtures or overwrites passwords on rerun. Five verified .example accounts (owner, staff, reader, customer, personal at @m2-uat.example) and two draft organisations are available. Generated passwords are only in the protected private runtime file `m2-uat-accounts.private.json`; no credentials are stored in Git. The owner has Willow Estate (North/South sites, shared facilities/activities) and premises-free Meadow Riding Club. Staff manages North only; reader has estate read access; customer has a pending contact-only invitation; personal has no organisation association. Use separate browser/private windows when comparing people.

For a newly requested verification/recovery/invitation code, the owner can run:
```text
php bin/synthetic-mail.php --email=customer@m2-uat.example --purpose=invitation
```
Choose registration, recovery, email-change or invitation as appropriate. This prints only the latest specifically selected private synthetic delivery to the owner's console, not an HTTP response or diagnostic log. It does not establish that an expired/consumed code is still valid. Do not redirect its output into repository files/logs. Invitation review now shows the intended organisation/contact/role/location before explicit consent; the owner separately confirms. Existing canonical contact identity is preserved when staff access is ended and later renewed through fresh two-party consent.

UAT: independently register a fresh fictional email and verify/sign in; open personal home with no organisation; switch the owner's two organisations and resume/add drafts; add activities/sites/facilities and rename facilities; compare North-only manager and read-only reader; accept the customer's invitation then confirm as owner; revoke/reinvite staff and check personal history survives. Also check narrow layout, keyboard/200% zoom, focus and announcements manually. M2_REVIEW.md §18 contains current evidence/remaining gates. No real data/mail/payment, hosting, main merge or M3.

## Current M3 UAT

[M3_REVIEW.md](docs/M3_REVIEW.md) is the current implementation/evidence record. M2 is owner-accepted and merged to passing main; M3 remains a separate UAT branch. Open https://my.horselane.test/index.php/account/horses for personal horses and https://app.horselane.test/index.php/account/livery after selecting an organisation. All screens use the existing account authentication, Country Estate components and fixed-page private-code workflows.

`php bin/seed-m3-uat.php --create` adds only local synthetic dev fixtures and preserves them/passwords on rerun. Four accounts at @m3-uat.example (owner, personal, borrower, manager) have passwords only in protected runtime/dev/m3-uat-accounts.private.json. Oakbrook has North/South sites, an occupied zero-cost package and a weekly DIY admission; Rivergate has a pending association for that same physical horse and an empty zero-cost package. The personal account has Willow's authorised Oakbrook history and Juniper at an independent non-HorseLane yard; borrower has an explicit pending Juniper loan offer; manager is North-only. Existing M2 UAT fixtures remain untouched.

Select one private delivery in the owner's console (never redirect into Git/logs):
```text
php bin/synthetic-mail.php --email=borrower@m3-uat.example --purpose=horse-sharing
php bin/synthetic-mail.php --email=personal@m3-uat.example --purpose=horse-link
```
The second code is Rivergate's pending invitation; Oakbrook was already associated by both synthetic actors. Preview the offer in My horses before consent, then confirm Rivergate as owner. Admission remains blocked until Oakbrook explicitly records departure. Linkage itself neither moves the horse nor shares private profiles/expenses. Package edits create future versions; existing admissions keep their original terms, including zero pricing. Physical-resource capacity, live billing, legal ownership disputes/transfers, uploads and commercial My Horse limits remain deferred. Times/history use server UTC; legal ownership is not verified by record creation.
