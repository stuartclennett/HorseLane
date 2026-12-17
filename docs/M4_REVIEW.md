# M4 — Core Record Management implementation review

**Status:** ready for focused owner follow-up UAT under F55/F48; M4 remains unaccepted. Baseline evidence below is historical; §7 records the current refinement. Branch `codex/m4-core-records`, from accepted M3 main `ecdb08b` (passing CI `50003711219`). No main merge, deployment or later milestone is authorised.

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
| Local full-suite checkpoint, isolated real MariaDB 11.8.10 | `php -d xdebug.mode=off vendor/bin/phpunit`: **106 tests / 706 assertions passed**; includes M2/M3 integration/concurrency and M4 tests |
| Final complete GitHub Actions matrix | [Run 50018156037](https://github.com/stuartclennett/HorseLane/actions/runs/50018156037), implementation commit `3494f9e`: **108 tests / 732 assertions passed on each of MariaDB 11.8.9 and 11.8.10**, with lint/platform/assets/dependency checks |
| Focused M4 tests during development | Private/tenant scope, stale writes, exact identifiers/heights, contact/login separation, contact snapshots/withdrawal, both arrival paths, primary-home rollback, no new canonical identity, withdrawn-name privacy, image re-encode and traversal |
| Actual M4 HTTPS/multipart | `bin/verify-m4.php` with test-only credentials/trusted CA: **81 checks passed**, including selected-site/new-location redirects, retained organisation context and both complete arrival workflows |
| Headless Edge | `node bin/verify-layout.mjs`: **268 checks passed**, widths 320/375/768/1024/1440, M4 forms and existing shared layouts/reference; no desktop control |
| Lint/assets/platform | 122 PHP files linted; five independent public asset copies match; Composer strict validation/platform checks pass including installed GD |
| Dependencies | `composer audit --locked`: no advisories; no package upgrades/framework/service introduced |

Local Composer reported the existing CLI Xdebug log-path warning; checks passed and CLI INI/system diagnostics were not changed. HTTP checks use the established guarded test-web helper, exact Origin/TLS/CSRF and test-only database credentials; its `finally` restores the exact private application configuration and cleans only recorded test-native sessions. No tests receive dev/demo database credentials.

Final HTTP regressions passed: M2 **111 checks**, M3 **87 checks**, M4 **81 checks**. Each used a fresh guarded test-web window; exact private configuration restoration completed after every suite. Source/secret review and branch CI evidence are recorded in §6.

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

Implementation and follow-up CI passed on both MariaDB versions. The final implementation checkpoint is `3494f9e`, [run 50018156037](https://github.com/stuartclennett/HorseLane/actions/runs/50018156037): **108 tests / 732 assertions per version**, plus lint/platform/assets/audit. The final compatibility follow-up passes targeted contact revision/email checks (1 test / 10 assertions), complete M4 HTTPS workflows (81 checks) and headless layout checks (268). That complete final matrix has passed. The subsequent evidence-only documentation commit is also checked by the same workflow; latest branch CI status is supplied in the handover. Hosted image capability/limits and private-media deployment remain M0-B checks; local GD support is not hosting evidence. No main/system/hosting changes were made.

The expanded end-to-end arrival check exposed a missing shared-header input, returning a safe 500 before the owner-choice screen rendered. The input was supplied and both complete arrival paths now pass over HTTPS; no CSRF, Origin, session or TLS control was weakened. Create redirects, canonical-alias reuse, inactive-child dependencies, current-versus-retained relationship labels and legacy-contact stale-edit handling are also covered by the final focused checks. No current application failure is being carried as a passing result.
## 7. Owner UAT refinements — F55

The owner authorises this consolidated refinement on the existing M4 branch. DECISIONS.md F55 and M4_CORE_RECORDS.md §14 supersede the earlier manual-current-snapshot and broader-photo implementation defaults; M4 remains unaccepted, with no merge/deployment/M5 authority.

### Changed functionality

- One comprehensive Add/Edit Horse form, including every available optional profile field and integrated upload/replace/remove. Profile and optional image metadata save together; failures leave the prior record/image intact. Existing limited shared-horse edit grants remain basic-only, without access to private profiles.
- My profile resolves the signed-in person's own detailed record. Person emergency/NOK precedes additional contact methods/addresses in collapsible sections. Photographs are limited to horses/people, with organisation logos; provider/location/facility/activity controls and writes are removed. Existing upload files/metadata and legacy emergency data are retained, not cleaned up or silently dropped.
- Controlled, multi-category provider lookups with global seeded entries and private scoped extensions. Known legacy aliases and unknown scoped labels are migrated without changing original provider JSON. New nominations require the corresponding category; existing differently classified nominations are retained for review, disabled as new choices rather than silently reassigned. Appropriate scoped horse editors receive basic provider choices, not the private directory/notes/account references. Providers retain their own emergency telephone, without person emergency/NOK forms.
- Confirmed active customer relationships expose a live name/contact/address projection and appropriate operational emergency data. DOB/private personal notes/emergency notes/private horse records are excluded. Organisation-wide authorised readers see basic eligible owned/current accepted-loan/shared horse identification; scoped staff are restricted to relevant current site/residency contexts. Scoped local contacts also exclude private customer notes/DOB/billing preferences. Personal details are read-only to organisations; non-user local contacts remain independently editable. Ended links stop live access, with retained historical snapshots never labelled as current. Inactive linked-customer metadata can be reactivated without manually copying personal details. Existing manual update/share actions are disabled.
- One Customers/shared Directory entry and Organisation setup entry; contextual existing staff/activity configuration; correct Arrivals & history/Arrival requests highlights, contextual requests and shared navigable breadcrumbs. Owner collections default to all authorised locations; site filters and site-operation permission checks remain explicit.
- M5 is recorded as owner-identified Horse Care and Extended Operations with a reusable month/week/upcoming-event agenda calendar. No calendar/care code is implemented; finance/later requirements remain in the roadmap for subsequent sequencing review.

### Schema and preservation

Reviewed additive 0010_provider_categories is applied to local test/dev with explicit InnoDB and restrictive scope/provider FKs. Initial isolated rehearsal caught a collation mismatch in the membership backfill: only the two new test tables and 22 static categories existed, with zero provider/membership rows. The documented test-only recovery recreated those migration-owned tables and failed history row after explicit ASCII comparisons were added; no earlier applied migration/checksum or development data was changed. Corrected rehearsal then passed before dev application.

Protected pre-refinement dev snapshot: 42 tables, SHA256 `70a9ffdfd23a75fe87bc7b511d1434d0c22b1c5e278af23347c69f0166c50302`. The read-only comparison found **913 original rows, zero changed/missing**. Existing accounts, owner UAT records, uploaded media, historical admissions and package agreements were not reset. Recovery remains additive/forward repair; destructive restore/drop needs separate approval. No system configuration, credentials, privileges or hosted services changed.

### Executed checks and remaining handover

- Consolidated local PHPUnit checkpoint: **111 tests / 775 assertions passed**, isolated real MariaDB 11.8.10. Final additional scoped-read/provider-choice checks passed **12 HorseTest tests / 200 assertions**, plus focused current-context/reactivation checks **5 tests / 65 assertions**. Final implementation commit `e823969` passed [CI run 50057494857](https://github.com/stuartclennett/HorseLane/actions/runs/50057494857): **111 tests / 786 assertions on each of MariaDB 11.8.9 and 11.8.10**, plus lint/platform/assets/dependency checks.
- Trusted HTTPS regressions: M2 **111 checks**, M3 **87 checks**, M4 refinement **109 checks** at the recorded passing checkpoint. Each suite used a fresh guarded test-web window; exact private configuration restoration completed. The expanded arrival check caught a provider-error fallback accidentally referencing an out-of-scope variable; it was removed, and both end-to-end arrivals passed again. No security control was weakened.
- Headless Edge: **307 checks passed**, 320/375/768/1024/1440px, including comprehensive creation, current-customer, category and consent forms. No physical desktop control, native-zoom pass or manual accessibility claim.
- Lint **128 PHP files**, Composer strict validation/audit and independent public asset-copy checks passed. Final CI also linted all **128 PHP files**; no new runtime dependency/framework/service.

Private focused guide: `C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m4-follow-up-uat.html`; it reuses existing private credentials, provides five changed-functionality scenarios, direct URLs and a synthetic upload PNG, and never changes/resets database fixtures. Do not repeat the original M4 walkthrough or automated security suite. Owner judgement remains needed for the changed workflow clarity, visual presentation, keyboard/native 200% zoom and wider accessibility/browser coverage. Logging privacy and M0-B gates remain open; unexecuted checks remain outstanding. The unrelated untracked dental reference PDF is preserved and excluded from this change.


F55 publication review: 35 intended files audited, zero actual scoped-database/UAT secret matches. No runtime uploads, private guide/credentials/configuration, backup, certificate or unrelated reference PDF is committed. Implementation CI above is complete; the subsequent evidence-only documentation push is checked by the same workflow, with final branch status reported in the handover. Main remains the accepted M3 baseline; no merge, deployment, M5 implementation or system change occurred.
