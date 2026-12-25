# Permanent shared sidebar navigation

Confirmed by the owner-supplied HorseLane-Sidebar.zip for M7.5. These rules apply to the shared business sidebar on desktop/mobile, every future section, and the same disclosure component wherever reused. They supersede conflicting sidebar examples in older mock-ups. Existing routes, permissions, personal destinations, selected organisation/location, themes and application width remain authoritative.

## Disclosure and initial state

Every nonempty permitted section is an independent native disclosure, including Overview, Livery Management, Horse Care, People, Riding Club, Shows, Events & Tuition, Facilities & Hire, Planning, Organisation, Account and single-link/future groups. Do not use an exclusive accordion or maintain a list of headings allowed to collapse. Omit groups with no authorised destinations; presentation state grants no access.

On an ordinary fresh business dashboard login, expand Overview and at most one permitted primary activity group. Existing mappings are livery → Livery Management, club → Riding Club, venue → Facilities & Hire, instructor → Events & Tuition. There is no new activity selector/account type: the first existing active activity in the service's stable ID order supplies context. A mixed organisation opens only that primary group; if absent or not permitted, open only Overview. The organisation chooser has no invented Overview/primary section. Personal navigation retains its existing destinations, initially opens Personal and reveals the current group.

The shared server-rendered default policy is `src/View/SidebarNavigation.php`. Group IDs derive from stable section labels. Keep a renamed section's persistence implications explicit; do not resolve active pages from display labels or URL substrings.

## Choices, navigation and session isolation

Opening or closing one group leaves other groups unchanged. Remember independent choices across requests/refreshes within the current signed-in browser-tab session and organisation/activity. Fresh login restores defaults, including another login by the same user. Another account must never inherit choices. No global/unscoped `localStorage` preference.

Implementation uses an unrelated public preference namespace generated in the existing server session, cleared while unauthenticated and scoped to the authenticated account. This namespace is not an authentication credential, CSRF token or session ID. Client `sessionStorage` keys also include portal, organisation and primary activity. Closing the tab ends these preferences. Storage failure falls back to usable native disclosures; no database preference or migration is needed.

Mark only the actual current permitted link with `aria-current="page"` and the saved theme's active style. Horse records and related horse/detail/edit/admission/association routes resolve to Horses; Dashboard is active only on Dashboard. Preserve existing stable mappings for packages, residencies, customers, events/classes/entries, care and booking editors. A newly entered destination reveals its containing section. A subsequent deliberate collapse survives refresh/detail navigation within that same destination family, while the closed heading remains visibly marked. A different destination reveals its section again.

## Appearance and accessibility

Use a full-width summary/button with a small right-aligned indicator: right when closed, down when open. Native `details/summary` provides expanded state and keyboard behaviour; associate its controlled links by ID. Collapsed contents must be absent from keyboard focus order. Preserve visible focus, normal anchors, native touch and existing Bootstrap drawer focus trap, Escape, close control and focus return. Without JavaScript every permitted link remains reachable through native disclosures; the existing mobile no-script navigation flows in the document.

Directional indicators belong only to expandable controls. Leaf links use a decorative 7px outlined diamond in the theme navigation accent; the active diamond is filled with the active text colour (dark on Oak & Gold's gold active link). Hide decoration from assistive technology. Keep indentation consistent, labels wrapping/readable, group dividers subtle and vertical spacing compact. Do not alter saved themes or globally replace their tokens. Retain native forced-colour adjustment and a visible current destination/closed-group boundary.

Desktop navigation flows with the document. Do not introduce a permanent inner scrollbar, sticky bounded body, fixed-height clipping or overflow hiding to conceal inaccessible links. Tall/all-expanded navigation must remain reachable with ordinary page scrolling. Mobile drawers may scroll vertically; keep the close control and final action reachable at short heights and enlarged text. Preserve application width and independent workspace scrolling/content behaviour.

## Required regressions and audit

- Verify fresh/second-login defaults for yard, club, venue, mixed, missing/forbidden and restricted contexts. Unknown/new sections receive disclosures automatically, including single-link sections.
- Enumerate every rendered group; test mouse and native keyboard toggling, independence, controlled content visibility, focus order and visible focus. Verify persistence on navigation/refresh, context isolation, newly entered deep links and a subsequent active-group collapse.
- Verify Horses/related routes have one correct active link, no false Dashboard highlight and no directional leaf icons. Permission-negative routes must remain denied.
- Check ordinary/short desktop windows, 320px and 390px mobile, all groups open, long labels, 200% text, every saved theme and forced-colour presentation. Reach the final action without page overflow or clipping; desktop has no independent scroll track. Retain no-script access and drawer focus handling.
- Keep before/after default, expanded, nested-active and mobile evidence. Screenshots supplement behavioural assertions; they do not prove persistence, permission or keyboard correctness.

Durable checks: `tests/Unit/SidebarNavigationTest.php`, existing MariaDB `OrganisationWorkspaceTest`, `tools/ux-audit/sidebar-checks.mjs` (also called by `verify-shared.mjs`), and `tools/ux-audit/sidebar.mjs`. Isolated mixed/restricted/long-label component cases come from `bin/sidebar-fixtures.php` without database access. The maintained audit inventory contains `shared.sidebar.navigation`; its navigation capture targets the sidebar and opens the actual mobile drawer. Run focused checks for navigation changes rather than regenerating unrelated catalogues. Physical-device/native-zoom/screen-reader checks remain distinct from headless emulation.
