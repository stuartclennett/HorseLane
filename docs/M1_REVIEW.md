# HorseLane — M1 implementation and acceptance review

**Date:** 15 December 2026.  
**Status (16 December 2026): M1 formally accepted by the owner**, including the HorseLane branding integration and visual design (F41; §16). Documented browser/accessibility requirements carry forward as outstanding tests, not passing results. The owner authorised branding/docs commit/push and main merge/push only after successful automated checks and no unresolved conflicts; actual CI evidence is recorded below as executed. No hosted deployment or M2 is authorised. M0-B remains open and mandatory before hosting. Earlier sections retain their checkpoint evidence and are superseded where the later owner decision explicitly changes a gate.

## 1. Authority, scope and evidence vocabulary

**M1-001 — Confirmed owner authority.** The owner explicitly accepted M0-A and authorised M1 following M0_ENVIRONMENT.md §6. This supersedes the previous implementation hold, not the remaining product/security gates. The owner subsequently replied **“Continue with this direction for the four fictional portal shells”** after receiving the design-system URL. DECISIONS.md F31–F32 records these separate decisions. Scope comes from the owner's M1 instruction, AGENTS.md, HORSELANE_SPEC.md §16, DEVELOPMENT_ROADMAP.md §9, historical M0_REVIEW.md §8 and TESTING.md §§9–11.

**M1-002 — Evidence distinction.** Verified below means commands or browser observations actually executed by Codex. Owner-reported hosted PHP 8.5.13 availability/MariaDB 11.8.9 is not independent hosted verification. Implemented CI configuration is not a passing remote run. Engineering defaults are labelled separately from confirmed product requirements. Synthetic UI examples do not approve prices, workflow policies, authority, subscriptions, identity links or commercial terms.

**M1-003 — Repository and change boundary.** Work remains in `D:\OneDrive\Websites\HorseLane`, using the physical Windows environment. Existing documentation changes and M0_RESPONSE.md were preserved. No commit, push, deployment, branch/worktree switch, global Apache/hosts/service/account/trust change, MySQL-3306 change, real email/payment or customer data was introduced. Existing filenames remain unchanged. Base HEAD observed during review: `28fb894af8ebad472c42ba83ab5a7fb986564a7d`; M1 changes are working-tree changes, so that commit is not an identifier for the uncommitted implementation.

Original M0_REVIEW.md remains unchanged. Independently checked SHA-256:

```text
1814BF49097C96051ACF2A3FE12CB0849B5E8BDA4567D5D4650658F8DEBD186F
```

## 2. Delivered foundation and implementation decisions

| ID | Deliverable | Actual implementation and boundary |
|---|---|---|
| M1-004 | Minimal modular structure | `src/Core`, `Http`, `Security`, `Support`, `View`, `Database`; `bootstrap/web.php`; shared templates/components; four minimal public front controllers. Composer PSR-4 `HorseLane\\` → `src/`. No speculative business modules, framework, ORM, container or generic workflow engine. |
| M1-005 | Configuration | Non-secret fail-closed defaults in config/app.php. Explicit external HORSELANE_CONFIG or ignored local PHP pointer to protected external configuration. `.env.example` is documentation, not an automatic dotenv loader. Production cannot enable reference/previews. Absolute runtime root outside the checkout; missing/unusable private config/storage fails closed. Normal M1 pages load no DB credential. |
| M1-006 | Request handling | Fixed entry surface, exact trusted host/surface matching, native HTTPS/peer fields, explicit method/path router, GET/HEAD handling, 404/405 distinction, fixed redirects. No trust in X-Forwarded-Host/Proto or request-supplied tenant/role. Explicit `/index.php/...` PATH_INFO routing avoids a global rewrite change. |
| M1-007 | Validation and output | Server validation for scalar facility name/period/note, bounds and retained escaped values. Central UTF-8 HTML escaping with invalid-byte substitution. Shared field/status/icon components and validated template names. Templates access presentation data rather than DB connections. |
| M1-008 | CSRF/session primitives | Native host-only `__Host-hl-<surface>` Secure/HttpOnly/Path=/SameSite=Lax cookies; strict mode, cookies-only, no transparent URL IDs; private surface-specific session folders. Random session token, constant-time comparison, expiry and exact same-origin check when Origin exists. Only the reference form starts a session; previews do not fabricate identity or admin privilege. |
| M1-009 | Errors/logging/bounds | Generic errors with random request ID and no stack/SQL/path details; bootstrap failure returns generic 503. PHP warnings are converted to exceptions at the web boundary. Structured private request log uses fixed route/method/surface/status/timing/exception-class fields, no raw URL/query/body/header/IP/exception message. Body limit and atomic private-file demonstration rate limit. Existing server access logs are a separate concern (§8). |
| M1-010 | Security headers | No-store/private application responses; nosniff, no-referrer, anti-framing, restricted permissions and CSP with default-src none, explicit self scripts/styles/fonts, no inline scripts, no remote CDN, no framing/objects/base. No HSTS rollout or proxy trust change was silently added. |
| M1-011 | Country Estate library | Shared semantic forest/sage/gold/ivory/charcoal tokens, Inter/Lora typography, reusable navigation, fields, actions, statuses, cards, tables and feedback. Local Bootstrap 5.3.9, Bootstrap Icons 1.13.1 and Latin variable fonts, with licences/source/hash manifest. No frontend build or runtime external requests. |
| M1-012 | Design reference first | Typography/palette; primary/secondary/destructive/disabled actions; selection controls; real server validation/CSRF/PRG example; table/caption/scroll container; cards/placeholders; empty/loading/success/error/pending/history/access-denied/session-expired/entitlement states; modal, dropdown, toast, mobile offcanvas, skip link and keyboard focus styles. All examples fictional. Owner direction approval preceded the four portal shells. |
| M1-013 | Four representative portals | One shared preview layout and one fictional partial per personal/organisation/admin/public-booking surface. Personal history/free access, organisation/location context, restricted operator context, guest-first/whole-facility hire examples. No authentication, onboarding, database-backed permissions, bookings, forms collecting guest identities or business writes. |
| M1-014 | Static marketing | `public/marketing/index.html` plus self-contained checked-in assets; deployable independently without PHP, Composer, application source/config, sessions, private storage or operational credentials. Existing Apache marketing PHP denial remains. No hosted deployment was performed. |
| M1-015 | Database infrastructure | Scoped PDO connections, native prepares, disabled multi-statements, utf8mb4, UTC connection time and actual MariaDB identity check. CLI migration runner with explicit environment/private config, immutable checksums, status and per-database named lock. Only explicit-InnoDB schema_migrations persists; no business schema. See §5. |
| M1-016 | Tests and CI | Compatible locked PHPUnit, unit/security and real MariaDB integration suites, PHP lint, asset-copy check, Composer validation/platform/advisory checks, local HTTPS acceptance probe, GitHub Actions MariaDB patch matrix. No local Docker requirement. Actual remote CI remains outstanding (§7). |

**M1-017 — Engineering choices within approved scope (F33–F34).** PHP ^8.5 matches verified runtime; PHPUnit 13.5.2 was installed/locked and executed. There are no third-party production PHP library dependencies. Composer resolved 27 development packages. The synthetic form uses a 16 KiB request bound, 30 POSTs/minute per surface/peer and a 60-minute CSRF lifetime. These are reviewable demonstration defaults, not approved authentication/booking abuse policy, session timeout or commercial hire periods. Detailed authentication/MFA/enrolment/recovery/session-expiry policy remains open for its milestone (F12/F16).

**M1-018 — Portability.** MariaDB/PDO, standard PHP CLI/filesystem/session primitives, server-rendered Bootstrap/vanilla JS and explicit routing require no additional mandatory shared-host service. Database host/port remains configurable for dev/demo and future hosting. The test endpoint is intentionally stricter and must be reviewed rather than silently repointed. File storage/provider interfaces are not prematurely generated when no workflow uses them. No mail/payment/outbox/job integration exists or is claimed. Future RDS for MariaDB remains the target, subject to actual migration-time availability/verification.

## 3. Local URLs for review

| Surface | URL |
|---|---|
| Design-system reference | https://app.horselane.test/index.php/design-system |
| Personal fictional shell | https://my.horselane.test/index.php/preview |
| Organisation fictional shell | https://app.horselane.test/index.php/preview |
| Internal administration fictional shell | https://admin.horselane.test/index.php/preview |
| Public booking fictional shell | https://book.horselane.test/index.php/preview |
| Independent static marketing | https://horselane.test/ |

Reference/previews require local/test environment, explicit development enablement and a loopback peer. Unit tests reject them for production and non-loopback peers. Reference exists only on app. `/index.php/protected` denies access on all four application surfaces. The provisional local book hostname is not approval of a production public hostname. Root URLs redirect to the local reference/preview; production has no implemented home/authentication flow.

## 4. Acceptance criteria — actual disposition

Original IDs are retained from historical M0_REVIEW.md §8; “MySQL” in M1-AC-06 is superseded by the confirmed MariaDB decision without editing the historical review.

| Criterion | Result | Executed evidence and practical limit |
|---|---|---|
| M1-AC-01 Reproducible checkout/configuration | **Pass, local source-copy method** | Created a separate temporary clean source tree from Git-visible files, excluding vendor/ignored local pointers; composer install from lock installed all 27 packages successfully. Fresh external non-secret configuration/private runtime directories rendered reference and all four correct portal titles with no DB credential. Asset-copy check passed. README documents setup. No remote clone/commit of the uncommitted milestone was claimed. |
| M1-AC-02 Host/protected-route/error rejection | **Pass, M1 foundation** | Unit malformed/unknown/mismatched-host and insecure request rejection; protected route always denies, including fabricated tenant/role input and admin. Actual Apache unknown Host rejected on all five HTTPS names; four protected routes 403, missing routes 404, wrong methods 405; safe HTTP errors expose no trace/path/password. Product permission workflows do not exist yet. |
| M1-AC-03 Validation/escaping/CSRF | **Pass at unit and actual HTTP layers; browser follow-up remains** | Missing token 403, sibling Origin even with valid token 403, token expiry/type/mismatch rejection, scalar/length/period validation, actual invalid POST 422 with escaped retained script-like text, valid POST 303 and one-time success GET; no business write. In-app browser POSTs returned 403 (§7); end-user browser/error-focus flow is not marked verified. |
| M1-AC-04 Non-public files | **Pass on current configured roots** | 60 actual negative requests: 12 private/source/dependency/config/migration/test/CLI/hidden/Wamp-alias paths across five hosts, all 403/404. Marketing PHP denied. No document-root/global configuration changes were needed. Existing M0 traversal/root evidence remains relevant; hosted filesystem/process isolation remains M0-B. |
| M1-AC-05 Responsive/accessibility/reference | **Partial — remains open for final acceptance** | Reference plus four portals measured at all five specified widths without page-level overflow; reference table scroll is contained, mobile navigation appears at smaller breakpoints; keyboard visible focus and modal/offcanvas trapping/restoration observed. Reference text contrast measurement checked 162 rendered text nodes with no failures after decorative exclusions; sample control/status pairs §6. Owner accepted direction. Native-browser POST/error focus, 200% zoom/text enlargement, real phones/other engines, full focus/contrast states and assistive technology are not verified. Screenshot/compositor and browser POST limitations are explicit (§7). No WCAG certification claim. |
| M1-AC-06 Real MariaDB migration/tenant fixture | **Pass on local MariaDB 11.8.10** | InnoDB history; repeat run no-op; altered checksum rejected; failed partial DDL retained/blocked then test-only fixture cleanup; two independent PDO connections prove migration lock exclusion. Composite organisation/parent FK rejects cross-tenant fixture; transaction rollback verified. No business schema or full product authorisation claim. MariaDB 11.8.9 CI/hosting not run. |
| M1-AC-07 Safe target/no external effects | **Pass, configured credential boundary** | Canonical test-config path checked before opening, strict test endpoint/schema/account guard, dev/alternate targets rejected before connection. Real test account denied USE/SELECT/CREATE in both dev/demo. No mail/payment adapter, customer data or live provider call exists. DB grants, not UI labels, enforce schema scope. This does not sandbox malicious developer code running as the owner; M0 LocalSystem/owner limitation persists. |
| M1-AC-08 Independent marketing | **Pass locally** | Static HTML/assets respond through independent marketing root; no PHP bootstrap, session cookie, application credential or DB call. PHP request denied. Same assets install/check in clean source copy. Actual independent hosted deployment is neither authorised nor tested. |

M1 local implementation is ready for owner review, but this report does **not** mark all acceptance criteria unconditionally closed. M1-AC-05 and the unresolved in-app browser result require follow-up evidence; remote CI is another unexecuted check, not an invented pass.

## 5. MariaDB, migrations and recovery

**M1-019 — Verified endpoint and persistent state.** Actual scoped read-only audit reported 11.8.10-MariaDB in all three environments at the configured MariaDB service. Development and test contain only schema_migrations; demo contains no tables. No account/contact/organisation/horse/finance/booking table was created. No test fixture table remained after the integration run. M0-A's original zero-table state is historical, before the authorised infrastructure migration.

**M1-020 — Credential boundary.** Existing approved external dev/demo runtime and migration credentials remain separate. CLI requires explicit purpose/environment and file. Automated tests load only the test JSON through HORSELANE_TEST_CONFIG or ignored test pointer, then canonical path and exact 127.0.0.1:3307/horselane_test/hl_test/environment=test checks; no application config or dev/demo/root fallback. Real MariaDB privileges reject cross-schema actions. Private credentials, keys, effective application configuration, session files and logs remain outside Git/OneDrive/public roots. Ignored pointers contain no DB password. Git check-ignore confirmed both pointers and vendor exclusion.

**M1-021 — Migration behaviour.** database/migrations/0001_create_migration_history.php explicitly defines ENGINE=InnoDB, utf8mb4, checksum/version/status/timestamps and allowed status constraint. Version/checksum validation rejects edits/unknown applied versions; advisory lock prevents parallel migration runners. Runtime users are not used for DDL. The development command applied 0001; final rerun returned an empty applied list. InnoDB is explicit rather than inferred from the server default. Migration validation is a development guard, not a general untrusted-SQL parser; future migrations still require review and real database tests.

**M1-022 — Non-transactional DDL recovery.** MariaDB DDL can implicitly commit. Runner records applying/applied/failed, refuses incomplete/failed auto-rerun and offers no destructive down/reset. The integration test deliberately created a partial table before invalid SQL, verified failed status and refusal, then removed its own test fixture/history row in finally. A killed process can leave partial objects or fixture tables; inspect state and perform reviewed test-only cleanup, never silently broad-drop schemas. Applied migration files/checksums are immutable. Future risky migrations require private backups, tested restore, compatible application rollback or reviewed forward repair; do not rewrite history to disguise failure. No production restore or destructive dev/demo recovery was performed.

**M1-023 — Existing operational recovery retained.** M0_ENVIRONMENT.md §8 identifies protected configuration backups/manifests and private RECOVERY.md. M1 did not alter those system configurations or certificates. Local leaf renewal before 15 March 2027 and CA expiry on 15 December 2027 still need operational attention. Source rollback is a compatible tested revision plus asset consistency; no M2 data or business migration needs reversing. Hosted restore/deployment remains M0-B.

## 6. Executed checks and results

Commands below ran in the repository unless explicitly described as clean temporary source. Process-only Xdebug settings avoid Wamp's inaccessible configured Xdebug log without altering global PHP configuration. Elevated tool execution here grants access to the already approved private local configuration/services, not a new system change.

| ID | Exact command / procedure | Actual result |
|---|---|---|
| M1-T01 | `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit` | **33 tests, 112 assertions; exit 0**, no warnings/risk/deprecation failures. Unit: 27 tests/93 assertions; Integration: 6 tests/19 assertions, real local MariaDB. |
| M1-T02 | `php -d xdebug.mode=off -d xdebug.log= bin/lint.php` | **49 owned PHP files passed; exit 0**. Source/bootstrap/config/views/controllers/migrations/tests/CLI; vendor and machine-specific ignored local pointers excluded. Last small decorative error-template change also linted directly successfully. |
| M1-T03 | `php -d xdebug.mode=off -d xdebug.log= bin/verify-http.php --ca=C:/Users/Stuart/AppData/Local/HorseLane/pki/local-ca-public.pem` | **145 passed, zero failures; exit 0**. Five fixed HTTPS names resolve explicitly to loopback; peer and hostname validation enabled. Cookies stay in memory; no session IDs/CSRF tokens printed. Includes content-title assertions, secure cookie, validation/CSRF/PRG, HEAD, bounds, errors/private files/unknown hosts and local assets. |
| M1-T04 | `php -d xdebug.mode=off bin/publish-assets.php --check` | **Pass** for all five checked-in public asset copies. Separate SHA-256 comparison of all 11 vendor/font/licence manifest entries returned true. |
| M1-T05 | `composer validate --strict` | **Valid; exit 0**. |
| M1-T06 | `composer check-platform-reqs` | **All success; exit 0**, PHP 8.5.13 and every required runtime/PHPUnit extension listed by Composer. Initial Wamp Xdebug log warning is not a failed platform requirement; later process-only XDEBUG_MODE=off used where appropriate. |
| M1-T07 | `composer audit --locked` with process-only XDEBUG_MODE=off | **No security vulnerability advisories found; exit 0**, at execution time. This audits Composer packages, not vendored Bootstrap/fonts; snapshots have source/licence/hash review rather than a fictitious Composer advisory result. |
| M1-T08 | `composer install --no-interaction --prefer-dist --no-progress` in clean temporary source | **27 installs from lock, autoload generated; exit 0**. Both local config pointers absent. Fresh external synthetic config/request smoke returned correct reference and four portal titles without database credentials; repeated semantic smoke after renderer fix passed all five. After refreshing the final source, asset-copy check and `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit --testsuite Unit` also passed there (27 tests/93 assertions). |
| M1-T09 | `php -d xdebug.mode=off -d xdebug.log= bin/migrate.php --environment=dev --config=C:/Users/Stuart/AppData/Local/HorseLane/secrets/dev/migration.json` | Initial 0001 applied; final rerun **result []**, exit 0. File argument is private scoped config, not a password argument. No demo migration executed. |
| M1-T10 | Scoped read-only PHP audit using external dev/test/demo config, plus private JSONL scan | Dev/test only schema_migrations, demo empty, server MariaDB 11.8.10. Application JSONL contains neither synthetic query/input markers nor `_csrf`; no raw log contents/secrets printed. This is separate from Apache logging (§8). |
| M1-T11 | `php -d xdebug.mode=off bin/ci-database.php` outside GitHub Actions | **Expected exit 1**, explicit refusal; no local provisioning attempted. |
| M1-T12 | `git diff --check`; `git check-ignore config/local.php config/test.local.php vendor/autoload.php`; SHA-256 historical review check | Diff whitespace check passed; ignored files confirmed; historical review hash matches §1. No secret/private-key/mail/shell-eval call found by targeted owned-source scan; this is not a full independent security audit. |
| M1-T13 | Actual browser read-only DOM/computed-style and keyboard/component actions | Responsive results below; 162 rendered reference text nodes checked with no contrast failures under the measured states/exclusions; Inter/Lora reported available; mobile sidebar closes/returns focus; modal traps/restores focus after transition; Tab gives visible solid focus; toast appears; observed warning/error console entries empty. Browser POST caveat remains (§7). |

### 6.1 Responsive measurements

The reference and each portal were loaded in the actual in-app browser at 320/390/768/1024/1440 CSS-pixel overrides, height 900 for the width sweep. All **25 page/width combinations** reported document scroll width no greater than innerWidth. On the reference, measured document widths were 305/375/753/1009/1425 respectively (scrollbar consumes 15px); menu visible at 320/390/768 and hidden at 1024/1440. Portal headings and navigation were present after the renderer correction: four links on personal/organisation/public, three on admin. Necessary tables scroll within their container. A public preview mobile navigation check at 390×844 closed the offcanvas after a section link and returned focus to Open navigation. Temporary viewport overrides were reset.

These are DOM/layout measurements, not certification of physical devices, all landscape orientations or 200% zoom. The browser screenshot limitations in §7 prevent overstating full pixel inspection.

### 6.2 Contrast and keyboard evidence

A read-only computed-style measurement walked rendered direct-text nodes, used their inherited solid background and WCAG luminance calculation, applied normal/large-text thresholds, and excluded disabled/decorative/aria-hidden content. Final reference result: **162 checked, zero failures**. It is a focused check, not axe, a complete state/compositing audit or assistive-technology certification.

Selected actual theme pairs, independently calculated:

| Pair | Ratio |
|---|---|
| Forest #244C3C / white | 9.66:1 |
| Charcoal #292E2B / ivory #F5F3ED | 12.45:1 |
| Muted #55645B / white | 6.25:1 |
| Control boundary #6A796D / white | 4.60:1 |
| Danger #9F2727 / #FCEEEE | 6.66:1 |
| Warning #8B541C / #FFF3E2 | 5.67:1 |
| Success #166534 / #EDF5EE | 6.42:1 |
| Information #255C85 / #ECF3F8 | 6.36:1 |

Sage/gold are accents, not essential low-contrast body text. Gold wordmark punctuation is decorative/aria-hidden. Link RGB variables were explicitly themed so Bootstrap does not retain primary-blue links. Status text/icons convey meaning beyond colour. Modal Tab stayed inside the dialog; after closing and transition completion, focus returned to its trigger. Tab navigation produced a visible solid outline. Offcanvas focus return was separately observed. Screen-reader announcement of server errors and complete 200% zoom/touch/keyboard traversal still need manual evidence.

## 7. Failures, corrections and outstanding verification

| ID | Observation | Resolution / remaining status |
|---|---|---|
| M1-024 | Initial dependency/asset requests hit restricted-network/timeouts. | Approved out-of-sandbox Composer/download execution succeeded; PHP curl used verified TLS. No certificate bypass or mandatory new infrastructure. |
| M1-025 | Legacy PDO::MYSQL_ATTR_MULTI_STATEMENTS emitted a PHP 8.5 deprecation; integration command therefore failed its deprecation gate despite functional assertions. | Changed to Pdo\\Mysql::ATTR_MULTI_STATEMENTS. Final full suite passes without deprecations. |
| M1-026 | Sandbox-only suite could not resolve/read protected test configuration, producing two suite setup errors affecting six integration cases. | Re-executed with authorised access to the existing private test file/service; no relaxed target check, root fallback or skipped integration. Final 33/112 pass. |
| M1-027 | Initial HTTP probe expected default-src self and failed four CSP assertions. | Application already used stricter default-src none with explicit self directives. Corrected probe expectation; did not weaken CSP. Final 145 checks pass. |
| M1-028 | Browser showed blank portal header/navigation because Renderer’s internal `$data` conflicted with the view variable extracted using EXTR_SKIP. | Renamed internal parameter, added semantic title/context assertions to unit and actual HTTP probes, and verified all four populated layouts across all five widths. Warnings now become safe web-boundary exceptions rather than silent partial output. |
| M1-029 | Reference links inherited Bootstrap RGB blue; portal mobile anchors originally closed only reference sidebar. | Set explicit link RGB tokens and share `.hl-sidebar` close behaviour. Republished/checked all public assets; browser observed forest link colour and public mobile close/focus return. |
| M1-030 | In-app browser form submissions returned 403 even after fresh GET, while the actual verified HTTPS curl cookie/token sequence succeeds through 403/422/303/200 expected states. | **Unresolved end-user-browser evidence. Cause not established.** No cookie, Origin, CSRF or TLS protection was weakened. Native Vivaldi verification was attempted but automation could not bind its minimised window through the exposed API; no security settings were changed. Reproduce in the owner's native browser before closing form usability/error-focus acceptance. If reproducible there, investigate private session persistence/Origin handling using non-secret diagnostics and fix within M1. |
| M1-031 | In-app screenshots showed cropped/black compositor areas at overridden sizes, despite coherent DOM width/layout measurements. | **Visual-inspection limitation remains.** Do not treat those captures as proof of full desktop/mobile pixel correctness. Owner's design-direction acceptance stands separately. Native/browser/device visual review remains appropriate. |
| M1-032 | Modal focus read immediately after hide could precede transition completion; Playwright Escape did not close in one adapter attempt. | Native browser-control Escape closed it; separately confirmed final trigger focus after transition. Mobile nav/Tab focus observed. Full native keyboard sweep remains part of manual follow-up; no arbitrary sleeps/security bypass added to application. |
| M1-033 | No actual 200% zoom/text enlargement, screen reader, real iOS/Android device, Safari/Firefox or comprehensive hover/focus/disabled contrast sweep. | **Outstanding M1-AC-05 verification**, not silently passed. WCAG 2.2 AA remains the target. |
| M1-034 | GitHub workflow added but no authorised push/run performed. | **Remote CI unexecuted.** Need actual service image pulls, Linux/PHP setup, grants, matrix suites and advisory results. No GitHub run link/result invented. No deployment job exists. |
| M1-035 | Local tests use 11.8.10; intended hosting 11.8.9 remains owner-reported. | Matrix defines both patches but neither remote matrix nor hosted runtime was tested here. Actual hosted compatibility and all deployment/scheduler/restore/isolation evidence remain M0-B. |

## 8. Security concerns and proposed Apache logging change

**M1-036 — Confirmed existing server-log concern (F35).** Read-only inspection of the protected HorseLane vhost include found five CustomLog directives using `common`. Apache's common LogFormat contains `%r`, recording the request URL including query strings. Those logs remain in protected private runtime storage, but the redacted PHP JSONL logger does not redact Apache/proxy logs. Synthetic query markers sent by the acceptance probe are not real secrets; no real account/guest/recovery token exists in M1, and CSRF is posted in the body. Do not extrapolate this to safe secret-bearing URLs in M2 or later.

**M1-037 — Proposed, not applied; separate system approval required.** Before adding secret-bearing links, use the following small coordinated five-vhost change, preserving all existing listener/root/TLS/ACL/account settings:

```apache
# Proposed at server/include level; deliberately excludes URL/path/query,
# IP, user identifier, Referer, Cookie and other request headers.
LogFormat "%t %m %>s %b" horselane_safe

# In each of the five existing HorseLane CustomLog directives,
# retain its existing protected logfile path and change only:
#   common
# to:
#   horselane_safe
```

Keep PHP's safe request-ID/route/status log for application correlation. This proposal reduces Apache diagnostics; confirm that tradeoff in the system review. Review error/proxy/provider logging too; changing access format alone is not complete token-redaction proof. Private retention/access policy remains a separate future decision; no destructive automatic log deletion is introduced.

Proposed execution/recovery package: obtain explicit owner approval; back up the current protected vhost include with path/hash manifest in the existing external backup root; compare current content/hashes before editing; add the named format and change only the five HorseLane format arguments; run Apache `httpd.exe -t`; use the approved controlled service restart; repeat existing root/TLS/host/session/HTTP checks and a synthetic marker check proving the new server access records omit path/query/header content. Keep unrelated localhost/global logging unchanged. If verification fails, restore only this backed-up include after a hash/merge check, syntax-check and restart; never overwrite unrelated later configuration or remove databases/accounts. Existing M0 backup/recovery remains intact. **No part of this system configuration package has been applied by M1.**

**M1-038 — Preserved security limitations/gates.** Apache/DB services still run as LocalSystem; owner/administrator/SYSTEM can access private resources. The design does not claim adversarial OS isolation from those identities. Runtime/migration/test SQL credentials are scoped, but arbitrary malicious PHP running as the owner is not an OS-sandboxed test process. Production admin MFA/separate privileged authority, identity/guardian/claims/recovery controls, privacy/retention/Takeout, real booking concurrency, provider security and production restore remain mandatory dependent gates. No placeholder support impersonation, private search or permissive tenant logic was added.

**M1-039 — Complexity deliberately avoided.** No extra mandatory framework/service/build chain, SPA, ORM, email/payment SDK, generic repository/policy engine, durable job/outbox, full accounting schema, speculative business migrations, fake authentication, premature SSO/MFA or full application-screen catalogue. Add concrete domain services and appropriate libraries only when approved feature workflows need them. Vendored static assets are licensed public distribution files; Composer/application dependencies and private data remain outside public roots.

## 9. Documentation and dependency record

**M1-040 — Documentation changes.** AGENTS.md now records actual M1 authorisation/design acceptance and preserves M2/M0-B gates. M0_ENVIRONMENT.md preserves the historical readiness evidence and appends subsequent authorisation/environment use. DEVELOPMENT_ROADMAP.md and HORSELANE_SPEC.md reflect the current gate; ARCHITECTURE.md §15 records actual foundation choices; DATA_MODEL.md distinguishes infrastructure from unapproved business schema; TESTING.md records harness/command/evidence boundaries; UI_Design.md §14 records review direction; DECISIONS.md F31–F35 separates explicit owner decisions, engineering defaults and outstanding logging approval. README.md supplies reproducible setup/check/migration/recovery/asset instructions. Historical M0_REVIEW.md and existing specification filenames are preserved. Earlier PLATFORM_ADMINISTRATION.md documentation changes were not discarded or treated as new M1 business implementation.

**M1-041 — Pins and licences.** composer.lock records PHPUnit 13.5.2 and its 26 dependency packages; no production library/framework. Local Bootstrap 5.3.9 and Bootstrap Icons 1.13.1 retain MIT licences; Inter/Lora Latin variable WOFF2 snapshots retain OFL texts. assets/vendor-manifest.json records all 11 source URLs and SHA-256 values. Google Fonts licence `main` URLs are provenance, not an immutable upstream revision; committed bytes/hashes pin the actual snapshot. No automatic asset downloads during install or requests. Optional explicit maintenance command requires version/licence/hash review and asset republish. Composer advisory audit does not replace upstream Bootstrap/JS/font security review. Broader glyph coverage/final logo remain future design matters.

Official GitHub tag API responses were used to verify immutable action pins at implementation time:

| Action | Verified pin |
|---|---|
| actions/checkout v6 | d23441a48e516b6c34aea4fa41551a30e30af803 |
| shivammathur/setup-php v2 (annotated tag resolved to commit) | eb7c497e18156a6bbabfef1d3a82760b9eda3962 |

Workflow permissions are contents-read, checkout credentials are not persisted, jobs have a timeout and no deploy action. Ephemeral MariaDB root is socket/localhost-only bootstrap inside the disposable container; test-only random credential receives nine privileges on literal escaped horselane_test and is written outside checkout with mode 0600, removed at job end. Development/demo CI schemas are empty denial targets, with no test grant. No local/private credential is uploaded or required. Until an actual remote run, this provisioning design is reviewed code, not execution evidence.

## 10. Review outcome and next boundary

**M1-042 — Ready for review.** The authorised foundation, reference, four fictional shells, independent marketing assets, migration infrastructure and test/CI configuration are present. Final executed local results: **33 tests/112 assertions, 49-file lint, 145 HTTPS checks**, Composer validation/platform/advisory checks, asset/hash consistency and idempotent dev migration. Only migration metadata persists. No final automated failure remains in those executed checks.

**M1-043 — Outstanding before full M1 acceptance.** Reproduce the demonstration form in the owner's native trusted browser, including invalid values → 422 accessible error summary/focus and corrected values → success; resolve any reproducible 403. Complete 200% zoom/text enlargement/native visual/keyboard/assistive checks appropriate to M1-AC-05. Execute/review GitHub Actions after an authorised commit/push or manual run. Review the F35 server-log redaction package before secret-bearing URL workflows; no implicit system-change permission is inferred. These are explicit gaps, not permission to commence M2.

**M1-044 — Stop point.** Await owner review and further instruction. Do not implement M2 accounts/authentication/organisation onboarding/business schema, contact/horse authority or business workflows. M0-B remains open and mandatory before any hosted deployment; local M1 evidence neither proves hosting readiness nor waives production/live-data safeguards. No real email, payment processing, customer data or hosted deployment occurred.

## 11. Authorised M1 follow-up — 15 December 2026

This section supersedes the original unresolved logging/browser items and original test totals above. The owner approved the §8 Apache package, including reduced diagnostics, requested further browser/accessibility investigation and baseline preparation, and explicitly retained the commit/push approval gate. **M1 is not formally accepted; M2 is not authorised; M0-B remains open.**

### 11.1 Apache change, exact preservation and recovery

**M1-045 — Applied with explicit approval.** Added exactly `LogFormat "%t %m %>s %b" horselane_safe` and changed the format argument of the five existing HorseLane HTTPS CustomLog directives from common to horselane_safe. Logfile destinations, vhost roots, redirects, TLS/certificates/keys, session settings, access controls, listeners, localhost and database settings were preserved. Only wampapache64 was restarted, through a controlled Windows-elevated helper, after syntax validation. Apache reported Syntax OK and Running; localhost retained HTTP 200/Wamp content. Both database services remain Running and were not restarted by this package.

Protected successful backup: `C:\Users\Stuart\AppData\Local\HorseLane\backups\m1-logging-20261215-202850`. It contains the original `horselane-vhosts.conf` and before.json hashes. Protected checks/m1-logging-config.json records the applied hash and comparison; private RECOVERY.md has the targeted recovery procedure. Applied include SHA-256:

```text
50CE4F9CF9D4CCB42F581B9EA8434F2F7B571D96100A206DE9860C3BCC393FE6
```

**M1-046 — Unrelated configuration independently checked.** Compared 47 files: Apache conf tree, the protected HorseLane include, Windows hosts and installed database my.ini files. Exactly one file changed: the named include. Removing the new format line and reversing the five argument edits reproduces the original include text exactly, including line endings. A final post-test comparison still reported 47 compared/one expected file changed/applied hash matching. A pre-write newline-normalisation check initially rejected the candidate; it was corrected to preserve existing line endings before any configuration write or restart. No broad restore or unapproved setting adjustment was used.

**M1-047 — New-record exclusion verified.** `bin/verify-access-logs.php` sends only synthetic markers to the five fixed loopback HTTPS hosts, with peer/hostname TLS verification enabled. It records pre-request logfile offsets and examines only new records. Markers are placed in URL path/query and Authorization, Cookie, Referer, User-Agent and a custom header; no real secret is sent. All five hosts returned expected error responses and wrote new records matching only timestamp/method/status/bytes. **20/20 verification booleans passed**, including absence of all marker/path/query/header content. Raw access records, cookies and token values are not copied into Git or this report.

**M1-048 — Scope and recovery limits.** This redacts new records in those five HTTPS logs; it does not erase old records or redefine unrelated global/localhost logs. The existing HTTP redirect vhosts inherit global common logging, and Apache error logs can contain request paths; they are not covered by the approved five-CustomLog package. Do not claim universal request-log redaction. Review remaining HorseLane HTTP/error and hosted/proxy logging before secret-bearing URL workflows; no such workflow exists in M1. A further logging change should be explicitly scoped and approved rather than silently extending this package.

Recovery remains targeted: obtain recovery approval, compare the current include against the recorded applied hash, merge rather than overwrite unrelated later edits, restore only the named backed-up include, run the exact Apache httpd.exe -t, restart only wampapache64 and repeat TLS/root/application checks. Never restore unrelated hosts/database/TLS/account settings or delete old logs automatically. Original M0 backups/CA/key ACLs and renewal procedures remain intact.

### 11.2 Browser 403 diagnosis and correction

**M1-049 — Actual native-browser reproduction.** The owner reported 403 with and without a facility name in their native browser, disproving the earlier hypothesis that the issue was confined to the in-app browser. Temporary private diagnostics recorded only booleans: cookie present=true, session token present=true, submitted token present=true, token matches=true, expected Origin=false. No cookie/session ID/token/header value/form content was logged. The temporary source instrumentation was removed before final regression tests and baseline review; its boolean evidence remains private.

**M1-050 — Application defect identified.** The application set Referrer-Policy no-referrer. Browsers use opaque `Origin: null` for ordinary navigation/form POSTs under that policy, which conflicts with the exact Origin allowlist even when the session/token is valid. This interaction is documented in [MDN's Referrer-Policy Origin behaviour](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Referrer-Policy#effect_on_the_origin_header). The original curl acceptance flow supplied no same-origin Origin and did not model this browser policy interaction, so its success did not prove browser form success. The diagnostics did not capture a raw Origin value; the identified policy mechanism, failed Origin predicate and controlled post-fix native-browser result establish the application-level cause without claiming an observed raw header capture.

**M1-051 — Corrected without relaxing validation.** Response policy is now `same-origin`, retaining Origin on same-origin form navigation while withholding cross-origin Referer. Exact allowed Origin comparison remains unchanged; literal Origin:null and sibling/foreign Origin remain rejected even with a valid CSRF token. CSRF randomness/expiry/constant-time comparison, cookie Secure/HttpOnly/host-only/SameSite, session strictness, HTTPS and certificate checking are unchanged. Same-origin Referer may include URL path/query, so do not log raw headers or place secrets in URLs. No broad CORS permission or trust in forwarded headers was introduced.

Regression checks now explicitly assert the response policy, reject opaque Origin, and supply exact same-origin Origin for a successful HTTP POST. The owner reloaded the corrected page and confirmed both the accessible error-summary focus and success after correcting the form. This is owner-observed native-browser evidence, not a fresh automated in-app-browser run. The previous 403 is resolved for the reported native-browser sequence; there is no basis for blaming the in-app environment alone.

### 11.3 M1-AC-05 verification and remaining assistance

| Area | Current evidence | Qualification / remaining manual work |
|---|---|---|
| Responsive layout | Prior Codex browser measurements: reference and four portals at 320/390/768/1024/1440, all 25 combinations without page-level overflow; table scrolling contained. No layout/CSS change in this follow-up. | Measurements remain relevant; screenshots had compositor limitations. No claim of real mobile-device execution. |
| 200% zoom | Owner explicitly confirmed 200% browser zoom and keyboard navigation were both usable after the form correction. | Owner-reported native-browser result, not independently measured by Codex; no claim that every portal/engine/device was swept at 200%. |
| Keyboard and focus | Prior Codex Tab focus, modal trapping/return after transition and mobile offcanvas close/return; owner confirmed native keyboard usability and server error-summary focus. | Full native traversal of every overlay/control and assistive interaction is not independently recorded. |
| Validation semantics | New automated actual-HTML checks verify 422, alert summary with focusable tabindex, linked errors, associated labels, aria-invalid/aria-describedby for all three fields, unique IDs and language. Owner confirms native invalid → focused summary and corrected → success. | DOM assertions do not prove a screen reader announced the errors. |
| Contrast | Prior actual reference computed-style test: 162 rendered text nodes, zero failures under stated exclusions; status/control/focus palette ratios recorded in §6.2. Theme unchanged. | Complete hover/focus/compositing/text-enlargement and assistive/device coverage remains qualified. |

**M1-052 — Computer Use interruption and evidence boundary.** Native Vivaldi was successfully selected/restored using the computer-use skill and a separate local test tab was prepared. The user stopped Computer Use with physical Escape. Browser interaction stopped immediately; no further computer/browser automation was attempted after the interruption. The owner then performed and reported the native form, focus, zoom and keyboard checks. The in-app form was not re-run after the policy fix in this turn. No browser security setting or TLS warning was bypassed.

**M1-053 — Assistance still needed for broader accessibility evidence.** With a preferred screen reader (for example, an already installed tool), check that invalid submission announces the summary/field errors, labels/help/statuses are meaningful, focus order is useful and the modal/offcanvas retains and returns focus. A broader native-browser check should cover the four portal previews at 200% and narrow/landscape windows, plus reduced-motion/text enlargement where available. Real-device/Safari/Firefox coverage remains unexecuted. No additional software was installed or LAN exposure enabled to simulate these checks. These gaps are explicit; owner zoom/keyboard confirmation is not formal M1 acceptance or WCAG certification.

### 11.4 Final repeated automated checks

After removing temporary diagnostics, applying the response fix and restarting Apache, executed:

| Command / check | Result |
|---|---|
| `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit` | **34 tests, 138 assertions, exit 0**. Unit 28/119, real MariaDB integration 6/19. |
| `php -d xdebug.mode=off -d xdebug.log= bin/verify-http.php --ca=<existing private public CA>` | **150 passed, zero failures, exit 0**. Includes all original boundaries plus response-policy and opaque-Origin regressions. |
| `php -d xdebug.mode=off -d xdebug.log= bin/verify-access-logs.php --ca=<existing private public CA> --logs=<existing private log directory>` | **Five hosts × four checks = 20 passed**, exit 0; full TLS verification. |
| `php -d xdebug.mode=off -d xdebug.log= bin/lint.php` | **49 distinct PHP files passed**, exit 0. Linter now canonicalises file paths: the earlier follow-up output of 50 included its own file twice on Windows. Only the linter was corrected afterward and rerun; application/configuration did not change after the full regression run. |
| `php -d xdebug.mode=off bin/publish-assets.php --check` | Pass across all five public roots. |
| `composer validate --strict`; `composer check-platform-reqs`; `composer audit --locked` (process-only XDEBUG_MODE=off) | Valid/all platform requirements satisfied/no reported Composer advisories, exit 0. |
| Post-test private configuration hash check | 47 compared; one expected include changed; applied hash matches. |
| Localhost/service checks | Localhost HTTP 200 with Wamp content; Apache/MariaDB/MySQL Running. Only Apache was restarted. |
| `git diff --check`; original M0_REVIEW SHA-256 | Whitespace check passed; historical hash unchanged. |

No schema/migration change was needed. Integration fixtures remain test-only; no M2 domain schema, hosted execution, customer data, mail or payment was added. The current local database remains MariaDB 3307; MySQL 3306 configuration is unchanged. Remote Actions is not represented as executed.

## 12. Reviewed M1 baseline proposal — approval required before commit/push

**M1-054 — Concrete candidate set.** Reviewed **153 candidate paths: nine modified tracked files and 144 new files**, including earlier authorised M0 reconciliation/evidence. No deletion/rename of specifications; original M0_REVIEW unchanged. Inventory and working-file SHA-256 values are retained privately in checks/m1-baseline-audit.json outside Git; this is an audit artefact, not a new specification revision. No staging, commit or push has occurred.

| Candidate group | Files | Review disposition |
|---|---:|---|
| Root configuration/instructions/readme/Composer/PHPUnit plus workflow | 8 | Non-secret defaults/example, ignore rules, reproducible lock, scoped CI and documented gate/recovery/setup. |
| Shared assets | 14 | Theme/JS, manifest, licensed Bootstrap/Icons/font snapshots. All 11 upstream snapshot hashes checked; no runtime CDN dependency. |
| CLI tooling | 7 | Lint, migrations, asset copy/explicit maintenance download, test-only CI bootstrap, fixed-local HTTPS and access-log probes; no public runners. |
| Bootstrap/config/migration | 3 | Private external config boundary, safe web bootstrap, infrastructure-only explicit-InnoDB history. |
| Source | 19 | HTTP/security/config/log/view/PDO/migration foundations; protected requests deny, no M2 authority or business functionality. Temporary diagnostics absent. |
| Tests | 6 | Unit/security/HTML semantics and real MariaDB scope/FK/rollback/migration/lock fixtures; no app/dev/demo/root bootstrap fallback. |
| Views | 10 | Shared components/reference/four synthetic layouts; escaped values, no real data/authentication/booking/payment workflow. |
| Public roots | 75 | Four fixed-surface PHP entry points, one independent static marketing page and 70 exact asset copies. No unexpected public PHP. |
| Documentation | 11 | Existing specification updates plus M0 response/environment and M1 review; confirmed decisions and evidence limits distinguished. |

The 24 binary files are fonts/icon fonts and their matching public copies; hashes/licences reviewed. Composer vendor/, caches, ignored local application/test pointers, private secrets/config/PKI/keys/backups/logs/sessions and generated runtime data are excluded. No dumps/uploads/customer records are present. A separate private audit process compared **every candidate file's bytes against the five actual scoped private passwords** without printing/copying those values; zero matches. Key/token-pattern and private/runtime-filename scans have zero final findings. The first broad filename filter incorrectly classified licensed assets/vendor files as Composer dependencies; it was narrowed to distinguish the explicitly reviewed public distributions. No real credential leak was found. This is a scoped baseline review, not an independent penetration test or a guarantee against every possible secret pattern.

**M1-055 — Remote readiness, without execution.** Read-only `git ls-remote --heads origin main` matched local base HEAD `28fb894af8ebad472c42ba83ab5a7fb986564a7d`. Origin is `https://github.com/stuartclennett/HorseLane.git`; GitHub CLI/keyring authentication is available for the owner account (no credential value recorded). Workflow review confirms PHP 8.5, real MariaDB 11.8.9/11.8.10, commit-pinned actions, contents-read permission, no persisted checkout credential, disposable scoped test account and no deployment job. Linux/service image/provisioning behaviour still requires an actual run; no local Docker installation is required or performed.

**M1-056 — Proposed approved action.** After explicit owner approval, recheck the candidate inventory/secret scan and remote state; create `codex/m1-baseline`, stage only the reviewed paths, commit as **“Establish M1 foundation and verification baseline”**, and push that branch to origin. Its push triggers the existing Foundation checks workflow. Observe/report the actual run, including any failure; do not silently call it passing or merge/deploy. This baseline commit records work under review and does **not** assert formal M1 acceptance, authorise M2 or satisfy M0-B. Approval has not yet been supplied for commit/push.

## 13. Approved baseline publication and actual GitHub Actions — 15 December 2026

**M1-057 — Explicit owner authorisation and published baseline.** After §12 review, the owner approved creating codex/m1-baseline, committing the reviewed 153 files, pushing to origin, resolving failures and committing/pushing resulting corrections on the same branch. The instruction explicitly prohibits merge/deployment/M2 and retains formal M1 acceptance. Branch created in the existing checkout; no worktree/repository relocation. Published baseline commit:

```text
733948706eea70642e4b85c5993948dcc1d39f87
Establish M1 foundation and verification baseline
```

It contains the approved 153 paths plus one necessary source-control portability correction, `.gitattributes`: **154 changed paths, nine modified and 145 added**. No specification deletion/rename, private configuration, credentials or runtime data. The recheck matched all original reviewed working-file hashes and paths; secret-pattern/actual-private-password scans remained clear, including the added attributes file. Original M0_REVIEW remained unchanged. Main was not merged or pushed; branch target is origin/codex/m1-baseline only.

**M1-058 — Pre-commit safety findings corrected.** The initial staged whitespace check stopped before commit because upstream OFL licences retain trailing spaces and Markdown uses intentional two-space breaks. Git's Windows line-ending conversion also required explicit treatment for byte-pinned snapshots and immutable migration checksums. Added repository-local attributes: owned PHP/JS/CSS/JSON/YAML/XML/config files use LF; upstream vendor/font snapshots and migrations retain exact bytes; approved upstream whitespace and Markdown breaks are recognised. No upstream licence text, applied migration, stored migration checksum, global Git setting or application security rule was changed. Binary-safe Git object comparisons plus SHA-256 manifest checks verified all 11 staged upstream snapshots. An attempted binary stdout comparison failed in the local command pipeline; it was replaced by object-hash comparison, not by accepting a mismatch. These were pre-commit verification issues; no failed CI run was concealed or bypassed.

**M1-059 — Actual remote run, not inferred configuration.** [Foundation checks run 49645363930](https://github.com/stuartclennett/HorseLane/actions/runs/49645363930) ran on push for the exact baseline SHA above. GitHub API status: completed/success. Both jobs and every step succeeded; no check annotations or failure repair was required after this push.

| Job | Actual runtime/test evidence | Other executed checks | Outcome |
|---|---|---|---|
| [MariaDB 11.8.9](https://github.com/stuartclennett/HorseLane/actions/runs/49645363930/job/152903195038) | Image pulled; real isolated MariaDB service/account provisioned; PHP 8.5.13; PHPUnit 13.5.2; **34 tests/138 assertions** | Locked install, strict Composer validation, platform requirements, **49-file lint**, five-root asset-copy check, dependency advisory audit, test-credential removal and container shutdown | **Success**, completed 20:56:43 UTC |
| [MariaDB 11.8.10](https://github.com/stuartclennett/HorseLane/actions/runs/49645363930/job/152903195658) | Image pulled; real isolated MariaDB service/account provisioned; PHP 8.5.13; PHPUnit 13.5.2; **34 tests/138 assertions** | Same checks; no Composer security advisories reported; test-credential removal and container shutdown | **Success**, completed 20:56:37 UTC |

Commands used: `gh run list --repo stuartclennett/HorseLane --branch codex/m1-baseline`, `gh run view 49645363930 --json status,conclusion,headSha,event,url,jobs`, filtered actual run logs, and commit check-run API inspection. Remote CI now provides a real clean Linux checkout/Composer install and database integration result on both approved patch targets. It does not test the actual Freethought account, browser UI, Wamp Apache, hosted scheduler/isolation or hosted recovery. Local HTTPS/access-log evidence remains §11; CI does not claim those checks ran on its runner.

**M1-060 — Current acceptance disposition.**

| Criterion | Current state |
|---|---|
| M1-AC-01 | Verified locally and through clean GitHub runner checkout/install on both database patches. |
| M1-AC-02 | Local unit/HTTPS negative boundaries and generic errors pass; unit coverage also passes in CI. Full product permissions remain M2 scope. |
| M1-AC-03 | Strict CSRF/Origin/escaping/validation regressions pass locally and in CI; owner confirms corrected native form/error focus. Fresh post-fix in-app-browser retest remains unexecuted. |
| M1-AC-04 | Local private-file/root denial passes; no claim of hosted filesystem/process isolation. |
| M1-AC-05 | **Qualified/open for remaining manual coverage:** screen-reader announcements, broader native overlay/control traversal, wider portal/engine/device/text-enlargement coverage and post-fix in-app retest. Prior measured responsiveness/contrast and owner-confirmed 200% zoom/keyboard/form focus are preserved as distinct evidence. |
| M1-AC-06 | Real MariaDB migration, checksum/failure recovery guard, two-connection lock, rollback and deliberately mismatched tenant-FK tests pass locally and in **both CI patches**. |
| M1-AC-07 | Safe target/account boundary and no-provider-side-effect foundation passes locally and in CI; no local private secret is supplied to CI. |
| M1-AC-08 | Independent static marketing/local assets verified locally; consistent assets verified in both CI checkouts. No hosted deployment. |

**M1-061 — Evidence update and final-run boundary.** This documentation update records the completed, code-tested baseline run. Its authorised follow-up commit/push on the same branch also triggers Foundation checks and is monitored separately; the final chat report links the observed final-head run. No application or workflow code was changed after the successful baseline run. GitHub's branch check history remains the live status source; no attempt is made to manufacture a self-referential commit containing its own future run result.

**M1-062 — Outstanding owner acceptance and operational gates.** M1 remains unaccepted. Obtain the remaining M1-AC-05 manual evidence or an explicit owner disposition; do not label screen-reader/device coverage passing without execution. Remaining HTTP/error/proxy logging review from §11.1 precedes secret-bearing workflows. M0-B remains mandatory before hosted deployment, and production security/privacy/recovery gates remain intact. No merge, deployment, real mail/payment/customer data or M2 work occurred.

## 14. Owner disposition and next review — 16 December 2026

**M1-063 — CI accepted as satisfactory evidence.** The owner considers the CI results satisfactory. The final evidence commit `9ca1a0a52a86e1961d91e173b4282eed9373ac1c` also passed [Foundation checks run 49646244818](https://github.com/stuartclennett/HorseLane/actions/runs/49646244818), observed at the preceding checkpoint: both MariaDB 11.8.9/11.8.10 jobs succeeded with 34 tests/138 assertions each and 49-file lint. This records previously executed evidence; no new run or test is claimed by this documentation update.

**M1-064 — Outstanding testing carried forward, not passed.** The owner explicitly permits the remaining M1-AC-05 verification gaps to carry forward as documented outstanding requirements rather than blocking M1 acceptance. This satisfies the request for an owner disposition in M1-062 and supersedes the earlier implication that all remaining checks must precede acceptance. Screen-reader announcement/interaction, broader native keyboard/overlay traversal, wider portal/engine/device/text-enlargement coverage and post-fix in-app retesting remain unexecuted or qualified exactly as recorded in §§11–13. No test result has been upgraded to passing. Continue browser and accessibility testing throughout development, including branding/component changes and later approved workflows.

**M1-065 — Formal acceptance still pending branding and visual review.** Before formal M1 acceptance, the owner intends to introduce the approved HorseLane branding and perform a final visual review. Neither approval of CI nor permission to carry testing forward constitutes formal M1 acceptance. This instruction records the next review sequence; it does not itself select branding asset files or commence branding implementation. Keep the shared Country Estate components and existing security boundaries unless specific approved branding instructions change their presentation.

**M1-066 — Logging and delivery gates retained.** Complete the outstanding logging privacy review, including relevant HTTP redirect/error/proxy paths identified in §11.1, **before introducing secret-bearing URL workflows**. This requirement is not carried forward past that workflow gate. The five approved HTTPS access-log protections remain in place. No merge, deployment or M2 is authorised; M0-B remains open and mandatory before hosted deployment. This follow-up changes documentation only and records no new application, system configuration or database behaviour.

## 15. Approved branding integration — local visual review, 16 December 2026

**M1-067 — Authority and inspection.** The owner supplied HorseLane-brand.zip and authorised branding integration only on codex/m1-baseline, with no commit/push until visual approval. Before implementation, inspected all archive entry names/sizes, read its complete README, inspected the selected SVG markup/viewBoxes/fills, and viewed the supplied preview image. The pack defines the approved 01C outlined wordmark and compact C2 monogram in midnight navy #07182B/white. No asset was redesigned, retyped, recoloured, cropped or regenerated. The exact approved archive and runtime-file hashes are recorded in UI_Design.md §15.

**M1-068 — Delivered scope.** Canonical assets/branding contains seven runtime files: navy/white wordmark and monogram SVGs, simplified SVG favicon, multi-size ICO and 180px Apple touch PNG. The existing publisher copied these exact bytes into all five public roots. Shared PHP brand/favicon components cover personal, organisation, administration, booking and design reference, including normal application error pages. Marketing uses equivalent static markup with local files and remains independently deployable without PHP/Composer/private configuration/database access. No runtime external request, new dependency, schema, authentication, organisation-branding feature or system configuration was introduced.

Headers use the original white wordmark on forest (navy on marketing's ivory), switching to the supplied compact monogram below 576 CSS px. Footers use the original navy wordmark. The reference replaces the improvised typed HL ornament and demonstrates the approved variants and usage. The administration platform avatar uses the monogram; fictional personal/organisation initials remain separate context. Country Estate interface colours/typography and Bootstrap controls/status labels/icons remain intact. Future limited organisation branding can occupy its scoped public-page identity area without overriding HorseLane platform navigation, controls or status meanings; policy/settings implementation remains deferred.

**M1-069 — Asset/source exclusion and integrity.** Added a case-aware root ignore pattern covering HorseLane-brand.zip and HorseLane-Brand.zip. The supplied archive remains in its existing location and is not staged/tracked or copied into any public root. Pack README, preview image, unused PNG wordmarks/monograms, app-icon variants and other design exports are not published. Selected SVGs contain the supplied self-contained vector artwork, with no script/event/external-resource elements found by inspection. The seven runtime files match their archive entries byte-for-byte, and Git attributes preserve their bytes. Asset-copy verification covers all five roots; actual HTTPS responses match source bytes and expected SVG/ICO/PNG MIME types. Unrelated owner file dns-records-horselane.co.uk.csv appeared during the work and was left untouched and outside the branding change scope.

**M1-070 — Executed regression results.**

| Check | Actual result |
|---|---|
| `php -d xdebug.mode=off -d xdebug.log= vendor/bin/phpunit` | **34 tests / 138 assertions, exit 0**, including real isolated local MariaDB integration. |
| `php -d xdebug.mode=off -d xdebug.log= bin/lint.php` | **51 distinct PHP files passed**, including the two new view components and extended HTTP probe. |
| `php -d xdebug.mode=off -d xdebug.log= bin/verify-http.php --ca=<existing private public CA>` | **235 passed, zero failed**, with TLS peer/hostname verification. Includes approved responsive identity/accessible alternatives/icons; seven exact asset responses and their MIME types across five hosts; ZIP unavailable through public roots; existing host/private-file/CSRF/Origin/validation/PRG/session/error boundaries. |
| `php -d xdebug.mode=off -d xdebug.log= bin/verify-access-logs.php --ca=<existing private public CA> --logs=<existing private log directory>` | **20/20 checks passed**; approved HTTPS access-log redaction remains effective. No logging configuration change. |
| `php -d xdebug.mode=off -d xdebug.log= bin/publish-assets.php --check` | All five public asset copies consistent. |
| `composer validate --strict`; `composer check-platform-reqs`; `composer audit --locked` with process-only XDEBUG_MODE=off | Valid/all requirements satisfied/no reported Composer advisories; no dependency or lock-file change. |
| Archive-entry SHA-256 comparison and `git check-ignore` for both ZIP spellings | All seven runtime assets retain exact source bytes; ZIP variants ignored. |
| `git diff --check`; historical M0_REVIEW hash | Whitespace check passed; original review remains unchanged. |

The HTTP probe was extended to verify actual runtime branding distribution rather than adding unit tests that merely duplicate the image markup. No destructive migration or dev/demo fixture change was needed. Prior remote CI results remain historical foundation evidence; no new remote run is claimed or requested while branding remains uncommitted.

**M1-071 — Browser observations and honest limits.** Inspected the branded in-app reference and traversed all six surfaces. All measured layouts had loaded identity images and no page-level overflow. Personal/admin/booking/marketing measurements used actual CSS widths 320/390/768/1024/1440. App/reference origin had an existing zoom/viewport interaction; calibrated measurements reached 320/390/1024/1440 and rounded the tablet target to **767 CSS px**, not exactly 768. That distinction is retained, not silently counted as an exact target pass. Compact source selection used the supplied monogram, wider layouts the wordmark, with white variants on forest and navy on marketing. Temporary viewport overrides were reset; no browser security/trust setting was changed. In-app screenshots showed scaling/cropping limits at larger overrides, so native visual approval is still required.

The branded reference form now returned a server error summary for empty facility name and success after correction in the in-app browser, completing the previously unexecuted post-fix 403 retest for that sequence. aria-invalid was present and the logos remained loaded. **Automatic error-summary focus was not observed there** (active element remained body); it is not reported as passing. The earlier owner-confirmed native focus result remains separate. Notification interaction worked and observed console warning/error entries were empty. No validation/session/Origin/TLS rule was weakened to accommodate browser tooling.

Identity contrast calculations: navy/white **17.88:1**, navy/ivory **16.11:1**, white/forest **9.66:1**. These cover the selected pairs, not every UI state or screen-reader/device behaviour. Existing text/icon status cues remain independent of colour. Remaining focus/assistive/wider-device checks continue as carried-forward M1-AC-05 requirements; none is upgraded to passing merely because the artwork is approved.

**M1-072 — Visual review URLs.**

| Surface | Local URL |
|---|---|
| Approved identity examples | https://app.horselane.test/index.php/design-system#brand |
| Full design-system reference | https://app.horselane.test/index.php/design-system |
| Static marketing | https://horselane.test/ |
| Personal | https://my.horselane.test/index.php/preview |
| Organisation | https://app.horselane.test/index.php/preview |
| Platform administration | https://admin.horselane.test/index.php/preview |
| Public booking | https://book.horselane.test/index.php/preview |

**M1-073 — Stop point and documentation.** UI_Design.md §15 records exact assets, variants/proportions/contrast, publication/provenance and future co-branding boundary; DECISIONS.md F40, AGENTS.md, README and roadmap reflect the explicit branding authority and visual-approval gate. Existing uncommitted owner-disposition documentation was preserved. This branding integration is **uncommitted and unpushed** pending owner visual approval. No merge, hosted deployment, system-level configuration change or M2 work occurred. M1 is not formally accepted; M0-B remains open.

## 16. Formal owner acceptance and publication authority — 16 December 2026

**M1-074 — Accepted scope and visual reference.** The owner explicitly approved the HorseLane branding integration and visual design and **formally accepted M1** with the previously agreed outstanding accessibility/browser requirements carried forward. This supersedes earlier pending-acceptance/visual-review checkpoints; it does not convert unexecuted or qualified checks into passes. The development-only design-system reference at `https://app.horselane.test/index.php/design-system`, with identity examples at `#brand`, is the **canonical visual reference for future development**. Preserve the approved shared components/artwork and test browser/accessibility behaviour continuously as features change.

**M1-075 — Delivery authority is conditional and limited.** The owner authorised committing/pushing approved branding/documentation on codex/m1-baseline, verifying GitHub Actions, merging into main only if all automated checks pass with no unresolved conflicts, pushing main and verifying its final CI status. No deployment, system configuration or M2 implementation is authorised. M0-B remains mandatory before any hosted deployment. Actual branch/CI evidence is recorded in the subsequent publication checkpoint; commands must stop rather than bypass a failing check or unresolved conflict. A documentation/CI merge is not a hosted application deployment.

**M1-076 — Carried-forward requirements remain explicit.**

| Requirement | Evidence / next gate |
|---|---|
| Screen-reader announcements/interaction, broader native keyboard/overlay traversal and portal/engine/device/text-enlargement coverage | Remain outstanding/qualified as in §§11–15; continue throughout development. Owner acceptance permits carry-forward, not a passing accessibility certification. |
| In-app automatic error-summary focus and exact app-origin tablet width | Focus was not observed; tablet measurement rounded to 767 rather than exact 768. Retain both limits; earlier owner-native focus/200% zoom/keyboard observations remain separate. Branded in-app invalid/corrected submissions did complete successfully. |
| Remaining HTTP redirect/error/proxy logging privacy review | Complete **before secret-bearing URL workflows**; five HTTPS access-log protections stay in place. Any further system changes require specific approval. |
| M0-B hosted readiness and applicable production safeguards | Open and mandatory before hosting, including staging. CI database containers do not establish Freethought readiness. |
| M2 | Proposed sequence is in DEVELOPMENT_ROADMAP.md §10 for review. No implementation started or authorised. |

**M1-077 — Repository hygiene.** Preserve the original branding archive locally with its existing Git ignore rule; include only the seven runtime assets and necessary application/docs changes. An unrelated untracked owner DNS CSV remains untouched and is excluded only through this checkout's local Git info/exclude rule, not committed or deleted. No broad CSV ignore rule is introduced. M0_REVIEW remains unchanged. Publication excludes private credentials/configuration/keys, logs/sessions/runtime data, ZIP/design source exports and the unrelated DNS file. No push/merge implies permission to expose those files or to begin M2.

### 16.1 Accepted branding publication and automated evidence

**M1-078 — Published accepted integration.** Commit `f9130bee970113eed1331f8e7e0a72be36f2dd40` — “Integrate approved branding and record formal M1 acceptance” — was pushed to codex/m1-baseline following the owner's explicit approval. The re-audited change set contains 67 paths (23 modified, 44 added), including seven canonical branding files and their public copies, shared components, acceptance records and the proposed M2 sequence. No ZIP, unrelated DNS CSV, actual credential or private/runtime file was included. All seven canonical asset index blobs matched their source bytes. The working tree was clean after this commit.

**M1-079 — Accepted-branch CI passed.** [Foundation checks run 49732125367](https://github.com/stuartclennett/HorseLane/actions/runs/49732125367) completed successfully for the exact accepted integration SHA. Both `php-mariadb (11.8.9)` and `php-mariadb (11.8.10)` succeeded with no failed steps. Locked dependency installation, validation/platform requirements, 51-file lint, asset consistency, isolated real MariaDB provisioning/tests, advisory audit and credential/container cleanup all passed. Local pre-publication checks also passed: 34 tests/138 assertions, 51-file lint, 235 TLS-verified HTTP checks, 20 access-log checks and five-root asset consistency. No application/schema/system change followed this successful run; this evidence update changes documentation only.

**M1-080 — Main promotion and final CI verification.** The accepted branch is promoted only when its final-head automated checks pass, the working tree is clean and current main can merge without unresolved conflicts. Use a fast-forward merge where ancestry permits; never force-push, bypass a failing check or rewrite an unrelated main change. Push main and monitor its own Foundation checks on the resulting exact head. Branch/main run status is available in [GitHub Actions](https://github.com/stuartclennett/HorseLane/actions/workflows/checks.yml); the final completion report supplies the observed main run/commit after execution. Recording branch evidence here does not pre-claim a future run result. M0-B, continuing accessibility/browser testing, canonical design reference and the no-deploy/no-M2 boundaries remain unchanged.
