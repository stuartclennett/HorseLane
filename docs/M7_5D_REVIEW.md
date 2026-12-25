# M7.5D — Business dashboards and navigation

Status: implemented on `codex/m7-5d-dashboards-navigation`, based on C `f91eb857fd5340bf215f20e5895c65f3d7b39826`. Owner accepts C as a continuing basis, not a promoted visual baseline. D visual acceptance remains pending. No main merge, infrastructure/deployment work or E.

## Scope and mapping

Read both D handover documents in full, exercised the three interactive references/all nine scenarios and seasonal/device controls, and inspected all six screenshots. References were extracted outside the checkout. No mock toolbar, roles, reset behaviour, sample transactions or source HTML were imported. Marketing is untouched; no migration/dependency/permission level was added.

| Approved state | Real application/data and actions |
|---|---|
| New yard | Record-backed location/package/customer/horse/arrival steps; one next primary action; completed steps open existing collections. Facilities/invitations remain optional |
| Established yard | Scoped horses/residents/customers/package places, overdue/today care, arrival requests, permitted hire approvals, real chronological appointments/care/rota |
| Staff yard | The same existing capability/site boundaries; permitted care/visits/rota and useful empty states; no management right inferred from a demo label |
| New club | Membership-first/event-first links, hired-venue explanation, no premises requirement or implied facility reservation |
| Established club | Applications, existing 30-day renewals, members/teams, next show, future dates and existing messages; manager/teacher capabilities remain authoritative |
| Show organiser | Manage show → time/ring programme, class selection, rider/horse search, distinct duplicate-name records, actual entries/assigned running order, existing print/edit/entry flows and bounded return context |
| New venue | Actual location/facility/rule/price configuration, private-until-published explanation; no automatic publication or persisted onboarding state |
| Venue overview | Scoped pending reviews, facility links to planner, real blocks, separate informational visiting events; no misleading available-place/hour aggregate |
| Day planner | Previous/today/next/date, facility selection, free-only time bands, actual half-hour/hourly boundaries, active holds/confirmed reservations/blocks and record links; labelled keyboard-scrollable comparisons and single-facility option |

Mixed activities remain combined; instructor/teaching summaries and valid location context are retained. Organisation selection still revalidates current access; owners default to all permitted locations. Existing creation entitlements, separate portal sessions, one account identity and all business writers remain intact. New views never expose private diaries.

The existing M6 facility is reserved exclusively; maximum riders is informational. The planner reflects that authoritative model, not the mockup's assumed per-rider capacity. A continued full session is labelled with its actual range and is not offered as a fresh half-session start. Informational events do not occupy resources. Class capacity/active holds remain authoritative; no running order is manufactured from registration order. New finance, judge allocation and steward sheets are omitted.

## Shared C refinements

Primary filter labels are visually quiet but accessible; secondary labels remain. Phone breadcrumbs show a meaningful parent without repeating the current heading. Calendar chips/reset/navigation spacing is compact without shrinking interactive targets. Sort controls fit their selected text. Customer cards give names/contact/horse information full width with status/action below. All five saved themes, original marks, Lora and seasonal artwork remain. Shared sort enhancement retains native/no-JS submission and defensively supports implicit submit buttons.

## Executed verification checkpoints

- Focused existing navigation/dashboard/component checks: **28 tests / 262 assertions** passed.
- New read-model, private planner and real-template regressions: **6 tests / 63 assertions** passed. Coverage includes half-hour active holds/blocks, stale availability, preserved charges, foreign actor/site/facility denial, real prerequisites, duplicate rider names, empty classes and missing running orders.
- Initial consolidated `composer check`: **280 PHP files**, **262 tests / 2,239 assertions**, asset consistency, strict Composer validation and dependency audit passed. A subsequent real-template test was added; final consolidated results are recorded below, not inferred from this checkpoint.
- Expanded actual HTTPS D check: **418 checks / nine scenarios**, four reference widths, five saved themes, opaque contrast samples, 200% CSS text enlargement, filtered organisation first-agenda visibility, protected approval and show/print/planner return context passed.
- Shared C interaction check in the D namespace: **473 checks / 15 theme-screen outcomes** passed, including keyboard Enter, dialog cancellation/Escape/focus, search/reset, record selection, six-width reflow, server validation/no-script search and real protected approval. Native-device acceptance is not implied.

Earlier failures were investigated rather than labelled passes: responsive artwork needed decode synchronisation; the new sort selector exposed an implicit-submit-button assumption in the shared script (fixed); duplicate-rider verification needed its intended class selected explicitly; a print-return edit introduced an uninitialised render variable (fixed and covered by a real-template regression). Two test-fixture assumptions were corrected to respect existing active-block and returning-customer approval rules. No security, TLS, cookie, CSRF, Origin, capacity or approval rule was weakened.

All business fixture additions are idempotent and restricted to `ux-audit-m7-5d` with test-scoped credentials. The canonical UAT registry/accounts, manually entered records, photographs and historical relationships are untouched. Routing is guarded/backed up/restored by hash; only owned isolated rows are parked. Unrelated pre-existing source/docs/relocation work stays uncommitted; relevant dirty specs receive separately staged appendices only.

## Gaps and manual review

Yard Jobs/Handover remain M9, independently optional/off by default in that future milestone; no panels, counters, settings or data were added here. Comprehensive onboarding remains G. Editors/public-flow redesign remain E/F. Existing privileged-admin activation, M0-B, logging privacy/secret-bearing URL/real-data gates and all unexecuted accessibility/security/browser/launch checks remain outstanding.

Using the existing canonical accounts/private guide (no new milestone profiles):

1. **Alex**: [Organisation home](https://app.horselane.test/index.php/account/home). Switch among the existing yard, riding club and instructor organisations; review actual summaries, scoped location filters and sidebar context. New-organisation examples are isolated catalogue cases; do not recreate manual data to test them.
2. **Alex**: Shows → an existing show → **Manage show**. Select a class, search a rider/horse, review entries versus actual running order, open a record/print and return. The catalogue supplies simultaneous rings, duplicate names and an empty-class case independently.
3. **Alex**: [Day planner](https://app.horselane.test/index.php/account/bookings?view=planner) after selecting the hire organisation. Change date/facility/free-only; open a booking or available session and return. Compare blocked, held and informational events. Automated tests cover conflict/denial/approval safety; do not repeat the full security suite manually.
4. **Jamie/Robin**: review only the existing permitted operational context. Use catalogue permission-denial states instead of changing grants. Review all five themes, real-phone touch/virtual keyboard, native 200% browser zoom and screen-reader table/card/dialog announcements. Native-device/assistive/owner acceptance and banner-image contrast judgement remain manual, not passed.

The new candidate catalogue/ZIP and comparison evidence are recorded below after execution. Previous A/B/C packages are preserved; no accepted-baseline marker is created. Stop before M7.5E.

## Final local verification

The final consolidated composer check passed **280 PHP files, 263 tests / 2,244 assertions**, application-only asset consistency, strict Composer validation and zero dependency advisories. The real-template regression is included. All **6** reusable audit-toolkit tests passed. D's final browser checkpoint passed **418** checks and the shared C checkpoint **473**; failed checkpoints are described above rather than called passes. Branch CI and full candidate audit follow as separate actual evidence.

### Capture-tool correction

The first full catalogue pass reached the expected HTTP 403 for the restricted planner, but its four viewport captures were withheld because the runner required the normal application shell. The existing middleware deliberately returns a plain denial. The runner now accepts a body only when an error status is explicitly expected; the exact HTTP-status check and normal successful-page structure checks remain mandatory. All **7 audit-toolkit tests** pass, including this distinction. The application and permission controls were unchanged. Final recapture results follow below; the initial withheld captures are not recorded as passed.

## Published candidate and final audit

The implementation commit `8daf6d3052c34a8cf5823f75c65ca191940b648b` passed [GitHub Actions 51620259786](https://github.com/stuartclennett/HorseLane/actions/runs/51620259786) on MariaDB **11.8.9 and 11.8.10**, each **247 tests / 2,187 assertions**, with lint, assets, Composer validation and audit passing. Local counts include preserved owner work excluded from this branch; this explains their difference from CI. The final evidence/tooling commit is published on the same branch; its final run and conclusion are retained in the candidate's `ci-evidence.json`.

Candidate: [offline catalogue](../UX-Reviews/M7.5D-2026-12-24/index.html), [review ZIP](../UX-Reviews/M7.5D-2026-12-24.zip), [portable integrity evidence](../UX-Reviews/M7.5D-package-integrity.json). These generated review artefacts are deliberately ignored, not runtime assets or Git source. The catalogue includes the grouped visual review, C comparison, screenshots, source ledger, functional evidence and explicit manual findings.

Final capture inventory: **301 entries / 269 distinct designs; all 292 implemented entries have desktop and mobile coverage**. There are **1,424 captured viewport/state checks**, **967 screenshot files**, **zero failed captures**, **zero measured page-overflow cases**, and **zero P1/P2 findings**. Five P3 findings remain visible: lengthy forms, form hierarchy, small controls in older screens, comprehensive onboarding and editor terminology. Six unsupported/gated and three nonvisual entries remain explicit, not claimed as executed interface coverage. All five saved themes, colour-vision examples and the four seasons across three business banner families are retained. The expected restricted-planner denials were recaptured successfully after the runner correction; successful HTTP responses are still required for ordinary screen states.

Full comparison uses the original C package; only final replacement/new captures are recomputed afterward, with unchanged application digest and screenshot hashes checked. C's **2,705 original files** and **277,256,664-byte ZIP** remain unchanged (SHA-256 `5be46c8b927a0007774b0af72fb9eaf95da76f5e6f23656a8c45a07dbd665928`). No screenshot masking or visual baseline promotion was performed. Current dates, isolated fixture differences and preserved unrelated local diary/editor changes are disclosed in `Comparison-notes.md`.

The offline catalogue and fresh ZIP extraction are verified separately, including every screenshot digest, extracted file bytes, offline navigation/import, and private-file/credential hygiene. Actual check counts, archive size/hash and extraction result are stored in `catalogue-verification.json`, `hygiene-verification.json` and the adjacent portable integrity evidence. Guarded application routing is restored/hash-verified and isolated accounts parked after captures. All **24 pre-existing modified files** preserve their original bytes: **20 unchanged, four append-only documentation updates**; unrelated work remains outside the D commits.

Owner follow-up is the four practical groups above: activity-aware dashboards, show workspace, venue planner, and responsive/theme/assistive review. Real touch/virtual keyboards, native 200% zoom, screen readers, banner contrast judgement and owner visual acceptance remain outstanding. The planner intentionally retains genuine session durations and comfortable actions rather than reproducing the mock-up's simplified compact inventory; review its density manually. No main merge, deployment, infrastructure work, baseline promotion or M7.5E has occurred.


## Owner disposition — 25 December 2026

Owner accepts D as the basis for continued development. The five remaining minor findings and outstanding manual verification carry into the consolidated UX review, without claiming unexecuted checks or promoting the baseline. E–G is separately authorised as one coordinated package; see M7_5_EFG_REVIEW.md. The original D capture/archive/CI evidence remains unchanged. No D main merge or deployment follows from this disposition.
