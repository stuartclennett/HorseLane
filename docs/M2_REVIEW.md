# HorseLane — M2 implementation evidence

**Date:** 16 December 2026  
**Status:** Approved local M2 slice implemented and under review, **not owner-accepted**. §§11 onward contain current evidence and explicit outstanding acceptance checks; §§1–10 preserve earlier checkpoints. No main merge, hosted deployment or later milestone.

## 1. Authority and scope of this checkpoint

Owner approved M2_DECISIONS.md with amendments recorded in DECISIONS.md F42–F47: unique verified email, immutable account ID, independent age-16+ registration, 60-minute idle / 12-hour absolute host sessions, optional organisation associations, standalone future My Horse/private/non-HorseLane locations, multiple same-type activities, no automatic activity/subscription on adding a location, approved minimum authority/synthetic scope/deferrals. Approved logical model/criteria/scenarios are targets, not passing results. System configuration still requires separate approval.

Current local branch: `codex/m2-identity`, based on accepted M1 main `fb826adaa07d07d9f4564ff5c9b84d0417e7d133`. Branch creation is local only; no new commit or remote CI was executed. The earlier untracked M2_DECISIONS.md was preserved and amended, not discarded. Original M0_REVIEW.md and M1_REVIEW.md remain unchanged.

## 2. Documentation and technical review delivered

- M2_DECISIONS.md now records approved amended E01 and timeout, independent signup, optional associations/standalone future horse requirements, revised email scenarios, §10 disposition and local implementation authority; original planning checks remain explicitly historical.
- DECISIONS.md F42–F47 separates approved product policy, local implementation authority and still-open system/hosted/real-data gates. No approved account/activity decision is reopened as a blocker.
- AGENTS.md, master, Identity, Data model, Architecture, Organisation, My Horse, Subscriptions, Livery, Public websites, Platform administration, Communications, UI, Testing, Roadmap and README reflect the relevant amendments. Existing filenames retained. Historical acceptance/owner checkpoints remain distinguishable from current authority.
- M2_SCHEMA_REVIEW.md records read-only prerequisites, proposed typed physical increments/constraints, uniqueness/claim/revocation/idempotency races, tenant independence, migration/recovery and remaining concrete service/DDL review points. No migration file or domain table has been created/applied in this checkpoint.
- M2_LOGGING_APPROVAL.md is the **separate unapproved/unapplied system package**. It identifies exact files/hashes/directives, scoped HTTP/default handling, global fallback/error/PHP diagnostic impact, startup Xdebug limitation, private backups, unrelated-change comparison, restart, tests and targeted recovery. Effective web diagnostic proof is still pending. No configuration/service/key/host/database-account edit occurred.

## 3. Independent implementation completed

These helpers are not connected to routes or a database, and do not create a login/session/account or pretend to implement onboarding:

| File | Actual behavior |
|---|---|
| src/Identity/LoginEmail.php | Validates bounded ASCII email input, rejects non-scalar/control/unsupported/oversize input, preserves entered delivery spelling, derives case-insensitive comparison key without stripping provider dots/plus tags. Never links a tenant contact. |
| src/Identity/AuthenticationPolicy.php | Approved idle/absolute/recent-auth/challenge/rate-policy values and server-timestamp expiry evaluation. Idle expiry at 3600 seconds, absolute at 43200; future/inconsistent timestamps fail closed. No admin privilege/session evaluator. |
| src/Identity/Passwords.php | PHP Argon2id hashing/verification/rehash with benchmarked local parameters; validates 15–128 Unicode characters, bounded bytes, valid UTF-8 and no NUL; no trimming/truncation. Sensitive parameters marked. This is not the full registration policy: reviewed local common-password denylist, safe challenge delivery, service state/revocation and concurrent web resource checks must be completed before a password-setting route uses it. |
| tests/Unit/IdentityPolicyTest.php | Exercises email collision comparison/provider alias distinctions, malformed identifiers, Unicode long passwords, no truncation, strict idle/absolute/recent-auth boundary/future timestamps and invalid inputs. Pure tests need neither tenant nor database credential. |

No existing route, template, asset, marketing file or Composer dependency changed. No application session is newly created by these helpers. Existing strict CSRF/Origin/TLS/cookie/private-storage boundaries remain. No synthetic outbox or browser authentication route exists yet; no new local review URL is claimed. The canonical reference remains https://app.horselane.test/index.php/design-system.

## 4. Executed environment evidence

Read-only guarded PDO check confirms MariaDB 11.8.10 on 3307 with InnoDB and utf8mb4_unicode_ci. Initial test-schema inspection found only schema_migrations/InnoDB. CLI PHP 8.5.13 has Argon2id/required extensions; synthetic three-hash benchmark 195.3/202.1/185.4 ms at 64 MiB/time 3/threads 1. Those are sequential CLI measurements, not web concurrency/hosted capacity proof. Private logs/session directories exist and are CLI-writable; web ACL/effective mode and new delivery/audit paths remain to verify. See M2_SCHEMA_REVIEW.md for exact modes and limitations.

Read-only Apache/INI inspection confirms existing per-vhost display/log/debug overrides, the Apache PHPIniDir/module and Apache INI symlink target. It does not prove effective web state. Xdebug documents that per-vhost xdebug.mode cannot enforce process startup mode; native PHP logs also bypass Apache formatting. These findings motivate the separate package; they are not proof of an exploited leak or a passing privacy test. No raw runtime logs/secrets/keys were copied into Git/docs.

## 5. Actual checks and limitations

| Command / check | Actual result |
|---|---|
| `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit --testsuite Unit` | **44 tests, 151 assertions passed**, exit 0. |
| `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit` | **50 tests, 170 assertions passed**, exit 0, including existing guarded real MariaDB integration/fixture/lock tests. Tests load only test configuration and remove their own transient fixtures. These are foundation tests, not full M2 actor/tenant workflows. |
| `php -d xdebug.mode=off -d xdebug.log= bin/lint.php` | **55 files passed**, exit 0. |
| `php -d xdebug.mode=off -d xdebug.log= bin/publish-assets.php --check` | Asset copies consistent, exit 0. |
| `composer validate --strict` / `composer check-platform-reqs` with process-only XDEBUG_MODE=off | Both exit 0; locked PHP/extensions satisfied. No lock/dependency change. |
| `composer audit --locked` with process-only XDEBUG_MODE=off | First sandbox attempt could not reach Packagist/write cache; rerun with approved network/cache access **passed, no advisories**, exit 0. Network failure is not counted as an advisory pass. |
| `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit --filter IdentityPolicyTest` after sensitive-parameter annotations | **16 tests, 32 assertions passed**, exit 0. Lint repeated after these final code edits. |
| Repository/spec checks | `git diff --check` passed; separate new-document whitespace/local-link checks passed. M0_REVIEW SHA256 remains 1814BF49097C96051ACF2A3FE12CB0849B5E8BDA4567D5D4650658F8DEBD186F; tracked diff for M0_REVIEW/M1_REVIEW/database/public/assets/Composer files is empty. All three proposed affected system-config hashes remain unchanged. No new-file check inferred from Git diff alone. |
| HTTP/browser/new logging probes, full M2 concurrency/schema tests, remote CI | **Not run**. No web route/schema/asset/config changed; new helper tests do not claim any M2-AC completed. Original M1 main CI remains historical. |

One initial read-only DB command failed parsing before connection and was corrected successfully. A Python launch was unavailable; native PowerShell handled docs without installing a dependency. An initial PHP documentation-update stdin script failed parsing before edits, then was replaced with successful PowerShell edits. No failed command is concealed as a successful environment check.

## 6. Remaining authorised work and gates

1. Finish the concrete registration/challenge/session service and physical DDL review under the approved email model, including unverified-email reservation/overwrite resistance, unique-email change races and private synthetic delivery failure handling. No additional product-policy approval is requested for the settled E01–E08 subset.
2. Complete effective web diagnostics/ACL/runtime/concurrent hash checks and safe structured fatal/audit handling. Apply only an explicitly approved logging package if required; no global INI/vhost/service change is authorised by F47. URL-token workflows stay blocked until actual privacy proof. Preserve convenient activation/recovery links as later required UX.
3. Incremental reviewed InnoDB migrations/test-schema rehearsals, account/session/challenge workflows with no organisation prerequisite, tenant draft/capabilities/onboarding, two-party claims and synthetic entitlements, with exact negative/concurrency tests and documented recovery. No automatic dev/demo reset/seed or destructive migration.
4. Review minimal working screens against canonical design components and continue carried M1 native/screen-reader/keyboard/zoom/device checks. Re-run relevant local/CI checks when implementation changes and publication is authorised; no claims of passing unexecuted checks.

No M2 acceptance, M3 horse implementation, real data/mail/payment, deployment, commit/push or hosted readiness is claimed. M0-B remains mandatory before hosted deployment including staging.

## 7. Standing authorisation implemented — F48

Updated AGENTS.md with explicit routine/restricted action lists, human-versus-tool approval distinction, consolidated restricted proposals, autonomous milestone progression and concise checkpoint/detailed-evidence policy. Updated active README, Architecture, Roadmap, master, Testing, M2 decisions/schema workflow and DECISIONS.md F48 to remove superseded routine branch publication/migration holds. Original M0/M1 reports and acceptance records unchanged. No Codex permission configuration or application security control changed. F48 supersedes §§1–6's earlier routine commit/push restriction, not main/system/hosting/real-data gates. M2_LOGGING_APPROVAL.md is still unapproved/unapplied; this owner instruction is not approval of A/B.

## 8. Identity backend and reviewed test migration checkpoint

**Implemented:** standalone registration request and explicit email-code verification, browser-flow binding to the password-setting session, unique immutable account/person creation, current email/password authentication, independent my/app session reference records, server idle/absolute expiry, account-status/auth-version revalidation, current-host/global logout and immediate suspended-account denial. No tenant/horse/membership/entitlement insert or prerequisite; app session existence grants no organisation resource access. Admin surface explicitly rejected. No browser route/native-login controller or real delivery is exposed yet.

**Storage:** reviewed additive 0002_identity_foundation creates six explicit-InnoDB tables using the existing runner in **guarded horselane_test only**: persons/accounts/registration_requests/authentication_sessions/identity_audit_events/authentication_rate_buckets. No dev/demo/global DB/account/privilege/service configuration changed. Review/lock/constraint/recovery implications are documented in M2_SCHEMA_REVIEW.md §5. Existing 0001 checksum unchanged; applying new DDL is not claimed transactional. Test cleanup removes only designated synthetic fixtures and own new rate/audit rows. Actual SQL statuses/engines verified after tests separately.

**Abuse/security:** request issuance budget is committed before expensive Argon2 hashing; private synthetic delivery failure leaves no committed request/account, but does not reset issuance counters. High-entropy code and independent browser-flow secret are hash-only in SQL; no password/session reference/code/flow plaintext in audit. Two independent PHP/PDO workers synchronised behind READY/GO consume one registration once; the second is rejected. Session lookup rechecks under account→session locks. Code attempts revoke on the fifth failure, exact 24-hour expiry rejects, reissue invalidates prior flow/code, existing accounts are not overwritten, and authenticated sessions cannot be used on a sibling host. No support recovery or admin bypass.

Global local starting budgets are 1000 registration issuances/hour and 3000 login/verification attempts/hour, in addition to approved subject/source limits. These bound new bucket creation per server window; they are engineering safety defaults, not commercial or capacity promises. Current fixed windows and a global budget row serialize concurrent budget operations; wide-scale distributed throttling/performance is not claimed. A persistent private key and bounded TTL cleanup of buckets/audit/requests remain required before wiring web requests. The service is not yet a full login/recovery/invitation implementation; deadlock retries and full transaction/effect failure cases remain review work.

**Offline common-password screening:** pinned MIT-licensed SecLists xato 100000 snapshot, commit fb7510824dd6a711b52efc1c92de145e4796731c, source SHA256 1472aafa2561df5e3293aee252aee3ca660c12b399a283cf808bb01b39be388b. Retained 70 unique lowercase SHA256 entries in the 15–128-Unicode-codepoint range; shorter entries are already rejected by the approved minimum. Regenerated/verified with PHP mb_strlen/mb_strtolower to match runtime rules exactly; hash remains c6588765ed9e4d42b1bed74006e06a5e00fb371b39b9068b65df6bed782aacf5. Only public denylist hashes, MIT licence and exact provenance are retained in resources/security; the downloaded raw list/temp directory were removed. No real credentials or external runtime lookup. Integrity-check failure blocks setting a password. This is a bounded common-list check, **not** proof of password strength or a comprehensive breached-password corpus. No PHP/Composer dependency/service added; Git attributes preserve these snapshot bytes. Login verification does not reapply current setting policy to lock out an existing password.

**Executed results at this checkpoint:**

| Command | Result |
|---|---|
| `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit --testsuite Unit` | **45 tests / 153 assertions**, passed. |
| `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit --filter IdentityTest` (before adding final race case) | **10 tests / 83 assertions**, passed against real MariaDB. |
| `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit` (including final two-process race) | **62 tests / 263 assertions**, passed, exit 0. |
| Lint/assets/Composer/audit/final repository review/remote Actions | Final repeat/publication evidence follows below; previous checkpoint totals are not relabelled as the final run. |

These prove the implemented backend subset only. M2-AC-01/02/08 have partial backend evidence; none of M2-AC-01–12 is declared fully complete. Email change/password recovery, native host-session rotation/cookie integration, bounded runtime retention, filesystem fake delivery, tenant/grant/onboarding/invitation/entitlement services, HTTP/browser/accessibility coverage and final review remain outstanding. No static/reference UI change; canonical design reference retained. Existing HTTP/CSRF/session-boundary probes should be repeated at publication, but they cannot certify an unimplemented M2 HTTP flow. The outstanding logging package remains a web/token prerequisite, not a reason to stop independent backend work or to start a new milestone.

## 9. Final local regression and publication review for this increment

- Final lint **62 files passed**; shared asset copies consistent. Composer strict validation/platform checks passed; advisory audit found no vulnerabilities. Full suite remains **62 tests / 263 assertions**, including real-MariaDB and two-process single-consumer test.
- Repeated actual `bin/verify-http.php --ca=<existing trusted public CA>`: **235 passed, zero failed**, certificate/hostname validation active. Repeated `bin/verify-access-logs.php --ca=<CA> --logs=<existing private Apache log directory>`: **20/20 passed**. They prove existing five-HTTPS access-log/form boundaries, **not** unexecuted HTTP/error/global/PHP/Xdebug package or new M2 browser login behavior.
- Guarded metadata confirms 0001 unchanged/applied and 0002_identity_foundation applied with checksum **be00813438d20c6f57067fe6fb6972f986ae83ea80ace3bf30137d361ffb4b80**. All seven tables including migration history are InnoDB. Fixture accounts and registration requests are **zero** after cleanup. No dev/demo schema was migrated.
- Pre-publication private audit reviewed **37 paths (18 modified, 19 new)**: no key/token/runtime-path findings, **zero actual credential matches** against the existing scoped secret set, all 11 vendored frontend snapshot hashes unchanged. This audit is a separate private maintenance process, not PHPUnit loading dev/demo secrets. Only test-scoped credentials enter database tests/workers. Original ZIP, unrelated locally excluded DNS file, private config/keys/vendor/runtime/cache/temporary downloads are excluded. No Codex permission file modified.
- Review new source/migration/tests plus modified documentation and pinned security provenance; stage only audited paths. Verify staged diff/whitespace and preserved byte hashes before committing. F48 authorises branch commit/push/CI only; main remains untouched. Actual publication/Actions evidence is appended after execution, never pre-claimed.

The previous section's “repeat probes” work is now completed for the existing probes only. Whole-stack logging, browser auth, remaining tenant services and M2 acceptance remain open. No new milestone, real data/mail/payment, system change or hosting authorised.

## 10. Published branch and executed CI evidence

Under standing authority F48, commit **8da6eb496f7c97ef1275958baa0262189272960a** (“Record standing authority and implement standalone M2 identity core”) was pushed to **codex/m2-identity** after reviewing/auditing all 37 paths. Staged migration/denylist/licence blobs preserved exact reviewed bytes. No branch merge or direct main push occurred; local main and origin/main remain **fb826adaa07d07d9f4564ff5c9b84d0417e7d133**. The working tree was clean after publication.

[Foundation checks run 49745750272](https://github.com/stuartclennett/HorseLane/actions/runs/49745750272) completed **successfully** on that exact commit. Both MariaDB **11.8.9** and **11.8.10** jobs passed every step, including **62 tests / 263 assertions**, **62-file lint**, asset consistency, locked dependency validation/platform/advisory checks, isolated test provisioning and credential/container cleanup. Totals verified against filtered actual run logs; no full service log/ephemeral credential output was copied into Git. This supplies real Linux/MariaDB patch evidence for R01, not Freethought/browser/whole-stack logging readiness.

The subsequent evidence/documentation commit changes no application/schema/security configuration and is verified by its own branch CI before the checkpoint report; this record does not pre-claim a future run. Actual final-head run is supplied in the user checkpoint. Original M0/M1 reports remain unchanged. No Codex permission change, system-config approval, main merge/direct push, hosted deployment, real data/mail/payment or M2 acceptance is implied.

## 11. Current implementation and revised logging authority — F49

The approved M2 local slice is implemented on codex/m2-identity and submitted for review, **not owner-accepted**. §§1–10 are historical checkpoints; their absent-route/unapproved-logging/no-dev-schema descriptions are superseded by §§11 onward. No main merge/push, deployment, M3, real data/mail/payment, new framework/service or Codex permission change.

### 11.1 Applied system scope and preserved diagnostics

The owner approved A1/A2 and Apache-specific Xdebug startup amendments, and explicitly rejected omission of %M/global diagnostic suppression. Installed Apache **2.4.71** syntax-check of `ErrorLogFormat "[%t] [%l]"` fails with `main ErrorLogFormat must contain message format string '%M'`; active configuration remains Syntax OK. Apache's matching 2.4.71 core.c lines 4062–4064 confirms this requirement: https://github.com/apache/httpd/blob/2.4.71/server/core.c#L4062. The earlier A3/B2 recommendation was incorrect and was never applied.

Only two configuration targets changed: private HorseLane vhost include and Apache PHP 8.5.13 phpForApache.ini. Five HTTP redirects and HTTP/HTTPS deny-default vhosts gained private safe access/error destinations. Five existing HTTPS safe access logs are unchanged. Apache xdebug.mode changed develop to off; five ineffective per-vhost overrides removed. HorseLane display_errors Off retained and display_startup_errors Off added. PHP log_errors On, native error paths, default error formatting, localhost/global/unrelated diagnostics preserved. No ErrorLogFormat override, listener/TLS/host/DB/account/permission change. CLI INI and global httpd.conf hashes unchanged; 32-path comparison found exactly these two intended changes. Full hashes/recovery are in M2_LOGGING_APPROVAL.md.

Protected backup: `C:/Users/Stuart/AppData/Local/HorseLane/backups/m2-logging-20261216-091950`, containing originals, before/after hash manifests and restart result. Private root ACL remains owner/SYSTEM/Administrators only; no ACL or symlink replacement. Initial non-admin Restart-Service was denied; the already-authorised Apache-only restart succeeded through hidden elevated Windows service control. wampapache64 Running; MariaDB/MySQL services not restarted/reconfigured. Syntax passed before/after. Temporary loopback/exact-host HTTPS probes on my/app/admin/book verified PHP 8.5.13 apache2handler, display/startup errors disabled, log_errors=1, active Xdebug modes empty, no XDEBUG_MODE override, pdo_mysql/Argon2id available. Probes removed; final public PHP inventory contains only the four existing index.php front controllers. Marketing remains static/PHP-denied. No public diagnostics/mailbox remains.

**Not complete redaction:** native warning/fatal/Apache diagnostics can retain raw messages/paths. Unit fatal worker deliberately proves the synthetic native diagnostic marker is retained privately but absent from structured events. Default malformed/pre-request/module/stderr/proxy/provider/error cases are not universally redacted or exhaustively tested. Historical logs are untouched. URL-secret workflows and real customer data remain blocked pending whole-scope privacy review; M0-B still mandatory before hosting.

### 11.2 Structured request/error/audit logging

ErrorReporter writes private daily JSONL with server-generated 32-hex request ID, time, fixed category and optional validated exception class. No input, URL, headers, body, exception message, file/line, arguments or password/code/session reference. Bootstrap uses generic warning exceptions, runtime zend.exception_ignore_args, generic unavailable responses and a reserved-memory fatal handler. Fatal output after headers/partial body cannot guarantee replacement of an already-sent response; no universal shutdown redaction claim. Structured sink failure has no raw-message fallback. Native logging is not disabled.

Existing structured request logger records a fixed account route, status and timing, not request path/query/input. Identity and organisation audits store fixed event/outcome and authorised internal IDs/time only, transactionally with state changes. Final issuer confirmation is labelled `invitation.confirm.known` to record owner attestation through an existing relationship; no free-text proof/customer message is logged. Organisation/link audit/history is not subject to the synthetic identity TTL sweeper.

## 12. Identity, tenant and minimal UI implementation

- Independent age-16+ registration, private email code plus password-setting-browser flow binding, verified unique email/immutable account/person; no tenant/invitation/horse/entitlement prerequisite. Unverified request cannot overwrite existing credentials. Contact shared email/name never auto-links.
- Login with approved Argon2id/local common-password policy, generic credential errors, source/subject/global throttling. Separate my/app native host-only secure sessions contain opaque hash-backed references; rotate native ID and CSRF on login/logout/credential changes. 60-minute idle/12-hour absolute/current status/auth-version checks; current-host versus global logout explicit. Admin/book reject ordinary identity routes.
- Scoped recovery and new-address verification challenges, attempt/expiry limits, current password/recent-auth checks, atomic email collision recheck, same immutable identity and all-session/challenge revocation. Reset does not auto-login. Old-address notices use fake private transport only. Consumed/revoked secret hashes cleared where not needed; no raw code in MariaDB/audit/URL.
- Draft organisation creation/first activity/owner grant atomic and retry-safe. Same-type activities allowed; no-location club supported. Explicit location creation changes no activity/subscription. Facilities are individual location-owned records; activity association reuses locations/facilities. Version checks reject stale rename. No commercial charge/publication/calendar/horse records.
- Version-1 owner/reader/location-manager capability snapshots, server-side current scope checks, explicit tenant IDs on writes including old tabs. Tenant list/projections filter authorised rows; contacts/staff/invitation internals are not exposed to site-scoped users. No role-label-only authorisation or wildcard future capabilities.
- Organisation invitation names one contact, recipient, optional role/site and issuer. Existing verified account gives explicit link and optional staff consent; no access until current authorised issuer confirmation. Expired/reissued/replayed/wrong-recipient/minor/conflicting claims fail closed. No automatic merge. Staff revocation/self-leave does not erase independent customer-link history. Owner removal/transfer/co-ownership and advanced delegation remain blocked/deferred.
- Synthetic `activity.enable` entitlement requires current capability AND scope AND time-valid nonrevoked entitlement. Only explicit guarded local CLI fixture grant, never a web-minting path; no provider/commercial subscription bypass. Expired entitlement preserves draft reads/records.
- Shared AccountPortal/forms use existing Country Estate components, exact Origin+CSRF, output escaping, labelled inputs, no password/code echo, per-form idempotency keys and record-specific error targets. Local/test loopback identity opt-in only; no production route enablement. Static marketing/canonical design-system and shared runtime assets unchanged.

### 12.1 Transaction/race correction

Independent workers reproduced MariaDB **1020** under existing snapshot isolation during simultaneous setup. Added at most three whole-transaction attempts for 1020/1205/1213, only before a synthetic delivery attempt; no server-isolation change, arbitrary driver retry, uncertain-commit replay or repeated nontransactional delivery. Sorted account locks precede session/tenant/children. Tenant-row locking serializes setup/claim/grant revocation; current authorisation and unique constraints are rechecked. A writer committed before revocation may finish; after revocation commits, further writes fail. This is the tested linearisation boundary, not cancellation of already completed actions. [MariaDB snapshot isolation reference](https://github.com/mariadb-corporation/mariadb-docs/blob/main/server/server-usage/storage-engines/innodb/innodb-system-variables.md).

A delivery file can be orphaned if later DB work fails; no committed challenge means no usable authority. No durable outbox/SMTP/exactly-once promise added. Persistent private throttle key, .example-only protected delivery and bounded source/global limits are configured locally. Anonymous GET does not run retention. Explicit maintain-identity CLI removes bounded synthetic ephemeral rows/files only (README cadence/limits); no scheduled system task was introduced. Sustained-use backlog/capacity and genuine retention policy remain prerequisites.

## 13. Schema application, isolation and recovery

Reviewed 0003/0004 before execution; see M2_SCHEMA_REVIEW.md §7. 0001/0002 bytes/checksums unchanged. Before additive dev migration, read-only baseline contained only migration history; protected DDL/history snapshot at `C:/Users/Stuart/AppData/Local/HorseLane/backups/m2-dev-before-20261216-094010.json`. Applied 0002–0004 using existing hl_dev_migrate on 127.0.0.1:3307. Test uses only TestTarget canonical path/hl_test/horselane_test. No demo migration/reset, new account/privilege or server default change.

Final separate metadata inspection: **24 tables in dev and test, all InnoDB**; all four migrations applied with matching checksums:

| Version | SHA256 |
|---|---|
| 0001_create_migration_history | 8da16470702860bcbda6f2848b28e5bdd56211a29326f9ff8643e9c20501adf2 |
| 0002_identity_foundation | be00813438d20c6f57067fe6fb6972f986ae83ea80ace3bf30137d361ffb4b80 |
| 0003_account_challenges | b3583f322314f3ba36dddf06486e86982f9c939659d4384cfd3c2a7e142f03e4 |
| 0004_organisation_foundation | 3128ca5145faf10891d0391e47a9e6b65558a36651d052a60fd38c334e25ab57 |

Final dev/test accounts, organisations and registration requests **zero** after own fixture cleanup. Reference template/facility-type seeds remain intentionally. Private runtime application configuration backed up before opt-in; dev credentials retain existing DML-only purpose. Key/delivery storage outside Git/public roots under existing protected ACL. No credentials/keys/runtime data published.

DDL can implicitly commit; no automatic destructive down/reset. Existing applying/failed status blocks rerun. Inspect partial objects/checksums with scoped migration credentials; use reviewed forward repair or separately approved restore, never edit applied migration hashes. Original baseline snapshot is not a full production DB/attachment restore rehearsal. Application rollback may disable identity/private opt-in while additive tables remain; reconcile native config hashes and use documented Apache-only recovery if system changes must be reversed. No automatic data destruction.

### 13.1 HTTPS fixture isolation

bin/verify-m2.php loads only guarded test configuration and refuses fixture POSTs unless each response identifies environment=test. A private helper snapshots exact application.php bytes/hash, selects guarded test credentials/private test key/delivery, and restores exact bytes in finally with concurrent-edit protection. Apache's locked session paths remain existing per-host native directories; fresh test cookies carry only test-DB identity references, and cleanup removes only recorded test IDs. This is database/configuration isolation, **not separate Apache processes/session folders**. Tests never obtain dev/demo/root credentials. Separate maintenance metadata/publication audit may read dev/scoped secrets without passing them to PHPUnit.

Final restoration independently verified environment=local and no pending test state. No browser owner session reused. Test-owned synthetic rows/messages removed, raw diagnostics retained. Native UI used an isolated review window, then restored page zoom and closed only that window; the original owner browser window remained open.

## 14. Executed verification — current local result

| Command/check | Actual result |
|---|---|
| `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit` | **79 tests / 435 assertions**, exit 0; real MariaDB 11.8.10, unit + integration. Includes independent-process registration/setup/claim/revocation/last-owner tests, recovery purpose/expiry/recent proof, identity reuse, scoped entitlement, structured native-fatal distinction and bounded maintenance/private transport. |
| `php -d xdebug.mode=off -d xdebug.log= bin/lint.php` | **82 PHP files**, passed, exit 0. |
| `php -d xdebug.mode=off -d xdebug.log= bin/verify-http.php --ca=<existing public CA>` | **235 passed / zero failed**, certificate/hostname validation enabled. |
| `php -d xdebug.mode=off -d xdebug.log= bin/verify-access-logs.php --ca=<CA> --logs=<private runtime logs>` | **12 sinks × 4 checks = 48**, all true; five HTTPS, five HTTP redirect, two deny-default. Expected status/new record/allowlisted shape/no path-query-sensitive-header marker. Access sinks only; retained error messages deliberately not certified redacted. |
| `php -d xdebug.mode=off -d xdebug.log= bin/verify-m2.php --config=<canonical test JSON> --ca=<CA> --delivery=<private test delivery> --logs=<private runtime logs>` inside exact snapshot/finally restore | **107 named checks all true**, exit 0. Registration/verification/separate host login, tenant/site/setup/idempotency, two-party link, scope/CSRF/Origin/escaping, revocation, recovery/email change and same ID, private fixed-flow secrets absent from new observed diagnostic tails, structured route events. No raw log tails copied into Git. |
| `composer validate --strict`, `composer check-platform-reqs`, `composer audit --locked` (process XDEBUG_MODE=off) | All exit 0; locked runtime requirements satisfied; no security advisories. No dependency/lock change. |
| `php -d xdebug.mode=off -d xdebug.log= bin/publish-assets.php --check` | Copies consistent; unchanged local branding/vendor/font assets and static marketing. |
| Metadata/config restoration/public file inventory | 24 InnoDB tables per dev/test; all checksums applied; no account/org/request fixtures; local config restored/no pending test state; only four existing public front controllers. |
| Browser/manual | Native Vivaldi registration form, labels/help, empty-submit 422/error alert+summary link, visible focused summary and readable 200% zoom observed. UIA focus reported window rather than accurate child: do not infer screen-reader focus/announcement from API. Exact viewport/offcanvas/full keyboard/device/assistive checks **not passed**. |

Failures encountered and corrected: sandbox-only attempts could not access private helper/test config and correctly failed before DB work; rerun with authorised execution access passed. First race tests exposed real 1020, now fixed/retested. Initial new invitation test exceeded the deliberately shared subject issuance budget; advanced injected clock/re-authenticated rather than weakening runtime limits. Added email-race tests also prompted explicit safe handling of SQL duplicate-key races, and capability-only listing tests removed role-label-only visibility. Worker failure reporting now emits only fixed stage/class, no SQL/input. A no-op patch failed without editing. A non-existing optional config/workflow filename lookup failed; actual paths used. Initial ordinary Apache service restart denied, corrected through approved Apache-only elevated control. None is counted as a pass. There is no hidden claim of universal error-log privacy, broad multiuser web load capacity, native recovery fault injection or hosted checks.

## 15. Acceptance assessment and outstanding requirements

| Criterion | Evidence/disposition |
|---|---|
| M2-AC-01 Single identity | Automated domain/HTTPS evidence: standalone identity; same my/app ID, owner in own organisation plus optional staff/contact elsewhere, separate cookies and current/global revocation. No duplicate role accounts/admin authority. |
| M2-AC-02 Authentication lifecycle | Implemented and automated lifecycle/expiry/rate/negative checks. No real mail, support recovery or production/admin MFA. Independent-process registration consumption tested; two competing verified-email changes produce one unique winning login. Two simultaneous Apache/PHP Argon2 logins also passed; broad load/capacity is unverified. Simultaneous challenge issuance also passed in the final follow-up (§17). |
| M2-AC-03 Controlled links | Automated consent-before-confirmation, shared email/no auto-link, wrong claimant/expired/reissued/replayed/minor/current-issuer denial and single confirmation race. Current-link pointer prevents service conflict. Full disputed identity/guardian adjudication deferred by decision; no unsafe fallback. |
| M2-AC-04 Tenant/capabilities | Automated tenant/site/resource denial, current issuer and account/session checks, snapshot capability enforcement, existing-session revocation and write-versus-revoke race. No unused job/export/download endpoints invented. Anonymous GET and unsupported-method cases now cover all 13 account pages on both my/app; explicit grant-expiry and role-label-only read denial also pass. An exhaustive authenticated action/resource mutation matrix remains further coverage, **not passed by implication**. |
| M2-AC-05 Minimal onboarding | Automated premises-free club, resumed draft reads, retry/race-safe individual facilities, duplicate-type activities, second site independent and shared association; no subscription charge/publication. |
| M2-AC-06 Entitlements | Positive/negative permission+entitlement and exact expiry tested; draft retained. Synthetic CLI is local-only/scoped; no web mint. Explicit entitlement revocation was also tested and denied while retaining draft reads. |
| M2-AC-07 Privilege/last owner | Ordinary admin denied, tampered owner invitation denied, concurrent owner-removal attempts rejected; no transfer/MFA/support bypass. |
| M2-AC-08 DB/recovery | Applied immutable reviewed explicit-InnoDB migrations/constraints/test target guards, single-effect races and existing runner failure/checksum/recovery tests. Contact canonical authority is FK pointer, not email inference. Full production backup/attachment restore belongs to M0-B; no destructive recovery rehearsal claimed. |
| M2-AC-09 Privacy/logging | Limited F49 package applied; 48 access-log checks and 107 fixed-flow HTTPS checks plus structured fatal/audit tests. **Partial only**: native raw diagnostics retained, whole-stack/malformed/provider leakage not cleared. URL secrets and genuine data remain blocked. |
| M2-AC-10 UI/accessibility | Shared visual system and limited native/DOM evidence; **partial only**. Exact mobile/tablet widths, full keyboard/offcanvas focus, screen-reader announcements and wider browser/device coverage remain. No WCAG certification or owner M2 visual acceptance. |
| M2-AC-11 Regression/CI | Local automated suite/lint/assets/dependencies/235 HTTPS pass. Final current-branch remote CI recorded after actual execution below. No hosted compatibility inferred. |
| M2-AC-12 Scope/evidence | Active docs/register updated, migration/system recovery documented, synthetic only; original M0/M1 reports preserved. M2 owner acceptance remains open; no main/M3/hosting authority. |

These are review results, not a claim every approved acceptance check is complete. Outstanding automated scenarios above are concrete follow-up requirements within authorised M2. Wider native/assistive verification requires supported browser/device/screen-reader execution and owner visual review where appropriate; no routine implementation approval is needed. Current build is suitable for local synthetic review only, with no real passwords/data/real-email workflows. Do not clear gates or start M3 based solely on CI.

### 15.1 Local visual walkthrough

1. Open https://my.horselane.test/index.php/account/register for independent synthetic signup; no tenant choice. Use .example email and fictional password only; retrieve code from protected runtime/dev/delivery artefact as owner. Verify in the same browser, then sign in.
2. Personal home explains optional organisations and future horse management. Separate https://app.horselane.test/index.php/account/login uses the same verified email/account with a separate host session.
3. https://app.horselane.test/index.php/account/organisations creates a draft club/yard/venue, optional locations and individual facilities. Drafts do not activate commercial operations. Contact invite/claim uses fixed code, explicit claimant consent and owner confirmation; no mail actually sent.
4. Canonical visual reference remains https://app.horselane.test/index.php/design-system. Static marketing, admin and book representative M1 shells retain approved branding; actual ordinary admin/book identity access is denied.

No fixture accounts remain after verification; no demonstration password or code is published here. Do not ask the owner to disable TLS/Origin/cookie/CSRF checks or expose the private mailbox for convenience.

## 16. Final publication review

The private file/secret audit inspected **42 candidate paths (22 modified, 20 new)**, zero actual scoped credential matches, no private/runtime/key/token findings, and all 11 pinned vendored asset hashes unchanged. This separate owner maintenance audit does not expose dev/demo credentials to tests. Original branding ZIP and local config pointers remain ignored; no private key, synthetic mailbox, runtime log/session/cache, dump, backup or unrelated project content included. M0_REVIEW/M1_REVIEW and Composer/public/assets tracked diffs remain empty; original M0 review SHA256 unchanged. Main/origin/main remain fb826adaa07d07d9f4564ff5c9b84d0417e7d133. Git whitespace check passed. No new dependency/framework/hosting step.

Final expanded HTTPS run: **107 checks true**, including anonymous and DELETE-method checks on all 13 account pages per my/app, ordinary admin/book account denial and two simultaneous native-web Argon2 sign-ins. TLS/Origin/CSRF/session protections retained, test-only fixture target and exact private configuration restoration succeeded. This is two-request functionality evidence, not shared-host load/capacity certification. Guarded maintain-identity CLI also executed successfully against test only after its integration test. Latest complete PHPUnit **79/435** and **82-file lint** pass; no changed application behaviour is left on an older test total.

Actual publication and exact-head GitHub Actions results follow only after execution. M2 remains submitted for review with the explicit acceptance gaps in §15; no formal acceptance, main merge, M3 or deployment implied.

## 17. Executed branch CI and final acceptance-test closure

Implementation commit **17ad7dea38f2045217ed7a8f64a0cd9f00f69d2b** was pushed only to codex/m2-identity under F48. [Foundation checks run 49774325712](https://github.com/stuartclennett/HorseLane/actions/runs/49774325712) completed **successfully** on that exact commit. Both MariaDB **11.8.9** and **11.8.10** jobs passed: **78 tests / 427 assertions**, **82-file lint**, asset consistency, Composer strict/platform/advisory checks and isolated provisioning/credential cleanup. These are actual filtered aggregate run results; no raw container/credential logs copied into Git. Main untouched; no deployment job.

The final test-only follow-up closes the remaining simultaneous issuance scenario using two independent guarded PHP/PDO workers and in-memory synthetic deliveries: both may issue, but only the newest matching browser-flow/code can activate, leaving exactly one account. No plaintext challenge appears in command arguments, audit or test output. This extends the already tested single-consumer, competing email-change, setup and claim races. It changes no application/schema/system configuration; the existing 107 HTTPS/48 access-log/235 boundary results remain applicable. Final follow-up suite/CI results are recorded below after execution, not assumed from the earlier run.

Superseding §15 M2-AC-02's earlier remaining-issuance note: simultaneous issuance is now executed/passing. Broad web load, malformed/native/provider logging privacy, exhaustive mutation combinations, exact viewport/assistive/full keyboard/offcanvas and wider-device checks remain explicit limitations, not hidden passes. The extra mutation combinations are continuing coverage work; every implemented account page has anonymous and unsupported-method gate evidence, and shared command boundaries have tenant/location/capability negative tests. M2 formal acceptance remains an owner decision; no main/M3/hosting authority is inferred from a passing branch.

Final local follow-up: `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit` **79 tests / 435 assertions passed**, exit 0; `bin/lint.php` **82 files passed**. Reviewed three follow-up paths (two test files and this report), zero credential/key/runtime findings, eleven vendor hashes unchanged. Subsequent follow-up publication is F48-authorised; its exact-head CI is verified before the final owner report. No unexecuted check is marked passed.

Final test follow-up **6aee6c6fbe1869cd1bfa7e9c5080dbab2e515618** passed [Foundation checks run 49774981437](https://github.com/stuartclennett/HorseLane/actions/runs/49774981437) on both MariaDB **11.8.9/11.8.10**: **79 tests / 435 assertions**, **82-file lint**, assets, strict dependency/platform/advisory checks and credential/container cleanup. Exact head/run status and filtered aggregate logs were read after completion. Final local trusted-HTTPS registration page returns 200/environment=local; no pending web-test state and test account/org/request counts zero. Main/origin/main remain fb826adaa07d07d9f4564ff5c9b84d0417e7d133. This evidence-only publication changes no code/schema/configuration; its own CI is checked before the final report. No M2 acceptance/main merge/deployment/M3.
