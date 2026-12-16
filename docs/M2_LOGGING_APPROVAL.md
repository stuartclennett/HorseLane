# HorseLane — M2 local logging privacy approval package

**Date:** 16 December 2026  
**Status:** Prepared for separate owner approval. **Not applied.** F46 approves investigation/policy direction only. This package has wider diagnostic impact than the five HTTPS access-log change approved in M1. No service restart, configuration edit or log deletion has occurred.

## 1. Findings and scope

1. **Verified file contents:** HorseLane's five HTTPS access logs still select `horselane_safe`, timestamp/method/status/bytes only. Their PHP vhost overrides disable display_errors and redirect PHP errors privately, but explicitly keep raw `log_errors On`. HTTP redirect/default vhosts inherit global access/error handling. Global access logging uses request-line-bearing `common`. No ErrorLogFormat override was found in the HorseLane include. No actual log leakage probe was executed in this investigation.
2. **Correction to the earlier INI-only assessment:** Apache's `bin/php.ini` is a symbolic link to `C:/wamp64/bin/php/php8.5.13/phpForApache.ini`, whereas CLI loads `php8.5.13/php.ini`. Apache loads the PHP 8.5.13 module and specifies its bin directory as PHPIniDir. Per-vhost `display_errors Off` already exists, so the global display setting alone is not proof that normal HorseLane pages expose errors. Startup/fatal/global diagnostics remain separate.
3. **Important Xdebug limitation:** all five named HTTPS vhosts contain `php_admin_value xdebug.mode off`, but that does **not** establish that Xdebug development mode is disabled. Xdebug documents mode as process-startup configuration, not per-vhost/per-request configuration. The inspected Apache INI has `xdebug.mode=develop`. Verify effective mode after a real process restart; do not rely on the ineffective vhost line. [Xdebug mode documentation](https://xdebug.org/docs/all_settings#mode).
4. The main-server/default/early-error path can bypass a named vhost. Redacting only HorseLane named error logs cannot prove that raw request material avoids global logs. PHP native file errors also bypass Apache ErrorLogFormat. No WAF/proxy/provider log has been verified; those remain M0-B. No raw log/private key/credential content is included here.

## 2. Exact affected files and baseline hashes

| File | SHA256 read during this investigation | Proposed changes |
|---|---|---|
| `C:/Users/Stuart/AppData/Local/HorseLane/httpd/horselane-vhosts.conf` | `50CE4F9CF9D4CCB42F581B9EA8434F2F7B571D96100A206DE9860C3BCC393FE6` | Package A scoped HTTP/default logs and PHP diagnostic overrides |
| `C:/wamp64/bin/apache/apache2.4.71/conf/httpd.conf` | `6715EE7EB8CE837B177A21C542ED183B2B4A423CE66BD34FB6B9EC86FC95DA04` | Package B global fallback access/error formats |
| `C:/wamp64/bin/php/php8.5.13/phpForApache.ini` via Apache bin/php.ini symlink | `9C2942691FA68C665929A69F4A0BA6E4F5B9CEFE0744C6F977842F8FC5EDAD7C` | Package B startup debug/display/raw-PHP-error settings |

Recheck hashes immediately before applying. If different, compare and merge changes; this package is not permission to overwrite unrelated edits. Preserve the symlink and edit its verified target, not replace Apache's link with a regular file. CLI `php8.5.13/php.ini` is **not** changed; CLI/test commands continue process-only `-d xdebug.mode=off -d xdebug.log=`. No changes to database/hosts/certificates/trust/listeners/TLS/session policies, roots, redirects or permissions are included except private log-directory access needed for the explicitly named sinks. Existing private-root ACLs should suffice; stop for review if they do not.

## 3. Package A — HorseLane include changes

**A1:** Preserve the five existing HTTPS `CustomLog ... horselane_safe` directives exactly. Add one explicit safe access log to each of the five named HTTP redirect vhosts, under the existing private runtime logs directory, named `<surface>-apache-http-access.log` (`marketing`, `my`, `app`, `admin`, `book`). Use the existing `horselane_safe` format. Add matching private HTTP error logs, `<surface>-apache-http-error.log`. Do not alter the fixed-host 302 redirect targets or propagate secrets intentionally through them.

**A2:** Add explicit safe access/private error logs for the two `invalid.horselane.test` deny-first default vhosts: `denied-http-apache-access.log` / `denied-http-apache-error.log` and `denied-https-apache-access.log` / `denied-https-apache-error.log`. Keep their deny/root/TLS rules unchanged. Leave localhost's own vhost directives unchanged; its inherited global diagnostic reduction is explicitly Package B, not hidden in A.

**A3:** Add the following error format to each of the five named HTTP, five named HTTPS and two deny-default vhosts, using a single message format and no extra request/connection header formats:

```apache
ErrorLogFormat "[%{u}t] [%m:%l] [pid:%P tid:%T] [request:%L]"
```

Only time/module/level/server process/thread/request correlation data is retained. `%M`, `%a`, `%A`, `%{Referer}i`, `%{User-Agent}i`, environment/request notes and supplied host fields are excluded. No need to load mod_unique_id; absent IDs can be `-`. This deliberately loses original error text/paths and cannot correlate every pre-request failure to an application ID. It keeps severity events rather than disabling the Apache error log. Confirm syntax and actual output on installed Apache 2.4.71 before any restart. [Apache error formatting](https://httpd.apache.org/docs/2.4/mod/core.html#errorlogformat).

**A4:** In the five named HTTPS vhosts, change existing `php_admin_flag log_errors On` to `Off` and add `php_admin_flag display_startup_errors Off`; preserve `display_errors Off`. Remove the misleading five `php_admin_value xdebug.mode off` directives; process-startup enforcement is B3. Leave private error/Xdebug path directives unchanged for recovery/sink inventory; mode/log disabling and synthetic probes must establish that they receive no raw request secrets. No log file contents are erased. Do not treat ErrorLogFormat as filtering files written directly by PHP.

## 4. Package B — explicit global fallback and startup diagnostic reduction

**B1:** In httpd.conf, next to existing global LogFormat definitions, add a distinct format:

```apache
LogFormat "%t %m %>s %b" horselane_global_safe
```

Change the existing active global `CustomLog "${INSTALL_DIR}/logs/access.log" common` to the same path with `horselane_global_safe`. Do not redefine `common` or `combined` for unrelated explicit consumers, change their definitions, or alter log destinations. This prevents default/global access lines from including request URLs. It also reduces inherited localhost/other Wamp site's access diagnostics; that effect requires explicit owner approval. Other explicit sinks discovered during application must be reported, not silently rewritten or labelled safe.

**B2:** Add one global ErrorLogFormat with the exact A3 allowlist. Retain `LogLevel Warn` and global ErrorLog path. This catches inherited/core/early events that cannot be assigned safely to a HorseLane vhost. It affects all inherited Wamp Apache errors: message text, filesystem errors, client address, Referer and raw module details are intentionally unavailable in the formatted records. Apache startup/stderr or external module direct writes can have exceptions; they require actual tests/sink inventory. No claim that formatting is universal is made in advance.

**B3:** In the verified Apache PHP INI target only, set these startup defaults:

```ini
display_errors = Off
display_startup_errors = Off
log_errors = Off
xdebug.mode = off
```

Change only those active keys, preserving all extensions/paths/hash/upload/memory/session settings and CLI INI. This switches off automatic raw native PHP error-file messages and Xdebug development helpers/trace/profiler/debug features for **all PHP requests served by this Apache process**, including unrelated local PHP sites. This is a meaningful diagnostic tradeoff, not a per-HorseLane isolation guarantee. Structured HorseLane request/audit/fatal event logging must supply content-free error correlation; it must never fallback to printing/logging exception messages, args, URL or request body. Existing unrelated PHP sites may lose native error diagnostics and will not gain HorseLane's structured logging. An isolated PHP process per site is an alternative future architecture requiring separate infrastructure approval, not introduced by this package.

Disabling raw PHP logs is proposed because a generic exception/error string is not safely redacted by Apache when PHP writes to its own file. No guarantee is made about PHP startup output before settings are parsed or module-level stderr; inventory/test those channels. If a capture bypass remains, keep URL-secret workflows blocked and return a targeted follow-up rather than expand global changes silently. CLI diagnostic suppression remains process-only. No Windows service environment or machine-wide XDEBUG_MODE setting is introduced.

## 5. Approval choices, prerequisite and operational effect

**Recommended coordinated approval:** A1–A4 **and** B1–B3, protected backups, controlled Apache-only restart and the verification/recovery below. This is a narrow list of directive changes with a broader **declared** diagnostic impact; it is not authority to change arbitrary Wamp defaults. Approval of A alone improves named vhosts but does not complete global/startup privacy or disable Xdebug effectively. If B is declined, retain that gate and discuss explicit isolation/diagnostic alternatives; do not implement URL tokens or weaken session/Origin/TLS controls.

A safe structured fatal/outage logging handler in application source is already within authorised M2 scope, but is not implemented by this document and must be tested before relying on reduced native PHP diagnostics. It records a fixed event, internal request ID/status and safe error category, never PHP's message/file/trace or POST data; it must handle logger failure without a raw fallback. Early bootstrap/runtime failures still need safe failure responses and Apache event visibility. Record diagnostic loss and recovery instructions in the M2 evidence.

This package is a prerequisite for browser authentication diagnostics if actual effective debug/error settings cannot otherwise be proven safe. Independent policy classes/unit tests and schema review can proceed; no approval to postpone the gate past secret-bearing URL workflows is implied. All immediate M2 delivery remains synthetic fixed-page codes. Convenient activation/recovery links are retained for later work after **executed** privacy proof, not automatically enabled by approving this package.

## 6. Protected backup, application, verification and recovery

1. Verify current identities/service names/effective paths; current read of Win32_Service returned no service row, so no current running-service claim is made. Existing environment history names wampapache64; resolve/verify it before any restart. Hash the three files and symlink target; capture relevant config-tree hashes and Apache syntax/version/module state. Do not start/stop another service to compensate for an unexpected environment.
2. Back up only affected files under a timestamped private HorseLane recovery directory outside Git/OneDrive/public roots, preserving ACLs; write a private manifest of original hashes/target/directive deltas. Existing PKI/credential/CA ACLs remain untouched. If backups cannot be protected or the required service/path differs, stop rather than improvise system changes.
3. Apply only A/B's approved directives, preserve the symlink, run exact installed httpd.exe `-t`, and compare all config hashes. Only the three approved files should differ (PHP symlink/target are one underlying file). Treat unexpected diffs/syntax failures as a failure; do not restart until corrected or restored.
4. Restart/reload only verified Wamp Apache, using its established control mechanism. PHP module startup changes require an actual worker/process restart. Verify no overriding process XDEBUG_MODE re-enables features; do not modify environment if unexpected without separate approval. Use a temporary strictly local, fixed-path, value-allowlisted diagnostic probe if necessary, never phpinfo; remove it and verify 404/403 afterwards. No raw passwords/tokens/config/keys printed.
5. Before-offset synthetic marker probes: five fixed hosts over HTTP/HTTPS; path/query/body and sensitive headers; successful/error/404/405/static/private-path-denial responses; invalid-host/default and safely constructed malformed requests before application routing; safe PHP warning/fatal/bootstrap error tests where technically possible. Capture only new records across structured app, named HTTP/HTTPS/error, default/global Apache/PHP/Xdebug/stderr sinks identified. Verify TLS/hostname (no insecure bypass), that fixed redirects never use attacker hosts, and that new logs exist with only approved fields. Absence of required events is not a pass. Any unobserved sink/case stays unverified.
6. Add/test structured application fatal/audit behavior before claiming browser auth diagnostics ready. Re-run applicable PHPUnit/lint/assets/Composer checks and existing 235 HTTPS/20-access-log probes, then new privacy probes after configuration/source changes. Verify native validation success/error focus and retained strict Origin/CSRF/session cookies. Record actual results/limits; existing M1 totals are historical, not new passes.
7. Recovery: obtain recovery approval as appropriate, compare current/applied hashes, merge unrelated later edits, restore only named backed-up directives/files/INI target (not all Wamp state), syntax-test and restart only Apache, verify trusted HTTPS/forms/roots/session behavior. Restoring raw logging reopens the privacy gate; disable affected token/browser workflows accordingly. No deletion of old logs or overwrite of database/hosts/CA/certificates/credentials. Record original/applied/recovered hashes and dates privately.

## 7. Current result

Read-only inspection and preparation complete. All A/B configuration changes, restart, log probes, effective-web-SAPI verification and recovery rehearsal above are **unexecuted**. No existing log, key, credential or system file was changed. Policy approval F46 does not approve this exact package; owner approval is required before execution. M0-B remains open and mandatory before hosting; provider-controlled logging is a separate investigation.
