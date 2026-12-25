# M7.5 permanent sidebar correction

Owner-authorised HorseLane-Sidebar.zip correction on `codex/m7-5-sidebar-navigation`, based on `3a0f16a`. Extracted into ignored `UX-Reviews/sidebar/source`; read Codex-prompt.md and Sidebar-navigation.md and exercised the interactive HTML's activity switch. The archive and original owner HTML remain untracked and unchanged. Permanent authority: [SIDEBAR_NAVIGATION.md](SIDEBAR_NAVIGATION.md), referenced from AGENTS.md, UI_Design.md and UX_Design.md. Its conventions supersede conflicting older sidebar mock-ups.

## Implementation and boundaries

- `SidebarNavigation` centralises initial activity defaults, current-route identities and the unrelated public preference namespace. Every permitted nonempty group, including single-link/future groups, renders through one native `details/summary` component. No heading whitelist or exclusive accordion. Account's protected Sign out remains inside Account.
- Fresh business login opens Overview plus the existing primary activity's permitted group: livery, club, venue or instructor. Existing active activity ID order supplies the context; a mixed organisation opens one primary group. Missing/forbidden groups stay absent; an unavailable primary leaves only Overview. Personal destinations remain intact, with Personal/current section revealed.
- Client tab-session choices are scoped by a fresh server-session preference namespace, portal, organisation and primary activity. Unauthenticated requests clear the namespace; another account also gets a fresh one. It is not an authentication reference, cookie/session ID or CSRF token. No `localStorage`, database preference, new endpoint or migration. Stored presentation state cannot grant permission or add a link.
- Normal anchors retain all existing destinations and selected context. Horse records/details/editors resolve to Horses, never Dashboard. New destination families reveal their section; a subsequent deliberate collapse persists within that family and visibly marks the closed containing heading.
- Native headings carry right/down indicators; links carry decorative outlined diamonds, filled with active text colour on the theme's active background. Desktop has natural document flow with no sticky bounded inner scroll area. Mobile retains Bootstrap drawer focus management, vertical scrolling and a reachable Close control. The Close control's negative margin was corrected for 320px/200% text; it has a minimum 44px target. Skip-link width can wrap at enlarged text sizes.

No schema, role/capability, authentication-policy, infrastructure, hosting, marketing, application-width, saved-theme or business-data change. Existing organisation services remain the authority boundary. Ordinary authentication/session/audit/workspace navigation may update; credentials, photos, relationships and business rows are preserved. Revert the scoped code/assets to recover; no data rollback is needed. Existing unrelated owner edits remain outside this package, including diary and environment work. Guidance was appended without changing its original working prefix and is staged separately from those unrelated edits.

## Durable regression coverage

| Check | Coverage |
| --- | --- |
| `tests/Unit/SidebarNavigationTest.php` | Yard/club/venue/instructor/mixed/restricted/missing defaults; every future/single-link/empty group; native controlled disclosures; active horse/related routes; namespace account/fresh-login isolation; personal destinations. |
| Existing `tests/Integration/OrganisationWorkspaceTest.php` | Actual MariaDB capability/activity filtering, restricted staff/site isolation and combined organisation navigation. |
| `tools/ux-audit/sidebar-checks.mjs` | Enumerates all rendered groups: native mouse/Space toggles, independence, visible keyboard focus, hidden content and Tab order, leaf decoration/current destination. Called by existing `verify-shared.mjs` as well as the focused verifier. |
| `tools/ux-audit/sidebar.mjs` | Actual local account journeys, context/fresh-login isolation, stable active routes, deliberate collapse/new destination, no-script access, native mobile focus trap/Escape/return, short windows, 320/390px, 200% text, five themes and forced colours. |
| `bin/sidebar-fixtures.php` | In-memory component-only yard, club, venue, restricted, mixed and long future section cases. No runtime/database loading or fixture insertion. |
| Existing audit inventory/engine/toolkit tests | `shared.sidebar.navigation` includes default activity, Horse records, denied staff and all-expanded states. Captures target the sidebar, reset its presentation choices for deterministic defaults, and open the real drawer at mobile widths. |

The existing full shared verifier requires its disposable audit namespace; it was not pointed at Avondale or run with business-changing audit operations. Its reused sidebar checker was executed directly against real local accounts and isolated components. The full historical audit catalogue was not regenerated or promoted. Changed engine paths received syntax/toolkit checks; a new complete catalogue remains a future audit execution, not claimed evidence here.

## Executed checks

Local web boundary remains `horselane_dev` on `127.0.0.1:3307`; separate scoped MariaDB tests use `horselane_test` on the same explicit port. Native headless Chrome, trusted HTTPS, normal logins and separate browser contexts; no desktop control. Browser interception permits login and specifically tagged sign-out forms, while blocking business-changing submissions.

| Command | Result |
| --- | --- |
| `node tools/ux-audit/sidebar.mjs --before` | **36 checks / 12 actual before captures**, six routes at 1440px and 390px, plus interactive reference inspection. |
| `php -d xdebug.mode=off vendor/bin/phpunit tests/Unit/SidebarNavigationTest.php tests/Unit/AccountViewTest.php tests/Unit/CareFieldsTest.php --do-not-record-test-run-history` | **26 tests / 186 assertions passed**. |
| `php -d xdebug.mode=off vendor/bin/phpunit --testsuite Unit --do-not-record-test-run-history` | **160 tests / 1,547 assertions passed**, including preserved unrelated local owner tests. |
| `php -d xdebug.mode=off vendor/bin/phpunit tests/Integration/OrganisationWorkspaceTest.php --do-not-record-test-run-history` | **7 tests / 72 assertions passed** on real MariaDB, using only the existing protected test target. The first sandboxed attempt refused to resolve that protected configuration; the authorised scoped rerun passed without changing guards/configuration. |
| `node --test tools/ux-audit/toolkit.test.mjs` | **9 tests passed**, including navigation scenarios/capture and explicit denials. |
| `php -d xdebug.mode=off bin/lint.php` | **319 PHP files passed**; local count includes unrelated owner files. |
| `php -d xdebug.mode=off bin/publish-assets.php --check` | Passed; only application CSS/new script copies updated, marketing excluded. |
| `node --check` for sidebar.js, sidebar.mjs, sidebar-checks.mjs, run.mjs and verify-shared.mjs | Passed. |
| `node tools/ux-audit/sidebar.mjs --layout-only` | **260 checks / 4 focused captures passed** after the drawer-header correction. Five explicit existing dashboard reflow notes; no navigation overflow. |
| `node tools/ux-audit/sidebar.mjs` | Final consolidated run **828 checks / 26 after captures passed**; includes all state, permission, keyboard, fixture and layout cases, with five explicit existing dashboard reflow notes. |
| `php -d xdebug.mode=off tools/ux-audit/record-list-preservation.php` | **178 unchanged hash groups** after the final run: business rows, local media and private dataset journal. Only normal authentication/audit/workspace navigation records are excluded. |

Screenshot review: ignored `UX-Reviews/sidebar/index.html`, with **12 matching live desktop/mobile before-and-after pairs** and 14 additional after frames (closed-current heading, expanded/short-window navigation and explicitly labelled component fixtures). Machine-readable results are in `before/verification.json`, `after/verification.json` and `after/layout-verification.json`. The reusable verifier regenerates the index from available before/current after evidence. Generated screenshots, extracted source, fixtures and private data are excluded from Git.

### Findings and limitations

At 320px with 200% CSS text enlargement, existing dashboard panels behind the drawer extend to approximately 356px. Diagnosis identified dashboard grid/panel content, not a newly wide sidebar. Dashboard styling is deliberately unchanged and no overflow is hidden. Real navigation bounds/final-control reachability are checked separately; the isolated long-label frame must satisfy strict whole-page bounds at both text sizes. Ordinary live desktop/mobile captures also require whole-page bounds. This existing dashboard reflow issue remains open, independently from the corrected navigation.

A mouse-focused summary initially failed a helper's keyboard-focus assertion: the helper now establishes native keyboard modality before checking focus visibility. A no-organisation unit expectation was corrected to reveal the existing current Organisation chooser group. An exceptionally long 200% label can be taller than a short viewport: its reachability assertion requires native focus and at least a 44px visible target rather than requiring the entire label to fit one screen; normal scrolling retains its full text. None of these corrections weakened application behaviour. Focused diagnostics found and corrected the actual mobile Close-control margin and skip-link width issue; final verification uses served application CSS, not diagnostic style substitution.

Physical-device touch, native browser zoom, screen-reader verification and owner visual acceptance remain open. Headless input/forced-colour/CSS text checks do not close those gates. All existing security/privacy/admin/M0-B/launch restrictions remain; no main merge or deployment.
