# M4 — Core Record Management implementation review

**Status:** local implementation under F54/F48; owner acceptance pending. Branch `codex/m4-core-records`, from accepted M3 main `ecdb08b` (passing CI `50003711219`). No main merge, deployment or later milestone is authorised.

## 1. Delivered scope

- Shared authorised list/detail/edit/photo workflows extend existing records rather than introducing a second identity model: personal and organisation horses, personal profiles, tenant Directory/customers, organisation/activity profiles, operated locations/facilities and independent locations. New scoped provider and external-venue records remain separate from operated businesses.
- Horse profiles retain stable/registered names and IDs; optional passport identifiers remain text, height preserves hands/inches, age is derived and year-only age labelled approximate. Standing care facts do not introduce care chronology, treatments or reminders. Photo-led collections reuse the common card, placeholders and existing location/package filters. Sharing and livery actions remain contextual.
- Structured person names require intentional completion; legacy display names are not split. Shared optional contact methods, addresses, emergency/next-of-kin entries and private notes support both portals. Contact email is independent of login email. Directory role filters reuse one contact; descriptive roles/job titles grant no permissions. Business contacts can nominate tenant-local people.
- Customer references, status/since date, billing contact/address label, payment preference and notes are descriptive operational data. Declared owner, daily carer and payer are independent of grants and financial liability. Existing package prices/frequencies/services and zero-cost occupancy remain unchanged.
- Explicit contact snapshots share selected name/contact/address fields only with a currently confirmed tenant contact; DOB/private notes/emergency contacts/photos are excluded. No automatic propagation. Withdrawal prevents new automatic access; authorised snapshots remain historical.
- Owner- and yard-initiated arrival requests reuse an existing personal horse. The owner chooses/consents; the yard selects a location-owned package and confirms. The same M3 admission transaction rechecks capabilities, current customer link, canonical identity, one primary home and quota. No place reservation, duplicate canonical horse, silent departure or historical repricing. Withdrawn requests retain consented name snapshots, never later private name edits.
- Private local JPEG/PNG/WebP processing uses installed GD and optional EXIF orientation. Limits: 8 MiB, 24 megapixels, 2048px primary and 480px card; available-memory guard can require a smaller source. Decode/re-encode removes metadata. Unsupported/mixed/trailing executable content is rejected; failed replacement preserves the valid prior image. Media is outside public roots, separated by environment, opaque and authorised on every retrieval/change, with private/no-store responses. No galleries, documents, public URLs or cloud dependency.
- Shared short-form widths, immediate search clearing with other filters retained, conditional new-customer inputs, adjacent checkboxes, wrapping actions, progressive optional sections and normal-flow sticky footer retain Lora/Country Estate and unchanged platform artwork.

The current roadmap is M4 Core Records → M5 Finance → M6 Facilities/Public Hire → M7 Club/Events → M8 Payments/Subscriptions → M9 Extended Operations → M10 Launch. Historical milestone reports/proposals retain their original context; subsequent requirements are not dropped.

## 2. Schema, preservation and recovery

Reviewed additive migrations `0007_core_records`, `0008_admission_requests` and `0009_admission_name_snapshots` are applied to designated dev/test only. Every new table/ALTER explicitly specifies InnoDB; existing migrations are unchanged. Optional validated profile JSON/bounded contact collections extend existing records with optimistic revisions. Scoped providers, external venues, image metadata, value-free audit events and consent requests have restrictive parent/scope FKs. Polymorphic media parents are checked through a fixed server-side allowlist, never by ID alone. Existing basic/profile edits share revision protection.

Before dev DDL, `php -d xdebug.mode=off bin/snapshot-local.php --dev` created a protected 37-table snapshot outside the repository/public roots. SHA256: `af8aeb36b1acf0f1e66f1247f7ffbaa440af9230830a08b60ea6dfb8e4d7bcf2`. `bin/verify-m4-preservation.php` compared **720 original rows: zero changed/missing** after additive fixtures. Existing M2/M3 demonstrations and manually created records were not reset or renamed. Demo schema is untouched.

Recovery: inspect migration status/checksums before any action; MariaDB DDL implicitly commits. For an application rollback retain additive columns/tables and revert application code, preserving new records. For partial DDL inspect actual schema/history and prepare a reviewed forward repair; never edit applied checksums or blindly rerun/reset. Protected snapshots include schema definitions and original rows; any destructive restore/drop requires separate owner approval. Replaced/removed historical image files remain protected; automatic retention deletion is not implemented. Only operation-created, unreferenced failure/test images are cleaned up.

## 3. Executed verification

| Check | Actual result |
|---|---|
| Full local PHPUnit, isolated real MariaDB 11.8.10 | `php -d xdebug.mode=off vendor/bin/phpunit`: **106 tests / 706 assertions passed**; includes M2/M3 integration/concurrency and M4 tests |
| Focused M4 tests during development | Private/tenant scope, stale writes, exact identifiers/heights, contact/login separation, contact snapshots/withdrawal, both arrival paths, primary-home rollback, no new canonical identity, withdrawn-name privacy, image re-encode and traversal |
| Actual M4 HTTPS/multipart | `bin/verify-m4.php` with test-only credentials/trusted CA: **63 checks passed**, including final selected-site/new-location redirect checks |
| Headless Edge | `node bin/verify-layout.mjs`: **242 checks passed**, widths 320/375/768/1024/1440, M4 forms and existing shared layouts/reference; no desktop control |
| Lint/assets/platform | 122 PHP files linted; five independent public asset copies match; Composer strict validation/platform checks pass including installed GD |
| Dependencies | `composer audit --locked`: no advisories; no package upgrades/framework/service introduced |

Local Composer reported the existing CLI Xdebug log-path warning; checks passed and CLI INI/system diagnostics were not changed. HTTP checks use the established guarded test-web helper, exact Origin/TLS/CSRF and test-only database credentials; its `finally` restores the exact private application configuration and cleans only recorded test-native sessions. No tests receive dev/demo database credentials.

Final HTTP regressions also passed: M2 **111 checks**, M3 **87 checks**, M4 **63 checks**. Each used a fresh guarded test-web window; exact private configuration restoration completed after every suite. Source/secret review and branch CI evidence are recorded in §6.

## 4. Acceptance mapping and remaining verification

All criteria remain subject to owner practical acceptance; automated checks do not constitute visual/manual acceptance.

| Criterion | Implementation / review focus |
|---|---|
| M4-01 | Existing/minimal horse creation, optional profile, both-name search, primary image and shared cards; retain identifiers/history |
| M4-02 | Structured personal/Directory profiles, multiple contact methods/addresses, role filters and explicit contact sharing; no login-email change |
| M4-03 | Emergency/kin details from authorised profile/customer/horse context; necessary projections exclude unrelated private fields |
| M4-04 | Existing/new customer paths, conditional fields, references/status/billing preferences and independent responsibilities; historical prices untouched |
| M4-05 | Both existing-horse arrival paths with consent, canonical reuse, primary-home and package/quota enforcement |
| M4-06 | Organisation/activity profiles, contacts/logo, descriptive titles and existing site/activity scope; no inferred rights/subscription |
| M4-07 | Operated site/facility, personal independent location and external-venue CRUD remain distinct and scoped |
| M4-08 | Scoped providers, multiple methods/categories, effective org/location nominations and explicit horse overrides; private provider notes/ref excluded from horse projection |
| M4-09 | Authorised raster processing/retrieval/change/removal; multipart, SVG/foreign-access rejection and failed-replacement preservation tested |
| M4-10 | Headless responsive/component checks executed; owner visual usability, native 200% zoom, assistive technology and wider browser/device coverage remain manual/outstanding |
| M4-11 | Existing automated protections retained; original-row preservation verified; final CI/source review recorded on completion |

Carry forward all unexecuted M1–M3 accessibility/browser/security coverage requirements, rather than recording passes. Full real-world EXIF/camera variety and assistive-device coverage remain broader testing requirements. Native PHP/Apache logs remain protected and useful, not comprehensively redacted. The privacy gate remains mandatory before secret-bearing URL workflows or real customer data. M0-B remains mandatory before any hosted deployment. No real email, data, payments, care chronology, physical-resource allocation, finance or public publishing is delivered/authorised here.

## 5. One consolidated practical UAT desk

Private offline guide: `C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m4-uat-desk.html`. Private fixture/account metadata is alongside it, outside Git and public roots. The guide contains passwords, exact links, account-switch steps and expected outcomes. Preparation is additive and refuses to reset/recreate an existing fixture marker.

- **Lucy Hart** (`lucy@m4-uat.example`), personal portal: Amber (independent home/profile/provider/photo), Pippin (separate owner-initiated request) and Hazel (choose for the separate yard invitation).
- **Rachel Bennett** (`rachel@m4-uat.example`), organisation portal: Willowbrook Equestrian, Orchard/Meadow yards, Assisted DIY and legitimate zero-cost Yard Companions. Nora Robinson/Rufus demonstrate a customer without a HorseLane account and an established residency.
- Six grouped scenarios: personal profile/horse; Directory/customer/emergency; ready owner-request arrival; pending yard-request acceptance; organisation/location/facility; providers/photos/responsive usability. The guide separates human usability judgements from already automated isolation/security checks.

Useful direct entry points: personal Horses `/index.php/account/horses`, My profile `/index.php/account/records?kind=person`, organisation Directory `/index.php/account/records?kind=contact&organisation=6`, arrival requests `/index.php/account/records?kind=admission&organisation=6`, and canonical visual reference `https://app.horselane.test/index.php/design-system`. Direct record URLs resume through sign-in using an allowlisted relative return destination.

## 6. Source review and publication evidence

Reviewed the 54-file implementation candidate: application/services/views, additive migrations, tests/CLI helpers, shared assets and their five published copies, dependency metadata, workflow and affected specifications. The existing private baseline audit found **zero findings / zero actual database-credential matches**; all 11 existing vendor entries retain matching hashes. Separate scanning against private UAT passwords/codes found no matches. No credentials, original branding ZIP, private configuration, snapshots, logs, mailboxes, session data or uploaded media are included. Original M0_REVIEW.md SHA256 remains `1814BF49097C96051ACF2A3FE12CB0849B5E8BDA4567D5D4650658F8DEBD186F`.

Implementation commit `3a3c20b` passed [GitHub Actions run 50014327309](https://github.com/stuartclennett/HorseLane/actions/runs/50014327309): both MariaDB 11.8.9 and 11.8.10 jobs executed 106 tests / 706 assertions, lint/platform/assets and dependency audit successfully. A final follow-up adds explicit inactive/provider override coverage and fixes site-scoped collection navigation without granting site creation: focused HorseTest **9 tests / 141 assertions passed**, and headless **242 checks passed** again. Follow-up commit `95450c6` also passed [run 50015150001](https://github.com/stuartclennett/HorseLane/actions/runs/50015150001), **107 tests / 721 assertions on each MariaDB version**. Final review additionally exercised admission against an existing M3-linked canonical-alias yard record: the tenant profile is reused rather than duplicated; the focused test passed **1 test / 24 assertions**. Canonical-alias commit `9c1db2d` passed [run 50015547288](https://github.com/stuartclennett/HorseLane/actions/runs/50015547288), both MariaDB versions. Final UAT checks also verified selected-site/new-location creation redirects (63 HTTPS checks), inactive child-facility dependencies and current-versus-retained relationships (focused 2 tests / 41 assertions), plus byte/pixel image limits (1 test / 2 assertions). The final matrix result follows on completion. Hosted image capability/limits and private-media deployment remain M0-B checks; local GD support is not hosting evidence. No main/system/hosting changes were made.
