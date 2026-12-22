# M7.5 — UX redesign implementation review

Authority: F73; accepted M7 baseline main e101f05554b5ef9c156273d4403a70aadf299f3d, main CI 50917229256 passed both database versions. Branch: codex/m7-5-ux-redesign. This review is implementation evidence, not owner acceptance.

## Scope and design choices

Deliver all seven UX_Design.md workstreams through actual portals, reusing PHP/MariaDB/Bootstrap and existing authorised services. No schema migration, new mandatory infrastructure or dependency is planned. Preserve all existing records/photos/history, flows and permissions. Supplied HTML/screenshots are offline references; only runtime artwork belongs in public roots. Marketing is excluded. No LAN/hosting deployment, main merge or subsequent milestone.

D1: keep separate scenic horse backdrop and whole authorised inset photograph. D2: keep locally hosted Lora and the approved marks. D3: retain the organisation name as dashboard H1 (accepted M7 requirement), with activity-aware supporting text rather than an exclusive yard/club identity. D4: show short, clearly labelled diary excerpts only in the author's personal context, with links to full text. D5: use recorded results exactly; decorative ribbon only for a known placing. D6: omit optional sidebar scenery to keep navigation quiet; all supplied seasonal page scenes remain in scope. These reversible visual choices are delegated implementation decisions for owner review.

Mock-up finance, invented identities/photos, fixed dates, prototype routing and relaxed upload limits are not imported. Existing booking approval, guest verification and class-confirmation policies prevail. Where there is no approved yard/event cover-image field, use the text-only heading and existing logo rather than assign an illustrative venue photograph. Current facility bookings without a horse association remain account commitments; do not infer identity by a horse name.

## Workstreams and verification

Implementation and actual evidence will be recorded here as the coordinated package progresses. Manual accessibility, native-device/browser checks, security review, logging privacy, privileged admin activation and M0-B remain open unless explicitly executed and recorded.
### Delivered application coverage

| Workstream | Actual implementation |
|---|---|
| UX.1 Shared system/shell | Shared application theme, locally hosted Lora, original responsive marks, sidebar/offcanvas, visible active navigation, constrained short forms, centred/wide workspaces, one footer, accessible photo enlargement and reusable scene/card/agenda/decision/journal/result/programme patterns. Secondary record/setup navigation uses native disclosure and opens for its active item. The development reference demonstrates the same components. |
| UX.2 Plain English | Reviewed 96 template/message/output sources, including earlier milestones; consequential changes were made at shared sources, without rewriting stored names, historical terms, audit identifiers or machine CSV contracts. Coverage and remaining human tasks are below. |
| UX.3 Personal | Actual Home, My horses/profile, Diary, Health & care, Calendar, Bookings, Events & results and Account settings routes. All 36 supplied seasonal scenes are centrally published; only the active page/season is requested by ordinary pages. Home/profile read real authorised agendas, the current author's excerpts and recorded results. Whole record photographs remain separate from scenery. Zero/one/multiple task-specific horse selection, explicit All reset, revoked-choice recovery and session-local context preserve fixed edit associations. Diary reading, existing graphs/PDF, intentional ratings and errors remain functional. |
| UX.4 Livery yard | Named, activity-aware dashboard with care/booking agenda, actionable pending hire requests, separate hold/visit times and scoped metrics. Existing horse cards, care, arrivals, packages, contacts, locations and restrictions use the refreshed shared shell/components. No care is completed merely because a visit is booked. |
| UX.5 Clubs/shows/tuition | Shared club/instructor shell, retained member and tuition workflows, show programme with confirmed/held counts, separate entries/running-order sections, authorised class filtering, confirmed-only running-order printing and private recorded-result cards. Class time is not presented as an individual's assigned start. |
| UX.6 Public venues/entries/hire | Text-only venue/event headings where no approved cover photo exists; readable availability tiles, status text, selected exact total, review action and explicit no-reservation-until-submit wording. Existing guest verification, venue context, approval options, competition auto-confirmation, capacity and cancellation behaviour retained. Public pages do not borrow private participant photos/details. |
| UX.7 Integration | Real MariaDB tests, guarded HTTPS journeys, headless responsive/component interaction checks and screenshot inspection. Manual/device/assistive-technology tasks are listed separately, not passed by automation. |

### Terminology and output review

| Area / role / state | Before → after / reason | Source / verification |
|---|---|---|
| Shared accounts | Register → Create account; password confirmation and sign-out-everywhere actions describe the effect. | account/sidebar/forms, AccountView and actual HTTPS sign-in/out. |
| Organisation setup / access | Role/scope/entitlement implementation language → Staff access, setup availability and a clear access message. Stored permissions and entitlement enforcement are unchanged. | account/organisation sources and organisation boundary tests. |
| Personal horse sharing | Canonical/controller terminology → linked records / person managing the horse's record, retaining consent and private-record explanations. | horses, livery and admission views; existing negative consent/access tests retained. |
| Care / yard | Sharing/scope jargon → record shared care; booked visits, care due and completed treatment remain distinct, with named horses. | care overview/action components, care regression and rendered layouts. Human groom explanation U20 remains pending. |
| Facility guest / manager | Ambiguous reservation/price cues → Review booking, exact selected total, no reservation yet, Awaiting approval, Held until, booking charge. Confirmation is not payment. | booking availability/review/decision components, guest HTTPS and slot-total interaction checks. Human explanation U19 remains pending. |
| Club/show/instructor | Membership Type and Class/Session distinctions retained; Tuition for the area; class start versus individual start; neutral result when no placing is recorded. | event forms/views, programme/print/result components, event HTTPS and existing timetable/history tests. Human U21 remains pending. |
| Messages / outputs | Contextual class notifications and configured-zone date/time; human-readable print/PDF wording inspected. Machine CSV identifiers/contracts and historical text retained. Real email remains disabled. | EventNotifications, event print, existing diary PDF and notification regression; no claim of testing live email. |
| Restricted/error/empty | Actionable access wording, safe horse-list recovery, no diary date-filter score controls, no false urgency when a queue is empty. | denied-profile HTTPS, validation/headless fixtures. Screen-reader/human U22 remains pending. |

### Preservation, infrastructure and recovery

No new schema migration, Composer dependency, framework, service configuration, database privilege, commercial policy, real email/payment or deployment. Application changes are presentation composition and bounded read projections using existing services. All existing demonstration accounts, records, photographs and historical IDs were retained; private UAT generation is read-only. Automated actors/records remain isolated in horselane_test and clean up their own fixtures. No development/demo database reset or reseed was performed.

The private web-routing test override was backed up under the existing protected runtime backups directory and restored byte-for-byte in a finally block, with SHA-256 equality checked. Apache/MariaDB/Windows/certificates were not changed. TLS peer/host checks and the existing trusted CA remained enabled; Windows curl.exe's local revocation-status limitation was not bypassed. Actual web testing used the established PHP cURL HTTPS harness. No desktop control was used.

Code recovery is Git reversion of this branch plus the existing application-only asset publisher. There is no new data rollback. Artwork is 36 WebP images, 6,226,150 source bytes in total, largest 202,628 bytes. Active scenes use distinct cacheable local URLs; source archive/offline HTML/screens are excluded from Git/public roots. Existing local fonts/icons remain local. No pre-redesign performance benchmark was captured, so no comparative speed improvement is claimed.

### Verification and defects found

Initial full regression ran 221 tests / 1,754 assertions with one failure: the new one-slot dashboard test incorrectly expected the two-slot £25.00 price rather than £12.50. Corrected the test expectation; application pricing was unchanged. The first new HTTPS negative test also found an unavailable horse projection escaping as 500; now it returns a safe 403 and horse-list link without naming the inaccessible record. A subsequent eight-journey HTTPS run passed that correction but found one old assertion expecting My memberships instead of the new Club memberships label; the assertion was updated without removing the membership/access checks.

Early screenshot/headless review found invisible active sidebar text, accidental diary score controls in date filters, a reference-page date assumption causing HTTP500, and a test runner blocked by the intended unsaved-change prompt. These were corrected. Read-model review also corrected the pending booking projection to use the existing permission-filtered collection, rather than an absent detail-only flag. A real MariaDB decision test verifies it appears and disappears after decline. Duplicated application/development footers were consolidated.

The expanded UX headless pass completed **1,657 checks** at 320/375/390/768/992/1024/1280/1440 CSS pixels, including keyboard/numeric deliberate scores, exact selected booking total, no-script navigation/score fallback and failed decorative image recovery. It also verifies no concealed page overflow, local Lora, full-height sidebar, active-item contrast, photo containment, checkbox labels, offcanvas, validation feedback/focus, rule-save readiness and 1440px centred workspace. This is automated Edge/component evidence, not native browser zoom or assistive-technology approval. The subsequent all-milestone layout pass covers the final shared footer/navigation consolidation; its final result is recorded below with the final regression/HTTPS/CI results.

### Practical review and outstanding requirements

Private grouped guide: `C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m7-5-uat.html`; regenerate with `php bin/prepare-m7-5-uat.php --desk`. It lists the same five canonical profiles/passwords at the top, guest instructions and six grouped visual journeys with direct record links. It never commits credentials or publishes the mailbox. It does not ask the owner to repeat the automated security/concurrency suite. Existing M7 UAT remains historical evidence.

Start at [personal Home](https://my.horselane.test/index.php/account/home), [My horses](https://my.horselane.test/index.php/account/horses), [Diary](https://my.horselane.test/index.php/account/diary?horse=all), [organisation sign-in](https://app.horselane.test/index.php/account/login), [public Willowbrook bookings](https://book.horselane.test/index.php/hire?organisation=8) and the [implemented design reference](https://app.horselane.test/index.php/design-system#experience). Organisation/horse-specific links are generated from the retained private manifests and permitted records.

Outstanding: owner M7.5 visual/usability acceptance, U19–U22 human explanation/assistive-technology tasks, native 200% zoom, screen readers, cross-browser/iOS/Android/touch/outdoor/slow-signal judgement, broader security coverage and launch/beta/end-to-end review. Automated DPR/reflow is not a substitute for native zoom. No claim is made that every source-handover illustrative task was manually executed with its invented identities/counts/dates. Keep all prior minor UI/backlog requirements unless explicitly delivered above. Privileged lookup admin activation, MFA/provisioning, secret-bearing URL logging privacy and M0-B remain open. No M7.5 merge, LAN/hosted deployment or M8.

### Final local verification

| Command / check | Actual result |
|---|---|
| `composer check` | Passed: 244 PHP files linted; 221 tests / 1,757 assertions against isolated real MariaDB; application assets consistent; Composer valid; zero dependency advisories. Includes existing migration/concurrency/negative permission checks and seven new UX tests. |
| Guarded `php -d xdebug.mode=off bin/verify-m7.php --config=<private test credentials> --ca=<trusted local CA>` | Passed: 8 HTTPS journeys / 488 assertions, including actual personal Home/profile, diary field-error recovery, intentional scores, idempotent save, author privacy, denied horse access, other M7 guest/editor/dashboard/tuition journeys and immediate sign-out. Original private web routing restored exactly. |
| `node bin/verify-layout.mjs --capture-ux` | Passed: 4,779 checks across all existing milestone layout fixtures and the live design reference, at 320/375/768/1024/1440 CSS px, with targeted reflow/DPR checks and 2560px centring. |
| `node bin/verify-layout.mjs --ux-only --capture-ux` | Passed: 1,657 checks at eight widths including 390/992/1280; six private synthetic screenshots captured and inspected. Subsequent minimum-size/tab-palette refinements receive focused verification below. |
| `node --check assets/js/experience.js` / `node --check bin/verify-layout.mjs` | Passed. |
| Staged package review | 265 intended files initially reviewed. No canonical profile passwords, PEM private keys, runtime output, ZIP/offline references, marketing files or unrelated owner documents included. Shared asset publishing targets only my/app/admin/book. |

Private detailed outputs: runtime/dev/m7-5-regression-final.log, m7-5-https-complete.log, m7-5-layout-all.log, m7-5-layout-final.log and ux-screens/ beneath the established AppData private root. These are not repository/release assets. GitHub publication/CI evidence follows after completion; M7.5 is not owner-accepted by any automated result.

Final focused refinements also passed: `node bin/verify-layout.mjs --m7-only` **1,488 checks** for the record/programme tab palette; a final `--ux-only` **1,657 checks** after bringing inherited supporting labels/feedback to at least 14px. Final asset consistency and staged whitespace checks passed. The final intended package is **266 files**, including the resume handover; only the owner's unrelated untracked Ideas/Care/Sign-in/Reference documents remain outside it. These results do not constitute owner M7.5 acceptance.

### GitHub publication — 22 December 2026

Implementation commit `acdf58a6d89183ccfabd538377de9bfb0daa98f7` is pushed to `codex/m7-5-ux-redesign`. [GitHub Actions 50930429986](https://github.com/stuartclennett/HorseLane/actions/runs/50930429986) passed on both MariaDB **11.8.9 and 11.8.10**: **244 linted PHP files, 221 tests / 1,757 assertions each**, platform/dependency validation, application asset consistency and zero audit advisories. No CI retry or code correction was needed. This evidence-only follow-up is published on the same branch and its head CI is checked separately.

Tracked application work is clean; the owner's unrelated untracked specification/Ideas/Reference files remain preserved. Marketing is unchanged against main. M7 remains accepted on passing main e101f055; M7.5 remains pending owner visual review, with no main merge, LAN/hosting deployment or subsequent milestone. All manual/launch gates above retain their actual outstanding status.

Private UAT handover correction: Willowbrook venue 8 guest codes are in the existing combined `m6-uat.html`, refreshed by `bin/prepare-m6-5-uat.php --desk`, rather than the club/tuition-only M7 mailbox. Corrected the UX guide generator and regenerated the private file; PHP syntax and read-only generation passed. This changes instructions only, with no application or record changes and no repeated unrelated local regression.
