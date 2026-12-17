# M5 — Horse care, calendar and extended operations

**Status:** ready for owner UAT on codex/m5-horse-care; local checks and both MariaDB CI jobs passed. M5 is not accepted or authorised for merge/M6. Authority: M5_HORSE_CARE.md, DECISIONS.md F57 and F48.

## 1. Accepted baseline and delivered scope

Owner-accepted M4 merged to main 4a2549db0a750d91dbc299c69be3c805432dabad. [Main CI 50078514243](https://github.com/stuartclennett/HorseLane/actions/runs/50078514243) passed MariaDB 11.8.9 and 11.8.10 before M5 began. Main remains that accepted baseline.

| Criterion | Delivered local workflow / verification |
|---|---|
| M5-01 | One common, canonical-horse care history with dedicated list/detail/edit, actual care date, optional provider/notes/exact GBP, provenance and independent arrangement/payer descriptions. Controller/explicit care grants and tenant/site boundaries tested; accountless yard customers supported. |
| M5-02 | Supplied passport headings, exact batch values, multiple disease choices, practitioner/practice attribution, entered next due date. No fabricated stamp or clinical/eligibility schedule. |
| M5-03 | Farrier, dental, veterinary/ongoing cases, worm treatment/test, other care and weight/body condition with explicit scale; category/provider validation and preserved provider attribution. Chronological measurement history; optional trend chart is not implemented or required for acceptance. |
| M5-04 | Multiple original PDF/raster documents per care record or standalone horse, provider/date/type/title, explicit visibility, archive/replacement/private revisions and authenticated attachment downloads. Real PDF multipart/TLS/foreign-account denial tested; original PNG/JPEG/WebP byte preservation and unsafe/oversized rejection tested. Limits below apply. |
| M5-05 | One multi-horse appointment with separate confirmed actual outcomes, costs and next due dates; partial completion/cancellation, repeat/concurrent completion protection and retained history. Scheduled visits do not complete due requirements. Completed visits cannot be silently rebooked into future care. |
| M5-06 | Shared month/week/upcoming agenda, all-day/multi-day/timed sources, UK formatting, DST validation, external events without horse/venue accounts, location/horse/category/provider/customer/status/date/responsibility filters where applicable. Existing permitted venues can be selected without copying their private fields. Shared views contain only authorised participants, not private event/participant text. |
| M5-07 | In-app centre/read/dismiss/email opt-out; synthetic email previews; fixed internal 7/1-day local-calendar offsets; reusable CLI worker. Grouping, overlap/concurrency, replay, cancellation/reschedule, due/appointment deduplication, opt-out, staff revocation, safe retries and uncertain outcomes tested. No task or live transport installed. |
| M5-08 | Yard overdue/next-7/next-30 care overview, owner-first responsibility, non-user customer care and shared authorised history. Original source access is bounded; departure stops future personal care exposure, while previously authorised history and attribution remain. |
| M5-09 | Simple site-scoped create/edit/cancel/list staff shifts, overnight dates, overlap warning, owner all-location view and current staff's own/permitted shifts. No chores, payroll, timesheets or rota reminders. |
| M5-10 | Reviewed additive InnoDB migrations and original-row preservation, local M2–M5 regression, HTTPS, headless layout, lint/platform/dependency checks. Both database CI jobs passed; manual/launch gaps remain explicitly open. |

The carried UI improvements are delivered: portal content centres at approximately 1440px, with explicit wide calendars/data-heavy views; personal location details show existing authorised type/address/contact/independent-location context. Shared Country Estate/Lora, platform marks, sidebar/offcanvas, contextual record actions, breadcrumbs and normal-flow footer remain. Marketing remains static and independently deployable.

## 2. Authority, schema, privacy and recovery

0011 adds common care/cases/due/documents/appointments/participants, bounded historical-access receipts, shifts, preferences/durable reminder outcomes and value-free audit. Existing shares gain explicit care-read/record flags defaulting off, disclosed before the existing consent POST; basic shares gain no care authority. 0012 adds private immutable care/document revisions. Revision 0 captures original recorded-by/horse/staff attribution separately from editable clinical versions, avoiding live personal-name lookup after departure. Known original synthetic seed attribution was completed from seed metadata only; no source rows or later manual records were rewritten.

Existing actor/PDO transactions and prepared/scoped SQL are reused. Candidate queries are constrained by origin or authorised canonical identity family before field projection. Organisation horse.read/manage govern care at permitted sites; organisation.manage governs location-free events. Rota management uses staff.grant globally or location.manage at a site; own-shift access requires current assignment. Private cost/notes and private organisation documents require recorder/organisation-management authority. Document sharing/metadata amendment is similarly restricted. Current and historical visibility are checked on each download/revision. Bounded history receipts retain a particular authorised source, never later records or new live contact/appointment access. M4 live contacts and existing primary-residency/package rules remain intact.

Both migrations were reviewed here/DATA_MODEL.md and rehearsed in horselane_test before scoped dev execution. No applied migration was modified. Protected recovery evidence:

| Snapshot | SHA256 | Original rows compared |
|---|---|---|
| Before 0011; 44 tables | b37460832ff464fee424c057f7bb213e306ede8954267a2f29631ec6e679ce59 | 1,014; zero changed/missing |
| Before 0012; 56 tables | d86239069efcf9f2d19301b6bec6ab6b2a25cf719d87bd243445a7ecaedea770 | 1,015; zero changed/missing, rechecked after fixture preparation |

Commands: php bin/snapshot-local.php --dev; php bin/migrate.php --environment=test/dev --config=<corresponding protected scoped file>; php bin/verify-m4-preservation.php. Use additive forward repair or code rollback while retaining added data. Any destructive restore/drop of non-disposable data needs separate approval. No database-account privileges, Windows/Wamp/Apache/INI/certificates/hosts/system settings changed.

## 3. Documents and reminder operation

Read-only Apache INI inspection verified upload_max_filesize=2M and post_max_size=8M. Documents are therefore capped at **2 MiB**, within the specification's installed-capability provision. Original bytes/SHA256 are retained under privateRoot/care-documents/<environment>, separate from primary photographs and other environments. Plain unencrypted PDF 1.x/xref exports are supported; encrypted, active, embedded-file and object-stream PDFs are rejected. Unsupported signed/interactive originals must be retained; do not claim that a plain export preserves a signature. Plain unsigned exports or supported raster images are accepted within the stated limits. Validation is not malware certification; production scanning/handling remains a launch review requirement. The owner's real report/reference files were not read or used as fixtures.

Reminder defaults: internal 7/1 calendar days at 09:00 in the event zone (Europe/London for due dates), future offsets only for late-created sources. Horse care defaults to its authorised owner/controller; no yard duty/payment is inferred for accountless customers. A no-horse manual event defaults to its recording account holder; nominated recipients are revalidated. One appointment produces one reminder per eligible recipient/channel/offset, not one email per horse. A linked scheduled appointment suppresses duplicate due reminders; cancellation restores applicable future due reminders. Near/overdue care remains visible without a login-triggered scheduler.

Run **php -d xdebug.mode=off bin/care-worker.php** from the repository with the existing private local/test configuration. Actual CLI invocation succeeded. It uses short SKIP LOCKED claims, rechecks source/revision/status/recipient/permissions/opt-out, and releases locks before synthetic delivery. Definite non-delivery retries up to three attempts, then retains skipped/attempts=3 as a known exhausted failure; uncertain delivery remains separately uncertain and is not blindly retried. Delivered history is retained. Stale inaccessible in-app payloads become neutral. No secret-bearing URL or attachment is included in a reminder.

Future Plesk integration: after M0-B and explicit deployment/production transport approval, use a private scheduled PHP CLI invocation of this same worker (e.g. every 15 minutes), with approved runtime/configuration, execution limits, monitoring and uncertainty recovery. Local/test entry-point guards remain; no OS/Plesk task was registered and no hosted operation is claimed. Future M6/M7 adapters extend the existing calendar/reminder source path and source-kind constraint through a migration; they must not duplicate bookings as manual events or create another scheduler.

## 4. Executed verification

| Check | Actual result |
|---|---|
| Consolidated local real-MariaDB regression | 128 tests / 933 assertions passed at the consolidated checkpoint. Later final M5 cases were verified with targeted tests; final complete CI passed 136 tests / 973 assertions on each supported MariaDB patch. |
| Final targeted M5 suite | 19 tests / 165 assertions passed; final no-horse event/default venue case then passed 1 test / 8 assertions. |
| Existing HTTPS regression | M2: 111 checks; M3: 87; M4: 131, all passed in separate guarded test windows. |
| Final M5 HTTPS | 1 end-to-end test / 128 assertions passed: actual forms, PDF multipart/original download, privacy, strict Origin/CSRF, calendar, partial outcomes, rota and returning to care after sign-in. |
| Prepared UAT data/screens | 44 non-invasive local HTTPS checks passed for the exact synthetic accounts/links, including shared chart without private receipt/cost, scoped participants/rota and personal-location summary. |
| Headless Edge | Full checkpoint 526 checks; final M5-only pass 173 checks at 320/375/768/1024/1440px plus 2560px centred-width check. Native zoom/assistive coverage is not inferred. |
| Documents | Original PDF and all three raster types preserved; unsafe/oversized files rejected in targeted tests. No real report used. |
| Lint/platform/dependencies | PHP lint: 151 files passed. Composer strict validation, platform requirements and locked audit passed; no vulnerability advisories or new dependency. Asset-copy checks passed. |

Commands used: php -d xdebug.mode=off vendor/bin/phpunit; targeted --filter 'CareTest|CareFieldsTest'; bin/verify-m2.php through bin/verify-m5.php with protected test configuration/public CA and established test-delivery/log arguments; bin/verify-m5-uat.php --ca=<public CA>; node bin/verify-layout.mjs [--m5-only]; bin/lint.php; bin/publish-assets.php --check; composer validate --strict; composer check-platform-reqs; composer audit --locked. Each HTTPS test window restored the exact private configuration in finally and only cleaned recorded synthetic test fixtures/sessions. Test credentials cannot target dev/demo. CLI Xdebug log-permission warnings were left unchanged; no system logging setting was altered.

Resolved development failures: initial HTTPS fixture clock/inheritance and stale provider-revision mistakes; two missed care-reader arguments after the immutable-attribution change (intermediate full run had nine errors, corrected before the passing run); a UAT calendar check looking in the wrong week, corrected to the prepared appointment's actual date. No security check was relaxed or invalid date accepted to make tests pass.

## 5. Practical UAT and remaining gates

Private walkthrough: **C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m5-uat.html**. Regenerate without data changes using php bin/prepare-m5-uat.php --desk. One-time --create adds designated fiction only and never resets existing data; incomplete preparation is preserved for scoped recovery. The private guide contains credentials, exact links, a fictional PDF sample and safe care-reminder email previews; it excludes registration/invitation codes and is not committed.

Accounts: Sophie Turner (sophie@m5-uat.example, personal), Helen Morris (helen@m5-uat.example, yard owner), Daniel Reed (daniel@m5-uat.example, Orchard Yard staff). Six grouped scenarios: vaccination/documents; routine care/cases/independent location; multi-horse outcomes; external calendar/reminders; yard shared care; staff rota. Relationships are already established; do not repeat M2–M4 UAT or automated abuse tests. Reminder preview uses an explicitly controlled synthetic clock, not real delivery.

Owner review is still required for practical clarity, new screens, keyboard use/native 200% zoom and wider browser/assistive coverage. Carried accessibility/browser/security testing and logging privacy requirements remain open where unexecuted. M0-B is mandatory before hosted deployment; real data, live mail/payments, document scanning/operational recovery and production readiness are not claimed. No M5 merge, deployment, physical desktop control or M6 work. Unrelated owner Reference material is preserved and excluded.

Final privacy correction: new organisation documents now default to private, matching the API/schema default; operational sharing requires an explicit original-file choice. The dedicated view regression passed (1 test / 2 assertions), while ordinary shared clinical-fact defaults remain unchanged. No existing document visibility or source data was modified.

## 6. Final publication evidence

Implementation 25dff26 passed [CI 50096504369](https://github.com/stuartclennett/HorseLane/actions/runs/50096504369): 134 tests / 969 assertions on each database patch. Privacy-corrected implementation aeafa2dfaec83e858aec14dafdee4c4840ba62df passed [CI 50096926051](https://github.com/stuartclennett/HorseLane/actions/runs/50096926051): **135 tests / 971 assertions on each of MariaDB 11.8.9 and 11.8.10**, lint of all 151 PHP files, platform/asset checks and locked dependency audit with no advisories. A following evidence/state-only commit records these actual results.

Initial 64-file publication review found zero actual protected database/M4/M5 credential literal matches and no private configuration, runtime uploads/mailboxes/backups/certificates or owner Reference material. Subsequent privacy/state/evidence changes were reviewed separately. Tracked changes are committed to the M5 branch; unrelated Reference material remains untouched/untracked. Main remains accepted M4 4a2549d; M5 is not merged, no deployment/system change occurred and M6 was not started.

Final date-boundary correction: care defaults/overdue cutoffs and calendar Today use the Europe/London civil day, avoiding the UTC-date mismatch around summer midnight. The dedicated regression covers summer and winter (2 assertions); the complete CareFields suite passed 10 tests / 36 assertions. Source dates remain entered dates, not clinical calculations. This correction is included in the final branch verification; earlier CI counts above remain the recorded completed checkpoints.

Final code 62d0e963c6f79747e1f92abb0cfddd4d8420cffa passed [CI 50098619399](https://github.com/stuartclennett/HorseLane/actions/runs/50098619399): **136 tests / 973 assertions on each MariaDB target**, all 151 PHP files linted, asset/platform checks passed and locked audit found no advisories. This includes the private-document default and London civil-day corrections. Owner UAT/acceptance remains pending; no unexecuted manual check is promoted to passed.

## 7. Owner UAT refinements — F58

M5 remains pending owner acceptance. Implemented together on the existing branch: retained-value care category updates, removal of the completion attestation, separate clinical/completion outcomes, shared field feedback and accessible client validation, primary care navigation without implicit horse filters, active site-assigned staff candidates with unchanged save-time scope checks, and sole-organisation sign-in at all permitted locations. Intentional safe return links and switching remain. No migrations, fixture resets, dependencies or system changes.

Changed-only owner checklist: C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m5-follow-up.html (regenerate with bin/prepare-m5-uat.php --desk; no business-data changes). It identifies Sophie/Helen/Daniel, direct links and six short checks for the changed functionality only. Original UAT and automated abuse scenarios need not be repeated. Native zoom/assistive/broader browser checks and logging privacy/M0-B remain outstanding where unexecuted.


Refinement verification: consolidated local MariaDB regression passed **141 tests / 988 assertions**. Final small name/photo feedback additions passed the affected CoreRecords/FieldFeedback/CareFields tests (**23 tests / 75 assertions**); branch CI will repeat the complete final suite. Final trusted HTTPS passed **2 tests / 169 assertions**, including zero/one/multiple organisations, retained category-switch values, future-date inline feedback, absence of the attestation, failed completion recovery and secure completion. Prepared fictional screens passed **46 non-invasive HTTPS checks**, including Daniel at all locations. Headless Edge passed **174 checks** at the established responsive widths, including client invalid styling, inline message, summary links and focus. Native zoom/assistive verification is not inferred. PHP lint passed **153 files**; published assets, strict Composer validation, platform requirements and locked audit passed with no advisories. Commands are the existing suite commands in §4 plus --filter CoreRecordsTest|FieldFeedbackTest|CareFieldsTest; bin/verify-m5.php now includes the organisation-login test.

Failures resolved: the first revised completion-field run retained one old outcome reference (including its concurrent worker); corrected and targeted concurrency/veterinary tests passed. The first HTTPS rerun still expected the deliberately removed checkbox; the assertion was updated to require its absence and the explicit outcome. The sandboxed headless run timed out enabling Page; the same established headless verifier passed with normal process access. Initial automatic approval review blocked the private test helper as a potential Apache change; read-only inspection proved it touches no Apache/service/system configuration, and the bounded application-only test window was then approved and completed with exact hash-verified restoration. No security or assertion boundary was weakened.
