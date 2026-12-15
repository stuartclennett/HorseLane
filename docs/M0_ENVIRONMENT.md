# HorseLane — M0 environment verification and configuration plan

**Date:** 15 December 2026. Local verification began at approximately 15:38 Europe/London.  
**Authority:** Owner's local-environment/readiness-gate instruction; AGENTS.md; DECISIONS.md F27–F29.  
**Status:** M0-A **complete**, verified 15 December 2026 and subsequently accepted by the owner. M0-B remains open and mandatory before any hosted deployment. The owner subsequently explicitly authorised local M1 following §6; see §9 and M1_REVIEW.md. Sections 3–4 retain the baseline and approved scope; §8 records the historical M0-A configuration, checks and limitations.

## 1. Scope, status vocabulary and change boundary

**Verified** means observed by Codex through commands in this execution environment. **Owner-reported** means supplied by the owner without independent verification. **Proposed / awaiting approval** means not applied. **Outstanding** means evidence or configuration is incomplete. This report contains no passwords, private keys, raw phpinfo export, customer data or database dump.

The owner reports development is now on the physical Windows machine, not the VM, with WampServer at C:\wamp64 and the repository unchanged at D:\OneDrive\Websites\HorseLane. Codex independently executed that installed PHP/Composer/database client, queried the loopback MariaDB server and reached local Apache. This proves execution access to those local resources; it does not establish unrestricted Windows administrative access. An initial read-only CIM service-identity query returned Access denied; approved out-of-sandbox inspection subsequently verified LocalSystem for all three Wamp services, and Windows UAC elevation applied the approved system changes (§8).

No database, user, grant, system configuration, certificate trust, service or hosts-file change was made during these baseline checks. No application code, schema, M1 scaffold, package installation or production deployment was created. Existing untracked M0_RESPONSE.md was preserved; original M0_REVIEW.md remains historical evidence.

## 2. Readiness gates — confirmed owner decision

- **M0-A — Local development readiness:** verify local tools, Apache web PHP, MariaDB and PDO; provision three isolated schemas and dedicated scoped accounts; prove test credentials cannot read/write/alter development or demonstration schemas; establish local-only named public roots/private storage and trusted HTTPS. Record actual results, limitations and recovery steps. M0-A completion permits a request for explicit local M1 implementation authorisation; it does not automatically authorise M1.
- **M0-B — Hosted environment readiness:** verify the actual HorseLane hosting configuration, web/CLI runtimes, MariaDB, tenancy/filesystem/marketing isolation, secrets, TLS/renewal, privileges, deployment, scheduler, connectivity, resource limits and recovery. M0-B is required before any hosted deployment, including staging; production additionally requires the applicable security/privacy/payment and restore/launch checks. Hosted readiness does not block local M1 once M0-A passes and M1 is explicitly authorised.
- Local MariaDB **11.8.10** and owner-reported hosting **11.8.9** are approved patch targets within the MariaDB 11.8 direction. Run hosted compatibility/migration checks on the actual hosting patch before deployment; do not claim exact-patch parity or introduce untested patch-dependent features. Oracle MySQL is not an application target.

## 3. Independently verified baseline — before the approved setup

| ID | Check | Observed result | Qualification |
|---|---|---|---|
| ENV-01 | CLI discovery/execution | PHP: C:\wamp64\bin\php\php8.5.13\php.exe; Composer launcher on PATH; MariaDB client from mariadb11.8.10\bin | Executed by Codex, not inferred from installation folders alone. |
| ENV-02 | PHP CLI | 8.5.13, ZTS, x64; CLI SAPI; Zend OPcache 8.5.13 and Xdebug 3.5.3 | php.ini is the PHP 8.5.13 directory's php.ini; no additional scanned ini files reported. |
| ENV-03 | CLI modules | PDO/pdo_mysql, mbstring, intl, curl, openssl, fileinfo, gd, zip, sodium, bcmath, dom, xml, session and OPcache loaded | Imagick absent; GD present. Imagick is not currently mandatory. Package-specific platform checks await M1 dependency selection. SQLite modules being loaded does not authorise SQLite tests. |
| ENV-04 | Composer | 2.11.4; launcher reports PHP 8.5.13 at the expected executable | No dependency resolution/download or project platform-requirements check: no composer.json/lock exists yet. |
| ENV-05 | Apache/service | Apache 2.4.71 Win64; wampapache64 running; localhost HTTP 200, WAMPSERVER Homepage | Read-only httpd -t: Syntax OK. httpd -S: only localhost on port 80. |
| ENV-06 | Web PHP | Existing localhost phpinfo endpoint reports 8.5.13 and Apache 2 Handler | Apache loads php8apache2_4.dll from PHP 8.5.13. Apache bin/php.ini is a symlink to php8.5.13/phpForApache.ini, distinct from CLI configuration. Only selected non-sensitive fields/module presence were emitted; raw phpinfo was not saved. |
| ENV-07 | Web modules | Module headings for PDO/pdo_mysql, mbstring, intl, curl, openssl, fileinfo, gd, zip, sodium, bcmath, dom, xml, OPcache, Xdebug present | No Imagick heading; no HorseLane-vhost PHP/PDO probe yet because those vhosts do not exist. |
| ENV-08 | MariaDB server | SELECT VERSION(): 11.8.10-MariaDB; @@port: **3307** | Actual server queried over TCP 127.0.0.1:3307; client version alone was not used as proof. |
| ENV-09 | SQL modes | Global and session: STRICT_TRANS_TABLES, ERROR_FOR_DIVISION_BY_ZERO, NO_AUTO_CREATE_USER, NO_ENGINE_SUBSTITUTION | REPEATABLE-READ isolation; time_zone SYSTEM, system_time_zone Europe/London. Set application connection time zone explicitly to UTC later. |
| ENV-10 | InnoDB | SUPPORT YES; transactions, XA and savepoints YES | **Default engine is MyISAM**, not InnoDB. Capability verified, transactional write/rollback/FK test pending dedicated test schema. |
| ENV-11 | Charset/collation | utf8mb4 / utf8mb4_unicode_ci | Proposed same collation for the three schemas; verify availability on hosting in M0-B. |
| ENV-12 | PHP PDO connectivity | PHP 8.5.13 connected to 127.0.0.1:3307 using pdo_mysql, exception mode and native prepares; prepared SELECT returned actual server version/modes/default engine | Diagnostic administrative connection only; not an application/test credential or proof of account isolation. No credentials saved. |
| ENV-13 | Requested schemas | horselane_dev, horselane_test and horselane_demo absent in information_schema | None created pending approval. Proposed dedicated account names also absent. |
| ENV-14 | IIS | W3SVC stopped | Verified service state agrees with owner's port-conflict resolution. No IIS change made. |
| ENV-15 | Other DB service | wampmysqld64 running; its configuration names port 3306; listener present at 3306 | HorseLane must explicitly select MariaDB port 3307 and verify server identity; do not silently use the other service. Its datasets/version were not queried. |
| ENV-16 | Listeners | IPv4 wildcard listeners on HTTP 80, MariaDB 3307 and other DB 3306 | Apache config also contains an IPv6 wildcard HTTP listener. Existing localhost Directory restrictions do not replace loopback binding. No successful non-loopback access or firewall conclusion is inferred. |
| ENV-17 | Local names/roots | Hosts file has localhost mappings, no HorseLane entries. No repository public directory exists | All five proposed names/document roots remain unconfigured. Repository is outside C:\wamp64\www. |
| ENV-18 | HTTPS | No 443 listener observed; mod_ssl and socache_shmcb disabled in httpd.conf, bundled module files present | Stock SSL example is disabled and uses an example hostname; do not simply enable it. |
| ENV-19 | Crypto/tooling | Bundled Apache OpenSSL 3.5.9 executable works; Windows certutil and New-SelfSignedCertificate command available; mkcert not on PATH | No new TLS utility/service is needed for the proposed setup. Command discovery is not proof of permission to install trust. |
| ENV-20 | CLI HTTPS trust | PHP curl uses OpenSSL 3.5.9, not the Windows Schannel trust backend; curl.cainfo and openssl.cafile are configured | A Windows user-store trust addition alone will not prove PHP curl trust. Use an explicit local CA file per test/client without replacing public trust bundles. |
| ENV-21 | Debug/session paths | CLI default session path is Wamp tmp. Xdebug reports it cannot open its configured log from this execution context | No global PHP change made. Later diagnostic invocation used process-only xdebug.mode=off and empty xdebug.log, leaving disk configuration unchanged. Dedicated HorseLane private session/log directories proposed below. |
| ENV-22 | Wamp aliases | Existing /adminer, /phpmyadmin5.2.3 and /phpsysinfo aliases have Require local | HorseLane vhosts should deny these inherited tools/CGI paths; localhost tools need not be removed. |

### 3.1 Exact read-only checks and limits

Executed: Get-Command php,composer,mariadb,mysql; php -v; php --ini; php -m; composer --version; mariadb --version; PHP inline PDO/extension/curl inspection; Get-Service for Wamp and W3SVC; filtered netstat -ano -p tcp; targeted rg reads of Apache vhost/SSL/httpd and database configuration; httpd.exe -v, -t, -S and -M; bundled openssl.exe version; targeted hosts-file reads; existing localhost HTTP/phpinfo requests with Invoke-WebRequest; and Get-FileHash on the historical review. Get-CimInstance Win32_Service was denied; it did not establish service identity.

The database diagnostic used mariadb --no-defaults --protocol=tcp --host=127.0.0.1 --port=3307 --connect-timeout=5 --batch plus local administrative authentication, intentionally not recorded here. Queries were read-only:

```sql
SELECT VERSION(), @@port, @@GLOBAL.sql_mode, @@SESSION.sql_mode,
       @@default_storage_engine, @@character_set_server, @@collation_server,
       CURRENT_USER();
SELECT ENGINE, SUPPORT, TRANSACTIONS, XA, SAVEPOINTS
FROM information_schema.ENGINES WHERE ENGINE='InnoDB';
SELECT SCHEMA_NAME FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME IN ('horselane_dev','horselane_test','horselane_demo');
SHOW VARIABLES WHERE Variable_name IN
 ('bind_address','skip_name_resolve','transaction_isolation',
  'system_time_zone','time_zone');
```

The first diagnostic against assumed port 3306 failed with a TLS credential error; it is not the MariaDB evidence. After configuration inspection, port 3307 and PHP PDO succeeded. The native client diagnostic used a process-only skip-ssl option for the loopback connection; no global TLS setting changed and this is not a hosted transport recommendation. Future local connections remain loopback-only; hosted transport requirements are separately verified in M0-B.

No write/rollback, cross-schema denial, browser certificate, secure-cookie or public-root leakage tests have run yet. No full application tests exist. Administrative authentication must never be inherited by automated tests or stored in project configuration.

## 4. Coordinated local configuration package — approved scope, now applied

**Owner approval received:** the complete package, including loopback binding on alternate MySQL port 3306, was explicitly approved. The owner additionally required MariaDB 3307's default engine to be InnoDB and every HorseLane table migration to specify ENGINE=InnoDB. A follow-up confirmed MariaDB is 3307 and MySQL is 3306. The following retained plan defines the approved scope; actual applied results are in §8. Actual sensitive machine configuration stays outside Git; examples below are non-secret design material.

### 4.1 Three schemas and five dedicated accounts

Create only the requested empty schemas on MariaDB 11.8.10, 127.0.0.1:3307: horselane_dev, horselane_test, horselane_demo, each utf8mb4/utf8mb4_unicode_ci. Stop if a schema/account appears before applying; inspect it rather than overwrite or adopt existing data/grants. No domain/business tables at M0.

| Proposed account | Allowed database | Privileges | Never granted |
|---|---|---|---|
| hl_dev_app | horselane_dev only | SELECT, INSERT, UPDATE, DELETE | DDL, other databases, global/admin privileges, GRANT OPTION |
| hl_dev_migrate | horselane_dev only | SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES | Other databases, CREATE USER/GRANT OPTION, FILE/SUPER or global privileges |
| hl_test | horselane_test only | Same bounded DML/DDL list as migration account | Any access to dev/demo, mysql system tables, global privileges or account administration |
| hl_demo_app | horselane_demo only | SELECT, INSERT, UPDATE, DELETE | DDL, dev/test and global/admin privileges |
| hl_demo_migrate | horselane_demo only | Same bounded DML/DDL list as migration account | Other databases/global/account privileges |

Use local-only account host matching validated against TCP 127.0.0.1 (currently resolves to a localhost account); do not add % or LAN-host grants. Generate unique random passwords at apply time, never echo or commit them or include them in command-line arguments. Read secrets through protected private files or process input. Exact schema grants must escape the underscore so a database-level wildcard grant cannot accidentally cover a similarly named database. Recheck actual resulting grants, not just requested SQL. Do not use ALL ON *.*. Application runtime accounts cannot migrate; migration credentials are not loaded by web requests.

Set default_storage_engine=InnoDB in the **MariaDB 11.8.10** service configuration and restart that service after backup/approval. Explicit ENGINE=InnoDB is also required in future migrations; no existing MyISAM table is converted. Keep existing strict modes; set UTC per application/test connection rather than changing global host time. Retain MariaDB port 3307 explicitly.

After approval, demonstrate using hl_test: a disposable InnoDB table/transaction rollback and FK rejection work in horselane_test; attempts to USE/read/write/CREATE/ALTER/DROP in horselane_dev and horselane_demo fail. Use only newly created, uniquely named readiness fixtures, remove test fixtures afterward, and never DROP either database as a denial probe. Inspect grants for wildcard/global/role/PROXY escalation. Dev/demo setup uses their own migration accounts for temporary sentinel tables if needed, with explicit test-owned cleanup. Do not infer write isolation merely from different schema names.

Automated tests receive **only** the hl_test secret and explicit allowlisted DSN/server/database. They must refuse any non-test schema/server and never load dev/demo/root configuration, even if environment overrides request it. Database grants provide the boundary against accidental/misconfigured test connections. This does not claim a hostile process running as the owner's unrestricted Windows identity cannot read that owner's other secrets; stronger adversarial process isolation would need a separate OS identity/CI boundary. No general administrative credential is exposed to the test runner.

### 4.2 Private configuration and storage

Create a private local root under the current user's LocalAppData/HorseLane, outside this OneDrive repository and every web root. Subdirectories: secrets/dev, secrets/test, secrets/demo; runtime/{dev,test,demo}/logs and sessions with per-portal session directories; pki/ca and pki/server; local configuration backups. Apply NTFS ACLs after verifying actual Apache service identity: owner/admin/SYSTEM as needed, service read only to required leaf key/runtime config, write only to its runtime storage. CA private key and migration/test secrets are not readable by web execution when distinct identities permit that enforcement. Confirm actual permissions; do not claim OS isolation when services share a privileged identity.

Do not commit secret files, certificates/private keys, effective machine configs, logs, generated archives or dumps. A future non-secret .env.example is an M1 deliverable, not a reason to place live local credentials in the repository now. No real mail/providers are configured.

### 4.3 Loopback listeners and service impact

Back up targeted configuration outside Git. Bind Apache HTTP/HTTPS to 127.0.0.1 (and ::1 only if implemented/tested consistently), replacing wildcard listeners. Bind the selected MariaDB 3307 listener to 127.0.0.1. To avoid leaving the already-running alternate Wamp database listener exposed, the package also proposes loopback binding for its existing 3306 service, without changing its engine defaults, data, grants or stopping it permanently. These listener changes affect other local Wamp sites/LAN consumers; approval covers that impact. If the owner excludes the alternate service, record that explicit exception rather than silently changing it. Do not restart IIS or alter unrelated firewall rules/services.

### 4.4 Hosts and public document roots

Keep the checkout at D:\OneDrive\Websites\HorseLane. Add a clearly marked, removable hosts-file block mapping these names to 127.0.0.1:

| Local hostname | Proposed document root relative to repository | Purpose |
|---|---|---|
| horselane.test | public/marketing | Local static marketing boundary; no app DB credentials |
| my.horselane.test | public/my | Personal portal |
| app.horselane.test | public/app | Organisation portal |
| admin.horselane.test | public/admin | Separate privileged surface |
| book.horselane.test | public/book | Provisional public transactional name, not production hostname approval |

Create empty public directories only as readiness configuration, with temporary non-sensitive sentinel/probe files removed after checks; no front controller/domain code. Never configure the repository itself, docs, source, config, vendor or private runtime storage as a document root. No repository copy into Wamp www; no symlink/junction from public to private files. Private storage remains outside OneDrive.

Preserve explicit localhost access to Wamp tools. Insert a default-deny virtual host before named hosts for unknown Host/SNI selection. Each HorseLane vhost uses its explicit ServerName/DocumentRoot and Require local, disables directory indexes/CGI/symlink following (Options None), and uses AllowOverride None. Scope repository-parent access denied with only the intended public directory permitted. Deny inherited Wamp adminer/phpMyAdmin/phpsysinfo/CGI aliases on HorseLane names and deny hidden-file/source/config discovery. Do not grant Require all granted broadly over the repository. Inspect final effective vhosts and aliases before restarting.

Representative common directory policy (proposal; actual machine file is not in Git):

```apache
<Directory "D:/OneDrive/Websites/HorseLane">
    AllowOverride None
    Require all denied
</Directory>
<Directory "D:/OneDrive/Websites/HorseLane/public/my">
    Options None
    AllowOverride None
    Require local
</Directory>
```

Each other public directory gets its own equivalent grant. Port-80 HorseLane hosts redirect to their fixed allowlisted HTTPS name after TLS works; do not construct redirects from an unvalidated Host header. No application routing/rewrite framework is introduced at M0. Local Apache uses one process/service and is **not** proof of the required production marketing execution-account isolation, which remains M0-B.

### 4.5 Trusted local HTTPS and secure-session checks

Use existing bundled OpenSSL to create a dedicated local CA and a server leaf certificate with exactly the five HorseLane .test DNS SANs. Suggested CA lifetime one year, leaf 90 days; keys/CA configuration remain private outside Git/OneDrive/public roots. Install **only this CA's public certificate** into the current Windows user's trusted root store after approval; do not trust any third-party/root key or alter LocalMachine trust by default. Apache receives only the leaf certificate/key, never the CA signing key. Record a local trust removal/renewal procedure and keep the private CA key owner-only.

Enable bundled ssl/socache_shmcb modules and a dedicated HorseLane TLS include, **not** the stock example SSL vhost. Bind 443 to loopback; use name-based TLS vhosts/correct SAN certificate, modern TLS 1.2/1.3, explicit default denial and the same directory restrictions. Preserve existing localhost HTTP. Back up and syntax-check all changes before a controlled Apache restart.

For command-line HTTP checks use Windows curl with normal certificate validation if its backend trusts the user store, or an explicit --cacert local-public-CA file. PHP curl uses OpenSSL here: supply the local public CA via CURLOPT_CAINFO for temporary readiness/session checks; do not disable certificate or hostname verification, replace the general CA bundle or silently alter global php.ini trust. Verify the actual browser used and its certificate store; do not assume every browser trusts the Windows user store.

Before M0-A sign-off, use temporary local-only PHP readiness probes to verify web PHP/PDO on the actual vhosts and Secure/HttpOnly/host-only cookies with Path=/ and SameSite, session ID rotation and no sibling-host cookie sharing. Use distinct session names/private session paths per surface, with admin separate; probes contain no credentials in output and are removed immediately. This is environment/session-capability verification, not the M1 authentication/session implementation. If executable probes are not authorised/possible, record those checks outstanding rather than claiming completion. Do not enable broad HSTS/includeSubDomains during local setup or use browser TLS bypasses as passing evidence.

### 4.6 Apply order, acceptance and recovery

1. Obtain owner approval for this package and any required elevated filesystem/service actions. Verify targeted files, current configs and service identities; back up Apache/httpd/vhosts, relevant DB ini files and hosts outside Git.
2. Create scoped schemas/accounts/secrets and private directories/ACLs; apply approved loopback bindings/InnoDB default. No application data or old tables changed. Validate grant boundaries and InnoDB transaction/FK behaviour.
3. Create empty roots, hosts block and local CA/leaf/trust; prepare targeted Apache config without broadening public access. Validate httpd -t and -S before restart. Verify the effective web runtime/extension parity.
4. Verify all five names resolve to loopback, HTTPS succeeds with real trust, redirects use fixed names, unrelated localhost still works, unknown hosts are denied and listeners are loopback-only. Verify traversal/hidden/source/config/vendor/private-storage paths and Wamp aliases cannot be downloaded. Use non-sensitive sentinels only.
5. Verify secure host-isolated sessions and PHP PDO via actual vhosts; remove all probes/fixtures and confirm their URLs no longer expose diagnostics. Re-run Apache syntax and service health checks; record exact results in this document. No application code remains.
6. Mark M0-A complete only after evidence passes, then present the M1 sequence and await explicit authorisation. M0-B remains open until hosted checks pass.

Rollback: restore the backed-up Apache/listener configuration and remove only the marked hosts block, restart only affected services, remove only the newly installed CA certificate by recorded thumbprint and safely remove the new leaf/CA keys when no longer needed. Do not reset unrelated configuration. Leave newly created empty schemas/accounts in place or remove them only with separate explicit approval after checking they contain no user data; do not implement destructive automatic rollback. MariaDB DDL/account creation is not assumed transactional. No production migration/recovery impact arises from this local setup.

## 5. Remaining M0-B evidence

Freethought/Plesk, available PHP 8.5.13 and hosting MariaDB 11.8.9 remain owner-reported. The earlier PHP 8.3.37 export belongs to another domain and does not verify HorseLane's selected hosted runtime. No hosted probe or deployment was performed here.

Before hosted deployment verify actual web/CLI extensions and Composer package requirements; MariaDB version/modes/InnoDB/privileges and patch compatibility; per-host public roots, marketing execution/filesystem isolation and private storage; least-privilege credentials/secrets; HTTPS/certificate renewal; outbound validated HTTPS/mail and ingress; SSH/deployment/release and scheduler feasibility; storage/resource limits, logging and monitoring; database/files backup and recovery access. Before live data additionally demonstrate isolated restore, required privacy/Takeout/historical access, admin MFA and all applicable launch safeguards. Staging uses synthetic data and distinct credentials/storage. These obligations are not waived by the local gate split.

## 6. Proposed M1 sequence after M0-A and explicit authorisation

1. Minimal Composer/PSR-4 structure and documented configuration using dedicated dev/test credentials, allowlisted real-MariaDB test target and no secrets in Git.
2. Trusted surface/host routing, safe errors/request IDs, escaping/validation/CSRF primitives, protected routes denied until identity exists.
3. Country Estate Bootstrap design-system reference first; then shared representative fictional my/app/admin/public layouts with accessible normal/empty/error/denied/session states.
4. Versioned single-runner migration infrastructure and isolated test fixtures only; no M2 business-schema freeze.
5. Compatible PHPUnit, PHP lint/dependency checks and GitHub Actions with real MariaDB; verify M1-AC-01–08, UI keyboard/responsive/contrast and private-root boundaries; report exact commands and omissions.
6. Review completed local M1 before further milestones. M0-B remains mandatory before hosted deployment; no real customer data/mail/payments or production deployment is part of M1.

## 7. Technical references consulted for the proposal

Database privilege scope/wildcards and grants must be checked against [MariaDB GRANT documentation](https://mariadb.com/docs/server/reference/sql-statements/account-management-sql-statements/grant). TLS certificate/key directives follow [Apache mod_ssl](https://httpd.apache.org/docs/2.4/mod/mod_ssl.html); public-directory restrictions follow [Apache core directives](https://httpd.apache.org/docs/2.4/mod/core.html); alias/redirect precedence follows [Apache mod_alias](https://httpd.apache.org/docs/2.4/mod/mod_alias.html). These sources support proposed configuration semantics, not claims that configuration has been applied or tested.

## 8. Applied setup and M0-A completion evidence

**Completion:** 15 December 2026, final service/report audit after 16:08 Europe/London. The owner approved §4, additionally mandated InnoDB defaults/explicit migration engines, and clarified the port labels before database configuration was changed. No M1 authorisation was supplied or inferred.

### 8.1 Configuration backups, scope and service state

- Protected local root: `C:\Users\Stuart\AppData\Local\HorseLane`, outside Git, OneDrive and every document root.
- Original five-file backup: `backups\m0a-20261215-154959` beneath that root. `manifest.json` records exact source/backup paths and SHA-256 values for Apache httpd.conf, original httpd-vhosts.conf, MariaDB my.ini, alternate MySQL my.ini and Windows hosts.
- `checks\applied-config-manifest.json` records original/applied hashes for safe later comparison. `RECOVERY.md` contains private machine-specific restore/renewal instructions; credentials and keys are not included in that document.
- Verified Windows service identities: Apache, MariaDB and alternate MySQL run as LocalSystem. All three services were restarted using Windows UAC elevation and are Running; W3SVC remains Stopped. No IIS or firewall change was made.
- The original `httpd-vhosts.conf` is preserved unchanged. Apache httpd.conf now selects the protected `httpd\horselane-vhosts.conf` include; the explicit localhost Wamp site is retained there. Localhost HTTP 200/WAMPSERVER content was verified after the change.
- Final listener audit shows only `127.0.0.1:80`, `127.0.0.1:443`, `127.0.0.1:3306` and `127.0.0.1:3307` for these services. No wildcard or IPv6 listener remains for those ports.
- Exact alternate-configuration comparison passed: removing the single newly added `bind-address=127.0.0.1` line makes the current MySQL my.ini identical to its backed-up text. No alternate engine, mode, account, port or data setting was changed. That service remains running on 3306 and is not used by HorseLane.

### 8.2 MariaDB, schemas and credential isolation

Actual fresh-connection results:

| Check | Verified final result |
|---|---|
| Server | 11.8.10-MariaDB |
| Port / bind address | 3307 / 127.0.0.1 |
| GLOBAL default_storage_engine | InnoDB |
| SESSION default_storage_engine | InnoDB |
| Global SQL modes | STRICT_TRANS_TABLES, ERROR_FOR_DIVISION_BY_ZERO, NO_AUTO_CREATE_USER, NO_ENGINE_SUBSTITUTION; unchanged |
| Schema defaults | All three created with utf8mb4 / utf8mb4_unicode_ci |
| Databases | horselane_dev, horselane_test, horselane_demo |
| Final persistent table count | Zero in each schema after readiness cleanup |

The previous MyISAM default came from the explicit `default_storage_engine=MYISAM` line in the selected MariaDB service configuration, not lack of InnoDB support. It was changed to InnoDB in that file and verified after restart. No old MyISAM table was converted. **Every future HorseLane table migration, including infrastructure tables, must explicitly use ENGINE=InnoDB regardless of the server default.** Connection ports remain environment configuration; 3307 is this verified local endpoint, not a production/AWS hardcoded assumption.

Five dedicated localhost accounts were provisioned exactly as in §4.1. Runtime accounts have four DML privileges; migration/test accounts have the nine listed DML/DDL privileges on their own schema only. All five authenticated successfully using their generated, distinct protected credentials. Escaped underscore grants were verified against the actual privilege catalogue; none has GRANT OPTION, global privileges beyond USAGE, a role grant, default role or PROXY grant. Both runtime accounts were explicitly denied CREATE TABLE. No account was granted access to another HorseLane schema.

Generated secrets are stored only under the protected local root:

| Purpose | Relative private configuration path |
|---|---|
| Development runtime | secrets/dev/runtime.json |
| Development migrations | secrets/dev/migration.json |
| Automated test account only | secrets/test/database.json |
| Demonstration runtime | secrets/demo/runtime.json |
| Demonstration migrations | secrets/demo/migration.json |

These files contain configured host/port/database and generated credentials; their contents are deliberately absent from Git and this report. No administrative/root secret was persisted. The readiness test process loaded only secrets/test/database.json; provisioning and dev/demo sentinel creation were separate processes.

**38 database readiness checks passed:** explicit test-target allowlist; reject dev/demo DSNs and port 3306; actual MariaDB/account/default-engine verification; explicit InnoDB test tables; transaction rollback; FK rejection; denied USE/SELECT/INSERT/UPDATE/DELETE/CREATE/ALTER/DROP in both dev and demo; denied system privilege-table access; schema-only non-grantable privileges; no active role/global privileges. Dev/demo synthetic guard rows remained unchanged. Test tables and dev/demo guard tables were removed through their appropriate scoped accounts. A separate final audit confirmed all five accounts' privilege counts/scope, runtime DDL denial and all three empty schemas.

The future M1 test harness must preserve the demonstrated boundary: only the test configuration/secret, strict endpoint/schema allowlist and no loading of dev/demo/admin credentials. These M0 readiness scripts are private operational diagnostics, not implementation of the M1 application/test harness.

### 8.3 Public roots, HTTPS and session verification

The five §4.4 names resolve to 127.0.0.1 and map to their exact separate public directories in the existing checkout. Each HTTP name redirects to its fixed HTTPS name. All private source/configuration/dependency/storage locations remain outside the document roots; symlink following, CGI and directory indexes are disabled for HorseLane. Inherited Wamp adminer/phpMyAdmin/phpsysinfo/CGI aliases are denied on HorseLane names. Marketing denies PHP execution/access; no application database secret is configured for marketing.

The enabled TLS include uses bundled mod_ssl/socache_shmcb, TLS 1.2/1.3 and a server certificate with exactly the five requested DNS SANs. The local CA public certificate is trusted in the current Windows user's root store only. No machine-wide trust or general PHP trust bundle was changed. Details for maintenance/removal:

| Item | Verified value |
|---|---|
| CA subject | CN=HorseLane Local Development CA |
| CA thumbprint | B7A3D853ABF07E3DAF750F610D428CADE6CC8356 |
| CA expiry | 15 Dec 2027 15:51:41 UTC |
| Leaf expiry | 15 Mar 2027 15:51:41 UTC |
| Public CA for explicit PHP curl checks | pki/local-ca-public.pem beneath protected local root |
| Leaf certificate/key | pki/server/horselane.crt.pem and horselane.key.pem beneath protected local root |
| Signing CA key | pki/ca/root-ca.key.pem; not supplied to Apache |

**140 web readiness checks passed:** five loopback resolutions, fixed redirects and correct-root static responses; trusted HTTPS; marketing PHP denial; four application-host PHP 8.5.13/Apache handler and required extensions; native-prepare PDO connectivity to the correct dev schema on MariaDB 3307/InnoDB; private per-surface session storage and strict mode; Secure/HttpOnly/Path=/SameSite=Lax cookies without a Domain attribute; no sibling cookie delivery; same-host persistence; session ID regeneration; no Secure cookie sent over HTTP; private/hidden/source/config/vendor/storage and Wamp-alias denial; directory-listing denial; unknown HTTP/HTTPS Host rejection; localhost preservation; and removal of temporary probes.

An additional **20 raw/encoded traversal checks passed**, across all five hosts with curl path normalisation disabled. A wrong TLS hostname was rejected with certificate error 60. PHP curl verified all five proper hostnames using the explicit public CA with peer verification enabled and hostname verification set to 2; no insecure bypass was used. A browser check in the existing Vivaldi installation loaded https://my.horselane.test/ without a warning interstitial and its site-info panel displayed **Secure Connection**. The temporary browser tab was closed and the original tab restored. No browser privacy/security setting was changed.

All temporary public PHP/static probes and their temporary session files were removed. Their URLs no longer serve diagnostics. All five public directories are empty: requesting their roots currently returns **403**, intentionally, because there is no application/index and directory listing is disabled. This is environment readiness, not an implemented application screen.

### 8.4 Key/credential protection and limitations

The private root's inheritable ACL contains only the owner, Administrators and SYSTEM. The CA key has only owner/Administrators access. The server-key directory grants SYSTEM read/execute rather than write, with owner/Administrators full access. Credentials, local certificates/keys, logs, backups and effective machine configuration remain outside Git and OneDrive. Local server-side session files have separate surface directories, including a distinct admin directory/name.

**Local privilege limitation:** Apache runs as LocalSystem, a privileged identity. These ACLs restrict ordinary users and direct public access, but do not provide adversarial isolation from a malicious SYSTEM/administrator process or the owner. They also do not prove the hosted marketing/application account isolation required by M0-B. No stronger claim is made and no unapproved Windows service-account redesign was introduced.

**Client trust limitation:** Windows curl with Schannel reported CRYPT_E_NO_REVOCATION_CHECK because the private local CA does not publish revocation information. This was recorded, not solved by disabling certificate validation. Verified alternatives were normal Windows/.NET certificate trust, Vivaldi's Secure Connection, and PHP OpenSSL curl with the explicit local CA and full peer/hostname checks. Other browsers/profiles and hosted TLS remain independently testable; this is not universal client compatibility certification.

The first OpenSSL invocation stopped before generating a key because its built-in default config path did not exist; specifying Wamp's actual openssl.cnf resolved it. The first Apache syntax check rejected an empty cookie-domain directive before restarting any service; the directive was removed, and actual empty-domain/host-only behaviour was verified. Initial unknown-HTTPS-Host test methods encountered client-side TLS/revocation failures; the final PHP curl check validated the correct certificate hostname while sending an unknown HTTP Host and confirmed rejection. These diagnostic retries did not waive protections. Final Apache syntax and all final report success flags passed.

### 8.5 Executed configuration and verification commands

All private-script paths below are relative to the protected local root; actual credentials were generated/read internally and were not command-line arguments or printed output:

- Bundled OpenSSL req/x509/verify with explicit C:/wamp64/bin/apache/apache2.4.71/conf/openssl.cnf; private output paths; five-SAN server certificate and protected CA.
- certutil.exe -user -addstore Root with the local CA public PEM only.
- Windows UAC-elevated setup/system-apply.ps1, followed by the corrected syntax/restart step setup/system-restart.ps1. Configuration hashes were checked against the original backup before first mutation; only the named files/services were targeted. Apache `httpd.exe -t` passed before the successful restart and after all final ACL changes.
- PHP 8.5.13 with process-only `-d xdebug.mode=off -d xdebug.log=` ran setup/provision.php; setup/fixture.php; setup/test.php; setup/fixture.php cleanup; setup/audit.php; and setup/traversal.php. Provisioning refuses pre-existing schemas/accounts rather than overwriting them. No global Xdebug setting changed.
- setup/web-check.ps1 used temporary web probes, normal Windows/.NET certificate validation and setup/tls-check.php for explicit-CA PHP curl. The last run reported Success=true, Passed=140, ProbeFilesRemoved=true.
- Filtered netstat -ano -p tcp verified the four loopback listeners; Get-Service verified Apache/MariaDB/MySQL Running and IIS Stopped. A byte-equivalent text comparison verified MySQL changed only by the binding line. Selected Get-Acl checks verified private-root/CA-key/leaf-key permissions.
- Final private reports: checks/database-isolation.json, checks/web-isolation.json, checks/final-database-audit.json and checks/traversal-and-tls.json all have success=true. No raw secret, certificate private key, phpinfo dump, session ID or actual credential is included in this repository report.

No Composer project/package install, application suite, concurrency booking test, hosted test, hosted deployment, real mail/payment or production restore was run: those belong to M1 or later/M0-B gates. M0-A completion does not claim their completion.

### 8.6 Recovery and renewal procedures retained

The protected RECOVERY.md and both original/applied manifests identify exact files and hashes. Before restoration, obtain explicit recovery approval, compare current hashes with applied hashes, and stop for a manual merge if unrelated configuration changed. Restore only named files using literal paths; remove only the marked HorseLane hosts block if newer host entries exist; syntax-check Apache before restarting affected services. Configuration restoration does not delete schemas/accounts/data or convert tables. Any later removal of those resources needs separate explicit approval.

To remove this CA's user trust, after approved removal/replacement of dependent HTTPS configuration, use certutil.exe -user -delstore Root with the exact thumbprint above. Never remove unrelated roots. Renew the 90-day leaf before 15 March 2027, retaining the five SANs, protected key, verified chain/hostnames and controlled Apache restart. Rotate the CA deliberately before its expiry. No broad recursive delete or destructive automatic rollback was performed or installed.

**Gate result:** M0-A local readiness passes with the documented local privilege/client limitations. The proposed M1 sequence in §6 is ready for review, but **M1 remains unstarted until explicit authorisation**. M0-B is open and mandatory before hosted deployment.

## 9. Subsequent M1 authorisation and environment use

After the §8 readiness evidence, the owner accepted M0-A and explicitly authorised M1 following §6. The earlier unstarted/not-authorised statements describe the M0-A handover, not the current gate. The owner also accepted continuing the Country Estate reference direction for four fictional portal shells. M1 implementation and actual acceptance results, including limitations, are recorded in M1_REVIEW.md; M2 is not authorised.

M1 used the existing verified physical Windows Wamp environment, loopback HTTPS roots and scoped MariaDB port 3307. No global Apache/hosts/account/trust/listener/service change was made for M1. An external private application configuration selects the local environment and existing runtime directories; ignored local pointers contain no database password. Only migration metadata now persists in dev and test; demo remains empty. The zero-table/empty-public-root results in §8 are historical before M1, not a claim that those directories or schemas remain empty.

The local privilege/client limitations, protected M0 backups/recovery and certificate renewal obligations remain in force. M0-B is open and mandatory before any hosted deployment, including staging. Hosted runtime/version/isolation, migration compatibility, scheduler, deployment and recovery evidence has not been obtained through M1.
