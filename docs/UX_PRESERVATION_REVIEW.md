# Horse UX preservation — 26 December 2026

Owner scope: permanent governance/UX protection and personal/business Horse list/detail corrections; no milestone start, merge, deployment, infrastructure work or canonical-data changes. Branch: `codex/m7-5-sidebar-navigation`. Existing sidebar/table/dashboard corrections and unrelated working changes are preserved.

- Root `AGENTS.md` now contains concise permanent scope/minimal-change/preservation rules. Historical checkpoints moved verbatim into `DEVELOPMENT_CHECKPOINTS.md`; applicable decisions and gates remain binding. Root is below 32 KiB. `rg --files --hidden -g AGENTS.md -g AGENTS.override.md -g '!vendor/**' -g '!UX-Reviews/**' -g '!.git/**'` found only the root instruction file. Historical scope/publication holds are superseded only by this owner's task authority.
- `UX_Design.md` records the standing visual requirements; `UI_Design.md` references them. Versioned contract: `tools/ux-audit/presentation-requirements.json`, inherited by screen families in the existing inventory/capture/report/verification tools. Missing protected components fail verification; no approved baseline is replaced/promoted. CI runs the existing toolkit tests.
- Causes: business Horses had no seasonal-heading branch and retained pre-M7.5C inline filters/context panels; comprehensive horse records used a plain heading; personal editing remained below its existing hero. Horse card photos were lazy and initially undecoded in captures: all 18 original Beckholme images loaded after real scrolling/decoding. No failed/denied requests were found on those screens; no photograph or demonstration record was replaced. Failed requests now remain distinguishable from intentional missing-photo placeholders and fail the contract.
- Corrections: original seasonal artwork, account themes, horse photos/fallbacks, hero Add/Edit, compact business context/switching, shared search/location/package filters and matching Health & care/Livery management action groups. Existing `Horse details` opens comprehensive information and contacts, so its accurate caption is `Horse information & contacts`. Arrival requests remain in Livery Management navigation; detail history/owner-connection disclosures remain initially closed. Stable Horses navigation was already corrected and retained. Equivalent personal/business comprehensive horse list/detail routes now use the same seasonal family. Other approved seasonal consumers were reviewed against templates/history and declared in the inventory; uncertain nonseasonal designs were left unchanged.

## Executed verification

| Command | Result |
|---|---|
| `php -d xdebug.mode=off bin/lint.php` | 320 PHP files passed |
| `php -d xdebug.mode=off bin/publish-assets.php --check` | Passed; marketing excluded |
| `php -d xdebug.mode=off vendor/bin/phpunit --testsuite Unit --filter 'UxPreservationTest\|ExperienceTest\|SharedCollectionsTest\|SidebarNavigationTest'` | 20 tests / 225 assertions passed |
| `node --test tools/ux-audit/toolkit.test.mjs` | 11 tests passed, including deliberate missing-component failures |
| `php -d xdebug.mode=off vendor/bin/phpunit --testsuite Integration --filter 'HorseTest\|CareTest'` | Real isolated MariaDB: 24 tests / 345 assertions passed |
| `node tools/ux-audit/horse-preservation.mjs --before`, then without `--before` | 8 before + 8 after originals at 1440px/390px; final 124 checks passed, five themes, comprehensive record variants, search/filter clear/context and deliberate failed-photo detection |
| `git diff --check` | Passed |

Before/after desktop/mobile comparison: ignored `UX-Reviews/horse-preservation/index.html`, with original images and JSON in `before/` and `after/`. Actual local HTTPS Avondale Beckholme/Milan and Lauren's personal Bonito screens; normal sign-in, no business writes. Theme changes were browser-local, never saved. These are candidate evidence, not owner acceptance. Credentials/media/private journals and earlier audit packages remain outside Git.

The optional existing `node bin/verify-layout.mjs --banner-only` first hit an Edge startup timeout. A single rerun with process-only `HORSELANE_HEADLESS_BROWSER` set to the audit's working Chrome reached the **pre-existing** `ux-yard-dashboard: inconsistent shared minimum banner height` assertion. That checker expects generic 200/220px minimums; approved business CSS uses 165px desktop and its own mobile sizing (UI_Design.md business-banner range). Dashboard CSS and that unrelated assertion remain unchanged. Recommendation: reconcile this older checker with approved family-specific requirements in a separately scoped correction; do not redesign the dashboard to satisfy it.

No migration, schema, dependency, system configuration or marketing change. Native-device/touch/screen-reader/owner visual acceptance and carried security/privacy/admin/M0-B launch gates remain unexecuted/open. Full local regression/catalogue regeneration was not repeated for this focused task; branch CI supplies its established complete MariaDB regression. Publication evidence follows below.
