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

## Current M2 scope

One immutable account identity, unique verified email login, independent registration from age 16, 60-minute idle / 12-hour absolute host-specific sessions, optional organisation associations and approved synthetic M2 slice. Standalone My Horse/private or non-HorseLane locations are later-milestone requirements without organisation dependency. No real data/mail/payment/deployment or direct main merge/push authority. F48 authorises routine branch publication and reviewed local dev/test migrations. See [M2 decisions](docs/M2_DECISIONS.md), [schema review](docs/M2_SCHEMA_REVIEW.md) and [logging package](docs/M2_LOGGING_APPROVAL.md) for actual prerequisites and status; approval is not an implemented feature/test pass.

**Standing workflow (F48):** Within approved local M2, routine repository/code/docs/tests/tool use, reviewed dev/test migrations and designated synthetic fixtures, defect correction, milestone branch commits/pushes to existing origin and GitHub Actions run/repair are authorised without renewed owner confirmation. See AGENTS.md standing authorisation. Human approval remains mandatory for material product/architecture changes, new milestones, main merge/direct push, system/service/hosts/PKI/permissions/database-account changes, non-disposable destructive/genuine-data operations, unrelated projects, paid/substantial dependencies and hosting/live data/real mail/financial transactions. Tool approval is not owner approval. Consolidate restricted changes; retain tests/security/recovery and historical evidence. No Codex permission change.

The current M2 backend adds reviewed test-schema identity tables and independently tested registration/verification/session services with private fake delivery injection; no browser login route is exposed yet. Standalone account identity has no organisation dependency. Public offline common-password screening resources/licence/provenance live outside public roots under resources/security; no runtime provider/dependency added. See [M2 evidence](docs/M2_REVIEW.md) for actual results and remaining HTTP/logging/tenant work. M2 is not complete or accepted; the [logging system package](docs/M2_LOGGING_APPROVAL.md) remains separately unapproved.
