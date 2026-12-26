# Development-only UX audit toolkit

M7.5A establishes an honest visual baseline before further UX changes. It does not redesign application screens or implement onboarding. The public marketing website, hosting and system configuration are excluded. Owner visual acceptance remains required.

## Run on the existing Windows development machine

Requirements are the existing PHP CLI with PDO MariaDB/GD, Composer-installed application dependencies, Node with built-in WebSocket support, PowerShell and installed Chrome or Edge. No npm packages, service, framework or CDN are added. Local trusted HTTPS and the existing test database on **127.0.0.1:3307** must already work. Do not run the application regression suite concurrently with a capture.

From the repository root:

```powershell
$audit = 'D:\OneDrive\Websites\HorseLane\UX-Reviews\review-2026-12-22'
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode All -Output $audit
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode Capture -Output $audit -Portal my -NoZip
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode Capture -Output $audit -Area diary -NoZip
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode Capture -Output $audit -Screen my.diary.edit -NoZip
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode Capture -Output $audit -Screen my.diary.edit -Viewport mobile -NoZip
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode Capture -Output $audit -FailedOnly -NoZip
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode Capture -Output $audit -ThemeOnly -NoZip
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode Catalogue -Output $audit -Reviews C:\ReviewNotes\HorseLane-UX-Reviews.json
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode Verify -Output $audit
```

`Inventory` emits the current source inventory without opening the application. `Catalogue` rebuilds the HTML/reports from existing captures without database access. `All` captures and verifies before ZIP creation. Other modes may be followed by `Verify`; `-NoZip` avoids repeated large archives. ZIP refreshes receive a fresh suffix instead of overwriting an existing archive. Uncatalogued PNGs from earlier failed/replaced attempts are preserved in a sibling `-prior-captures` directory before packaging; only current manifest images remain in the review ZIP. A partial run retains other captures in the same candidate directory. Its selection and per-capture timestamps remain in the manifest. Failures are explicit; failed-only includes unavailable/unsupported states and leaves their explanations visible.

For a repeat run, use a **new** directory and explicitly select the previous package:

```powershell
$next = 'D:\OneDrive\Websites\HorseLane\UX-Reviews\repeat-2026-12-22'
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode All -Output $next -Screen my.diary.edit -Baseline $audit
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode Compare -Output $next -Baseline $audit -NoZip
```

The previous baseline is read only. New/removed screen IDs, changed source/controller selector values and per-capture new/changed/unchanged/unavailable comparisons are recorded. The catalogue offers before/after and difference views. A selected-screen run cannot claim comparisons for uncaptured screens. PNG comparison uses maximum RGB-channel difference **greater than 16**, counts dimension differences, and reports changed pixels/percentage. No masks are currently applied. Current dates, server-selected season, reminders and real rendering remain visible; legitimate drift must be reviewed rather than automatically declared a defect. Repeatable synthetic record dates use the fixture's persisted anchor. Browser viewport/device scale, reduced-motion preference, fonts and lazy image loading are consistent. This is not a cross-browser or native-device baseline.

Every output starts as a **candidate**. Only after explicit owner acceptance should a reviewer add `accepted-baseline.json` to that package to mark it immutable; the runner refuses that directory. It never promotes or overwrites an accepted baseline automatically. Keep immutable baseline archives and portable review JSON separately backed up.

## Fixture and routing isolation

The fixture CLI uses the existing scoped test credentials and refuses any database other than `horselane_test` on port 3307. It creates its own random namespace of fictional accounts, organisations, horses, care, memberships, shows, teaching and bookings. It does not reset canonical dev/demo/manual-UAT profiles. Synthetic delivery stays in a private local file transport. No real email, payment or external requests are made.

Private credentials, sessions, delivery codes, media and exact row caches live under `%LOCALAPPDATA%\HorseLane\runtime\ux-audit`, outside the checkout and review package. `HORSELANE_AUDIT_PRIVATE` can select another absolute private directory. Seed checkpoints are repeatable; they do not recreate existing audit records on each capture. The audit owns only its namespace's account/person/organisation roots and dependent rows. Its exact PK rows are privately cached and parked between runs, then restored transactionally with foreign-reference checks; generated columns are recomputed by MariaDB. No schema migration or database privilege change is needed. Shared lookup rows are not removed. Do not run schema-changing tests concurrently. A schema/cache mismatch stops safely; preserve the cache and start a fresh private namespace rather than reset unrelated data.

The PowerShell runner takes an exclusive audit lock, temporarily points the **private application configuration** at the isolated test runtime, then restores the original bytes and verifies their hash in `finally`. It does not change Apache, services, certificates, hosts or LAN settings. The local application briefly serves synthetic audit data during this operation: avoid manual UAT during capture. Headless browser network interception permits only the four existing local HTTPS application hosts and the sign-in/guest-verification/readonly preview actions needed for capture; save/confirm/delivery operations are blocked. Fixture commands use the established domain services.

After an interrupted process, preserve the private backup and run:

```powershell
php -d xdebug.mode=off tools/ux-audit/fixture.php restore
php -d xdebug.mode=off tools/ux-audit/fixture.php park
```

Routing recovery refuses to overwrite an independently changed configuration. Resolve such a conflict explicitly using the retained private original; never print that configuration or fixture context. `unpark` restores only cached audit rows for investigation. Normal runs do this automatically. Do not commit private data or generated output.

## Inventory, capture and audit evidence

`inventory.mjs` is the stable-ID, declarative screen/scenario catalogue. Extend it with a design ID, portal, functional area, type, route, role, source references and optional variants/interaction. IDs identify designs or significant states, not one horse per ID. Existing route/controller allowlists, views, navigation and tests informed the inventory. `source-ledger.json` fingerprints those sources and controller selector values so subsequent changes can prompt inventory review; this is not proof that arbitrary new code has automatically been classified.

Desktop 1440×900 and mobile 390×844 produce full-page originals, with initial viewport captures for important screens. Tablet 768×1024 and small mobile 320×740 receive geometry/content checks throughout; significant column/height/overflow/image differences also retain PNGs. Individual `-Viewport` forces that device's image. Device scale is 1. Failed HTTP/status/authentication/content prerequisites are recorded, never silently substituted with a login or blank page. Native before-unload dialogs are handled but are not represented as page screenshots.

The manifest records actual application Git HEAD **and a digest of working application sources**, so pre-existing uncommitted UX refinements are represented accurately. Tooling changes do not alter that application digest. Screenshots capture the existing application without replacing HTML, styles, artwork, data or design. Colour-vision emulation is explicitly labelled; it is not participant testing. Theme-only samples include all available account themes across Home, populated horse list, diary form and booking status list. Conservative opaque text/background contrast sampling excludes artwork, transparency and disabled opacity; confirm flagged pairs in context.

Current business-screen seasonal imagery is selected server-side. The existing shared component reference has a four-season disclosure: the toolkit opens and captures it as the real development reference, with Spring/Summer/Autumn/Winter examples explicitly labelled. Existing `Experience` unit tests also verify four-season mapping. There is no controlled seasonal HTTP override for business pages; do not fake those screens or introduce a production route. Privileged administration is deliberately disabled; its denial screen is captured and absent admin tools are exclusions. Downloads are listed as nonvisual, not fabricated as screens. Coverage reports retain inaccessible states and missing fixture prerequisites explicitly.

Automated geometry, labels, control counts, touch heights and sampled contrast are measurements with limitations. Recommendations and representative visual review are labelled separately. A successful browser action is not evidence of human usability, screen-reader support, colour-blind user acceptance or native touch comfort. Findings are grouped by shared cause, use stable IDs and are not automatically fixed during this milestone.

## Offline review and portable decisions

Extract the ZIP and open `index.html` directly. All assets, fonts, thumbnails and originals are local relative files; `data.js` embeds catalogue data without runtime fetch or a CDN. Use search and portal/area/device/type/severity/coverage/review filters. Open an entry for zoom, desktop/mobile or before/after comparison, original resolution/download and associated findings. URL fragments use stable screen IDs. Arrow keys move between entries; Escape closes the viewer.

Each screen supports Not reviewed, Accepted, Minor changes, Redesign required, Functional issue or Deferred, plus free-text notes. **Export reviews** saves portable JSON; **Import reviews** merges it into a later package by stable ID, retaining unknown IDs. Local storage is convenience only. A changed appearance digest is clearly flagged against a previously reviewed screen. The generator can embed an exported file through `-Reviews`; a browser cannot silently rewrite the package. Do not mistake browser storage for a backup. Generated review decisions remain outside Git.

Verification:

```powershell
node --test tools/ux-audit/toolkit.test.mjs
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode Verify -Output $audit
$env:XDEBUG_MODE = 'off'
php vendor/bin/phpunit
```

See `M7_5A_REVIEW.md` for executed commands, coverage, failures and exclusions from the initial package. Full application tests must run after routing restoration and fixture parking. Manual visual acceptance belongs to the owner. Further UX redesign/onboarding requires its own authorised workstream.

For a later audit after the persisted fixture's event/availability dates have aged, use a fresh absolute `HORSELANE_AUDIT_PRIVATE` directory to seed a new namespace with today's anchor. Keep the previous private cache and accepted review package for comparison. Do not automatically reset old records or hide their legitimate ageing. The same fresh-namespace approach applies after schema changes invalidate a parked row cache; a failed prerequisite is reported explicitly until a compatible namespace is selected.

## M7.5B functional verification and finding lifecycle

`tools/ux-audit/verify-baseline.ps1 -Baseline <original-folder> -Archive <original-zip> -Report <new-output>/baseline-integrity.json` checks every original archive file against its retained folder without rewriting either. Additional owner review files remain untouched. The M7.5B guest quote uses a different fictional horse from its existing confirmed entry, preserving normal duplicate-entry validation.

A later run can supply `-Milestone M7.5B`; recaptures/catalogue regeneration retain the saved milestone when none is supplied. Its generated milestone report is selected by that label. The read-only capture policy is unchanged. CDP now waits for the requested document loader and recognises named actions on multipart care forms; it does not treat a prior loaded page as a completed navigation.

The separate, intentionally mutating M7.5B verifier is restricted to a dedicated synthetic namespace and exact test routing. It performs real normal guest verification and UI saves; it never injects a verified session. For example:

```powershell
$auditPreviousPrivate = $env:HORSELANE_AUDIT_PRIVATE
try {
    $env:HORSELANE_AUDIT_PRIVATE = Join-Path $env:LOCALAPPDATA 'HorseLane/runtime/ux-audit-m7-5b-functional'
    & tools/ux-audit/Invoke-UXAudit.ps1 -Mode Functional -Output 'D:\OneDrive\Websites\HorseLane\UX-Reviews\M7.5B-functional' -NoZip
} finally {
    $env:HORSELANE_AUDIT_PRIVATE = $auditPreviousPrivate
}
& tools/ux-audit/Invoke-UXAudit.ps1 -Mode All -Milestone M7.5B -Output 'D:\OneDrive\Websites\HorseLane\UX-Reviews\M7.5B-2026-12-22' -Baseline 'D:\OneDrive\Websites\HorseLane\UX-Reviews\M7.5A-2026-12-22'
```

Do not run this verifier simultaneously with regression tests or a capture. Its browser actions permit only the additional save/confirm/book/note/cancel/withdraw steps used by these tests, and the script refuses the canonical audit private directory. Audit-row parking intentionally does not globally reset shared-schema throttle buckets, which have no account foreign key: protective limits and normal expiry remain intact. Bounded maintenance tests must tolerate more than one existing batch while rolling their database work back.

The reusable measurements now include `UXA-RIDERS-001` (blank rider-information label) and `UXA-DATE-001` (overdue requirements appearing in an upcoming agenda). Existing fixture organisations use Europe/London; extend the measurement's timezone metadata before using a differently zoned scenario. These rules are diagnostics, not UI fixes or proof of whole-application usability.

When comparing, open baseline findings remain open unless explicitly listed in the output's `resolutions.json` as verified resolved, with stable ID/title/evidence. The catalogue reports the resolution count and the findings report lists that evidence. Do not mark a finding resolved merely because its pixels changed or a screen was not selected. Recovered blocked screens are recorded separately from unavailable before-image comparisons. No accepted baseline is promoted automatically.

## M7.5C shared-component verification and candidate comparison

Use the existing harness and a dedicated private test namespace for C-only additive duplicate-customer, authorised-horse and fresh approval scenarios. Previous audit namespaces/packages and canonical demonstration profiles are preserved. The new Shared mode performs actual normal HTTPS sign-ins and GET/dialog/record journeys, plus one explicitly isolated approval, rather than substituting HTML or verified sessions. Native dialog, no-script, keyboard/touch, sort/count/privacy and all-theme geometry checks are distinct from human accessibility acceptance.

```powershell
$previousPrivate = $env:HORSELANE_AUDIT_PRIVATE
try {
    $env:HORSELANE_AUDIT_PRIVATE = Join-Path $env:LOCALAPPDATA 'HorseLane/runtime/ux-audit-m7-5c'
    & tools/ux-audit/Invoke-UXAudit.ps1 -Mode Shared -Milestone M7.5C -Output (Join-Path (Get-Location) 'UX-Reviews/M7.5C-functional-2026-12-23') -NoZip
    & tools/ux-audit/Invoke-UXAudit.ps1 -Mode All -Milestone M7.5C -Output (Join-Path (Get-Location) 'UX-Reviews/M7.5C-2026-12-23') -Baseline (Join-Path (Get-Location) 'UX-Reviews/M7.5B-2026-12-22')
} finally { $env:HORSELANE_AUDIT_PRIVATE = $previousPrivate }
```

Do not run database regressions concurrently with these tools. The established guarded routing backup/hash restoration and fixture parking remain unchanged; this is test execution, not infrastructure work. Shared output is shared-verification.json with explicitly retained earlier attempts; it is not a screen catalogue. The full All run creates the new candidate catalogue/ZIP. Keep baseline comparison limitations, fixture/date/count differences and pre-existing working-source changes visible. Four-season compact banners are explicitly labelled development-reference captures, not fabricated seasonal business pages. No accepted-baseline marker is created automatically. See M7_5C_REVIEW.md for actual execution and remaining manual checks.


## M7.5D reruns and preserved candidate comparison

Use the existing guarded runner with process-only HORSELANE_AUDIT_PRIVATE set to the private HorseLane/runtime/ux-audit-m7-5d child. Mode Business runs normal HTTPS sign-ins and the nine real dashboard/show/planner scenarios, scoped denials, contextual returns and a protected synthetic approval; Mode Shared verifies the carried C patterns in the same dedicated namespace. Fixtures are additive/idempotent; canonical registry/data and older namespaces remain untouched. Every guarded run restores routing by hash and parks only owned rows.

D extends stable inventory IDs with show workspace, private planner, permitted site/instructor/venue states and the development-only seasonal gallery. Full All capture compares with the preserved M7.5C-2026-12-23 package, followed by explicit theme/colour-vision states where needed. Screenshot differences include actual dates and declared synthetic scenario changes. A full-pass comparison may be retained for unchanged image/application digests while replaced/new keys are compared through the same comparator; final offline verification checks every actual screenshot hash. No automatic finding closure, owner visual acceptance or baseline promotion. Native zoom/touch/screen-reader and carried security/privacy/launch checks remain manual/gated. See M7_5D_REVIEW.md for actual results and limitations.


## Coordinated E–G focused review — F78

Use the existing guarded tools with HORSELANE_AUDIT_PRIVATE set to HorseLane/runtime/ux-audit-m7-5efg. Fixtures remain isolated in horselane_test on 3307 and preserve all canonical data. verify-workflows.mjs exercises editors, saved values/server feedback, independent first horse/photo/location, permission denial, six widths and five themes. verify-functional.mjs also accepts this explicit namespace for complete synthetic public guest journeys. Restore/hash-verify routing and park owned rows in finally; do not run database regressions concurrently.

For the one catalogue, use -Focused with an explicit -Screen list and desktop/mobile captures, milestone M7.5G and the M7.5EFG output directory. Compare with preserved D only after final captures. The focused inventory and outsideFocusedReview list explicitly exclude unchanged designs from new coverage; they are not removals. Do not regenerate unchanged D artefacts or promote a baseline. All five inherited minor findings remain unless explicitly verified and disposed; G guidance implementation alone is not human onboarding acceptance. See M7_5_EFG_REVIEW.md for actual results and the private grouped guide.

## Permanent presentation contracts and focused Horse review

`presentation-requirements.json` is the versioned mandatory-component inventory. `presentation.mjs` resolves inherited screen families and explicit permission/empty/denial exceptions. Extend it for new screens from approved requirements; record intentional owner-approved changes, never silently weaken requirements or promote baselines. Full captures record `metrics.presentation`; Verify fails mandatory-component violations even when HTTP succeeds. The report groups these as UXA-PRESERVATION-001. Earlier packages lacking this new measurement retain their historical evidence, not a claimed preservation pass.

`node tools/ux-audit/horse-preservation.mjs --before` and then without `--before` capture actual read-only Avondale Beckholme/Milan and personal list/detail pages with the existing guarded CDP browser. Output: ignored `UX-Reviews/horse-preservation/index.html`, desktop/mobile originals and JSON. It scrolls/decodes original lazy photos before judging loading, retains initial loading observations, checks five themes without saving preferences and never submits business writes. Existing private Avondale journal/credentials remain outside the checkout. Run `node --test tools/ux-audit/toolkit.test.mjs` and focused PHP presentation/sidebar/collection tests. Preserve prior audit packages.
