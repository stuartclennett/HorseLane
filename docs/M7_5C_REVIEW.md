# M7.5C — Shared UX components and terminology

Status: implemented and ready for owner visual review on `codex/m7-5c-shared-ux`, from M7.5B `07d96d9a42fc1648e42ab9e417acfe11816c6feb`; owner visual acceptance remains pending. No main merge, deployment, infrastructure work or M7.5D is authorised. Current application checkout is D:\Mega\Websites\HorseLane; the separate marketing repository is untouched.

## Scope and implementation

Read both handover documents in full, exercised all three reference/filter/phone states in the interactive HTML and inspected both supplied screenshots. Extracted references to a unique OS temporary directory, outside the repository; the original ZIP is ignored. No sample shell/data/demo controls were imported.

Shared components: progressive GET filtering with draft cancellation/focus restoration, count/removable criteria (date bounds form one criterion), Clear versus Reset semantics, server/inline range errors, count/sort/paging toolbar, one semantic table/action source that becomes mobile cards at 850px available width, text/icon statuses, honest empty states and compact seasonal banners. Existing account palettes, Lora, wordmarks and artwork are retained. No schema/dependency change. The existing booking query keeps actor/tenant/location predicates before counting/sorting/paging, exact prices and protected decision writers.

Calendar preserves every existing view/filter/action; week has one Monday-first date context, date-grouped agenda, day toggle/focus, local all-day/cross-month handling and separate overdue care. Customers search current authorised contact/horse values, distinguish same-name records by stable IDs and permitted associations, and retain no-account/invitation journeys. Bookings have one pending list and real protected Review/View links; context is validated query state, never an arbitrary return URL.

| Collection family | Disposition |
|---|---|
| my.care.calendar / app.care.calendar | Migrated through the shared Calendar/filter components; existing Month/Week/Upcoming agenda and scoped actions retained |
| app.livery.customers | Migrated; related names/contact fields use the existing permission-bounded projection |
| app.bookings.list / my.bookings.list | Migrated through the shared booking partial |
| Verified public guest's own booking list | Directly shared record/filter partial only; public entry, availability and details remain unchanged |
| Directory/provider/location/facility lists; club/member/event/entry tables | Unaffected/deferred: outside the three reference families; no blanket table conversion |
| Dashboards/navigation; editors; public entry flows; onboarding | Deferred to D/E/F/G respectively; comparative grids and existing business rules retained |

## Preservation and recovery

All initially dirty tracked files were copied byte-for-byte to a private temporary snapshot before editing. Unrelated source/diary/relocation/CI work, private credentials, canonical accounts/photos/history, original audit packages and owner documents are preserved. Relevant dirty specifications receive appended C decisions only; their previous local content is excluded from this commit. Application asset publication targets my/app/admin/book only. C cases use a new private ux-audit-m7-5c test namespace; no development/demo data reset or schema/account/service change. Existing audit routing backup/hash restore and exact owned-row parking are retained. Code recovery is branch reversion plus application-only asset publication; there is no data migration to undo.

## Verification checkpoints

- Shared unit checks: 6 tests / 50 assertions passed; real MariaDB sort/count/search/paging/foreign-account check: 1 test / 21 assertions passed, including 34 synthetic bookings across pages.
- Initial three-screen actual HTTPS capture: all 12 reference/device states captured; source snapshots exposed excess mobile Calendar stacking. Removed repeated context, combined reset/criteria, made search compact and shortened same-week date ranges. The first appointment now passes the 390×844 initial-viewport check.
- Focused browser checkpoint: 443 checks / 15 theme-screen outcomes passed across all five account themes and six widths. The first attempt found native GET validity preventing the in-dialog error summary; the enhanced form now presents its own accessible errors while server validation remains mandatory. A later verifier error used an app session on my; corrected the test to perform a normal separate my sign-in, preserving secure host-only session boundaries. Failed attempts are retained, not reported as passes. One isolated synthetic approval was actually exercised before the first later validation failure; subsequent reruns retain its confirmed history rather than resetting it.
- Final expanded browser, consolidated regression, full candidate audit and CI results are recorded below after execution. No native-device/assistive-technology or owner visual acceptance is implied by these checkpoints.

## Six inherited P3 findings

| Finding | Scope disposition |
|---|---|
| UXA-CAL-001 mobile calendar stack | Improved through shared components; remains open for owner judgement of the filtered organisation mobile example. Personal first-appointment visibility is verified; two active criteria still push the organisation example below its initial viewport. |
| UXA-FORM-001 first control below initial viewport | Improved for the reference collections; broad editor/public-flow finding remains open |
| UXA-FORM-002 lengthy administrative forms | Deferred to E; no blanket form redesign |
| UXA-TOUCH-001 practical targets | New shared controls/actions meet the intended sizing; broader existing exceptions remain open for H |
| UXA-ONB-001 first organisation setup guidance | Deferred to G, with dashboard/navigation work in D |
| UXA-TERM-001 internal record-editor language | New/modified shared labels follow plain English; the cited contact editor remains for E |

## Focused manual UAT

Use the retained canonical accounts from the existing private UAT guide; no new milestone login is required. Audit-only duplicate-name/approval cases are isolated fictional evidence, not replacements for those accounts.

1. Olivia: [Calendar](https://my.horselane.test/index.php/account/care?section=calendar&calendar_view=week&horse=all). Choose a populated week, horse/day and filters; open a record and return. Review the first-appointment hierarchy on a phone, Month/Upcoming agenda and the two Add actions.
2. Alex: open the organisation's Customers sidebar item. Search by name/horse/email, change location/account filters, cancel drafts, clear/reset and open the right record. Review same-name/multiple-horse/restricted examples in the new catalogue without manually creating duplicate records.
3. Alex: open Bookings. Review status/price/facility/customer cards, sort directions, pending filter and the protected Review link where a live request exists. Automated isolated verification covers approval and forbidden-location cases; do not repeat the entire security suite manually.
4. Both: compare saved themes and seasonal imagery with the reference; check native 200% zoom, real-device keyboard/virtual-keyboard/touch comfort and screen-reader table/card/dialog announcements. These human checks remain outstanding until executed.

M0-B, logging privacy/secret-bearing URL/real-data gates, privileged admin activation and all carried launch/security/browser/accessibility requirements remain open. This candidate is never promoted automatically. Stop before M7.5D.

## Consolidated implementation verification

- `composer check` passed on the complete local working tree: **272 PHP files**, **256 tests / 2,176 assertions**, application asset consistency, strict Composer validation and zero dependency advisories. This includes pre-existing unpublished owner tests; the publication/CI package intentionally excludes that unrelated work.
- The booking keyset/count scenario was extended from 34 to **104** disposable bookings, crossing both page and SQL batch boundaries. Combined shared-component/booking checks passed **7 tests / 71 assertions**. The final authoritative-event-state/read-model checks passed **10 tests / 66 assertions**. Unknown event states are omitted rather than inventing confirmation; known private event states/times come from the existing authorised projection.
- `node --test tools/ux-audit/toolkit.test.mjs` passed all **6 tests**, including baseline immutability, source inventory, finding carry-forward, comparison and portable review behaviour.
- Final expanded actual HTTPS/browser verification passed **468 checks / 15 theme-screen outcomes** at 320/390/768/992/1090/1440 CSS px. It covers duplicate-name selection, permitted horse search, combined filters, removal, Clear/Reset, date errors/input retention, Cancel/Escape/focus, native no-script GET search, normal separate portal sign-ins, first appointment visible at 390×844, day/detail/back context, all-theme cards/dialog reflow, opaque status/action contrast and 200% CSS text enlargement. One primary action per record avoids duplicate record-link focus stops; authorised horse links remain distinct related actions.
- Trusted keyboard Enter activation required the correct native key character and intended headless target. A browser-expression colour helper was replaced with the established opaque-RGB sampling approach. Earlier failed attempts remain labelled failures. The synthetic touch gesture was not established and was not repeatedly retried; native touch/virtual-keyboard/zoom/screen-reader approval remains manual. No application security control was weakened to make a test pass.
- Every guarded run restored original routing with hash verification and parked only its isolated owned rows. Existing canonical data/photos, historical packages and unrelated local files remain preserved. Final audit and publication evidence are below; no baseline is promoted by these results.

## Final candidate audit and publication evidence

Implementation commit `280251b9b215f3fb91c005b07df75f87d6976f5c` is published on `codex/m7-5c-shared-ux`. [GitHub Actions run 51392665928](https://github.com/stuartclennett/HorseLane/actions/runs/51392665928) passed both MariaDB **11.8.9** and **11.8.10**, each **241 tests / 2,124 assertions**, with PHP lint, asset consistency, Composer validation/platform requirements and dependency audit passing. The 15-test difference from the local suite is pre-existing unpublished owner work deliberately excluded from this branch, not removed coverage. Final branch-publication CI evidence is retained with the review package in `ci-evidence.json`.

The fresh private candidate is `UX-Reviews/M7.5C-2026-12-23/index.html`, with adjacent `M7.5C-2026-12-23.zip`. Compare against **M7.5B-2026-12-22** using the catalogue's before/after views and `Comparison-notes.md`.

| Executed check | Actual result |
|---|---|
| Full inventory and capture | **298 entries / 266 designs; 289 implemented screens with desktop and mobile coverage; 921 PNGs; 1,376 viewport checks; zero failed, partial or outstanding implemented captures** |
| Explicit nonvisual/deferred states | **3 binary/download states and 6 unsupported/gated states**; not counted as completed UI or privileged administration |
| Measured layout/resource checks | Zero horizontal overflow, detected unlabelled controls, failed images or application script exceptions |
| Themes and colour-vision examples | All five account themes retained; explicit oak/gold, other themes, deuteranopia and achromatopsia examples preserve B's capture coverage; zero sampled contrast failures |
| Filter-dialog capture correction | The audit runner now honours variant interactions and asserts actual open-filter state; all **20** filter-open/device outcomes captured. Initial closed-panel checkpoints are not claimed as open panels |
| Offline catalogue verification | **2,579 checks passed**, including every screenshot digest, local image decoding, baseline images, filters, keyboard navigation and portable review import/export |
| Comparison completeness | No B capture key unrepresented. Full comparison followed by **184** replaced/new capture comparisons; **1,228** unchanged-key results retained only with unchanged application and recorded image digests; final screenshot hashes verified |
| Package hygiene | Filename/runtime/key/token payload checks and exact scan for **10** isolated fixture passwords passed; no fixture secrets exported |
| Historical B integrity | All **2,367** original files match the read-only archive; unchanged ZIP SHA-256 `9434d1807d1b7b47fe70201015814d6bffcb69a9725965d429c79dbe18b226b7` |
| Preservation | All **24** originally modified tracked files retain their original bytes, or the exact original byte prefix before the separately staged C appendix. Unrelated tracked/untracked work remains outside C commits |

ZIP extraction/offline-verification results and final archive digest are recorded in adjacent `UX-Reviews/M7.5C-package-integrity.json`. The initial full-pass ZIP and previous A/B packages remain preserved. No accepted-baseline marker is created.

**Findings: zero P1/P2, six open P3.** None of the six inherited families is silently closed. The compact personal week now shows the first appointment at 390×844; an explicitly selected horse plus location adds removable criteria on the organisation example and still requires scrolling. Review that filtered example alongside the all-permitted variant. The wider form hierarchy, lengthy editors, practical touch targets, onboarding and contact-editor terminology remain for their relevant later workstreams.

Review the retained canonical Olivia/Alex workflows listed above, plus the [shared component reference](https://app.horselane.test/index.php/design-system#shared-collections). Native phone/touch/virtual-keyboard testing, native 200% zoom, screen-reader announcements, image-overlay contrast judgement and owner visual acceptance remain unexecuted manual requirements. Headless geometry, CSS enlargement, simulated colour vision and sampled opaque contrast are not substitutes.

M7.5C stops here. Do not merge, deploy, promote this candidate, reactivate parked infrastructure work or start M7.5D without owner authority.

## Owner acceptance for continued development — 24 December 2026

The owner accepts M7.5C as the basis for continuing UX development. Remaining minor issues and manual verification requirements carry forward. The owner authorises M7.5D and its named C refinements separately; this does not promote the C visual baseline, authorise deployment/main merge or start M7.5E. Original evidence, catalogue and ZIP remain unchanged.
