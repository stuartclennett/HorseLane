# HorseLane — M2 implementation evidence

**Date:** 16 December 2026  
**Status:** Local M2 in progress, **incomplete and not accepted**. §§1–6 preserve the initial checkpoint; §§7 onward record subsequent standing-authority work. No hosted deployment or later milestone.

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
