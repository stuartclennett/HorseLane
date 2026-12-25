# M7.5 permanent tables and record lists

Owner-authorised refinement on `codex/m7-5-record-lists`, based on `9ca4ff0`. Scope: existing application list navigation, responsive column sizing and shared search; permanent guidance in AGENTS.md, UI_Design.md and UX_Design.md. These conventions supersede conflicting mock-ups. Existing unrelated UX/environment/document changes remain outside this package.

No schema migration, new endpoint, permission change, infrastructure, marketing publication, deployment or new deletion capability. No dataset reset or fixture insertion. Recovery is a code revert plus application-only asset consistency verification; business data requires no rollback. Server-side authorisation, escaped output, CSRF, revision and destructive-operation safeguards remain unchanged. Native identifying anchors replace the exact existing navigation destinations; whole-row click handlers are not used.

## Inventory and changes

All 20 PHP templates containing tables or consuming the shared table were reviewed, along with their corresponding card components and dashboards.

| Templates / collection | Disposition |
| --- | --- |
| `components/responsive-records.php`, `customers-collection.php`, `bookings-collection.php` | Optional explicit columns; row headers and content-size hints. Remove navigation-only Action columns; link customer identity and booking/facility identity. Keep independent customer horse links, disambiguating accessible names and original filter/return destinations. |
| `booking.php` | Remove Hire settings navigation column; link facility name to existing hire editor. Keep separate availability-rule links and customer permission record links. |
| `components/event-programme.php`, `events.php`, `components/show-workspace.php` | Remove Entry/Management navigation columns and duplicate card View links. Link rider or horse/rider identity to order details or the existing entry editor. Status and booker information remain visible. Order details already expose running-order/attendance/results editing. Existing generic event/member lists already link identifiers; improve column proportions. |
| `records.php`, `livery.php` | Existing facility, customer, horse, package and residency links retained. Identity fields receive room; short statuses/numeric headings stay compact. |
| `care.php`, `admission-requests.php`, `diary.php`, `personal-events.php`, `components/participation-list.php` | Already use meaningful title/horse/date/event links, without redundant navigation columns. Preserve read-only historical/member projections; do not invent unsupported detail routes. Unrelated diary work remains untouched. |
| `components/venue-planner.php` | Existing facility/session links and booking/block workflows retained. Its equal resource-time matrix is a timetable, not an equal-width record-list convention; retains accessible local scrolling. |
| `components/hire-rule-preview.php`, `event-print.php` | Read-only conflict/slot proposals and printable output; no navigation Action column to remove. |
| `reference.php`, `components/collections-reference.php`, `portals/app.php`, `portals/admin.php` | Reference/fictional projections need no invented record destinations. Shared example uses explicit content-size hints; misleading admin metadata header View renamed Access. Admin remains restricted; captures use its local preview only. |
| `components/horse-card.php`, `components/public-event-list.php`, `components/dashboard-panel.php`, `organisation-dashboard.php` | Identifying heading/name links replace duplicate View links. Remove stretched horse-profile links so independent customer/package links remain independent. |

The shared table now uses natural table layout instead of fixed equal columns. Identity/email content can wrap; short statuses and numbers remain compact. Mobile uses the same semantic record source in source order, with a full-width identity/contact area and no reserved action slot. Removed the obsolete business CSS rule reserving a mobile customer Action cell. Only application asset copies were updated.

### Shared search cause

Two shared rules interacted: a shrink-to-content primary-filter group and an enhanced search input with `width:0`. Customers, bookings and public event search measured **27.59375px** at 1440px. The filter group now has an available-space-aware 26rem basis and the input fills its search box. Actual Customers, bookings, public events and personal care inputs measure **372px** at desktop and **314px** at 390px. No page-specific Customers override was added.

### Deliberately retained operations

No navigation-only Action column remains in the reviewed operational tables. Booking approval/decline/cancel and entry approval/decline/withdraw remain protected controls on details, where the operator sees the affected record. Existing staff-access revocation remains in its access-management context. No operation was moved into a new list column.

Inline Edit class/session links remain on the parent event's detail programme: the identifying class link selects the running order/entry workflow, while the separate link edits class/session configuration. It is not a separate Action column, and removing it would hide an existing distinct destination with no class detail screen. Public Choose this class/session controls remain entry workflow calls to action. Filter View/Show/Apply, print controls and collection-level View all links retain their distinct functions.

## Executed verification

Local application boundary: `horselane_dev`, `127.0.0.1:3307`. Headless native Chrome, separate normal authenticated sessions and TLS verification; no desktop control. Browser interception blocks business-changing POSTs. Only normal login/session/audit/workspace navigation records may change.

| Command | Executed result |
| --- | --- |
| `node tools/ux-audit/record-lists.mjs --before` | 58 checks; 22 initial captures. The eight actual routes at each width provide 16 comparable before frames. Initial fixture frames are excluded from before/after comparisons because their harness frame/font loading was subsequently corrected. |
| `node tools/ux-audit/record-lists.mjs` | **228 checks, 40 captures**, 1440×1000 and 390×1000: 30 actual-route frames and 10 isolated component frames. No page overflow against the requested viewport. |
| `node tools/ux-audit/record-lists.mjs --navigation-only` | **34 checks** passed while isolating native keyboard/return behaviour. |
| `php vendor/bin/phpunit --testsuite Unit --do-not-record-test-run-history` | **155 tests / 1,483 assertions passed** on PHP 8.5.13. Includes existing unrelated local unit tests, not all included in this commit. |
| `php -d xdebug.mode=off vendor/bin/phpunit tests/Unit/SharedCollectionsTest.php --do-not-record-test-run-history` | **8 tests / 60 assertions passed** after updating the shared reference example. |
| `php bin/lint.php` | **315 PHP files passed**. Final reference-only template change separately linted. |
| `php -d xdebug.mode=off bin/publish-assets.php --check` | Application asset copies match; independently maintained marketing excluded. |
| `node --check tools/ux-audit/record-lists.mjs` | Passed. |
| `php -d xdebug.mode=off tools/ux-audit/record-list-preservation.php` | **178 unchanged hash groups**: all business-table rows, private local media and dataset journal match the pre-change baseline. Excludes only normal authentication sessions/rate buckets/audit and workspace navigation preferences. |

Actual routes cover Customers, Naomi's two horses, bookings, show entries/programme, packages, residencies, facility records, members, hire rules, personal care/appointments/participation, public events and the admin preview. A restricted Fiona session receives 403 for Beckholme Customers and succeeds for her permitted Treetops organisation. Native Tab reaches independent horse links; primary-link focus is visible; Enter opens customer details retaining `q=Naomi`, with authorised Edit present. An actual future booking retains cancellation. No business operation was submitted against Avondale.

Additional boundary data is **in memory only**, rendered with the actual templates: 38 customers, two duplicate Alex Morgan names with different record links/horse/email context, an exceptionally long name/email, horse-name search, second-page pagination, and a pending-booking detail exposing approve/decline/cancel. These are component verification, not claims that those records exist in Avondale. Unit tests additionally verify destination uniqueness/context, native controls, single-source rendering, escaped names and independent horse/customer/package links.

During verification, an obsolete public-event CTA assertion was updated to require the single identifying link. A selector quoting error in the browser helper initially interrupted the detail Edit assertion; corrected helper passed without an application routing change. The original fixture harness used an unconstrained/file-origin frame; corrected to a width-constrained actual-origin document and strict viewport overflow measurement. Final evidence above is the corrected run. CLI's pre-existing inaccessible Xdebug log warning was observed; no system/INI change was made.

## Evidence and remaining checks

Local screenshot review: `UX-Reviews/record-lists/index.html`; paired before/after images for eight live routes at both widths, then additional live and explicitly labelled component captures. JSON evidence is in the `before/verification.json` and `after/verification.json` siblings. Generated screenshots, fixture HTML, preservation baseline and private credentials are excluded from Git. The browser tool regenerates the index from available before and current after evidence.

Native-device touch, browser-native zoom, screen-reader semantics and owner visual acceptance remain unexecuted. This focused work does not claim complete milestone acceptance or close carried accessibility/security/privacy/admin/M0-B gates. Complete MariaDB regression is covered by branch CI; local verification for this presentation-only change used unit/template checks and read-only application journeys rather than resetting test or UAT data.

## Branch publication

Implementation `5eb6e47af0089343f4aaa1a480c5ebf78e49e86d` is pushed to `codex/m7-5-record-lists`. [GitHub Actions 51836343119](https://github.com/stuartclennett/HorseLane/actions/runs/51836343119) passed on both MariaDB **11.8.9 and 11.8.10**: **274 tests / 3,001 assertions** per job, **313 linted PHP files**, strict Composer/platform validation, matching application asset copies and zero dependency vulnerability advisories. CI tests the committed package; the higher local lint count includes two unrelated owner files deliberately excluded from this commit.

This evidence-only follow-up stays on the same feature branch. Original working guidance was verified byte-for-byte beneath the appended conventions; unrelated tracked/untracked files remain preserved and unstaged. No main merge, deployment, dataset modification or milestone acceptance has occurred.
