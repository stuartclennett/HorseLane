# M6.5 — Personal horse diary

**Status:** implemented locally on `codex/m6-facilities-public-hire`, awaiting owner UAT and acceptance alongside M6. F62 explicitly overrides the original M6 acceptance/merge prerequisite and separate-branch suggestion. M6 implementation/evidence is preserved. No merge, deployment or M7 authority.

## Delivered scope and decisions

- Author-private dated diary, available independently of any organisation. Personal sidebar and horse detail provide contextual Diary / Add diary entry actions. Separate journal, detail, create/edit and deliberate removal views reuse Country Estate components, Lora, breadcrumbs and accessible feedback.
- Required horse/date/time/text, exact activity lookup and two integer 1–10 subjective ratings. Explicit numeric selection or moving the keyboard-accessible slider selects each rating; an untouched initial 5/10 does not become a saved observation. These scores are not M5 body-condition or clinical records.
- New entries require current personal horse control or an explicitly accepted current record-care grant. Every read/edit/removal/export is author-account scoped; another owner, borrower, organisation or public visitor gains no access merely through horse visibility. Ending access/archiving a horse preserves its author's existing journal and corrections. Existing horse/identity IDs remain intact.
- Newest-first reading, optional oldest-first, stable timestamp/ID ordering, full paragraphs, date grouping and 20-entry pagination. Collection defaults all authorised diary entries/horses/dates/activities; Clear filters restores that scope. Historical entries and multiple same-day entries are supported.
- Single-horse condition/behaviour graphs use actual authored UTC timestamps and individual observations with a fixed 1–10 scale, separate labels and exact accessible listing. Dashed connecting lines are explicitly interpolation, never synthetic observations. Graph selection/period does not change journal filters. All time, 7/30 days, calendar 3/12 months and custom dates are available.
- Direct A4 PDF downloads export the entire selected scope, oldest first, independently of pagination, with serif typography, full text/scores, UK dates/24-hour times, repeating page context and page numbers. Export all entries is separate and obvious. Owner separately approved Composer `dompdf/dompdf` (locked 3.1.6 plus four dependencies); bundled DejaVu Serif supports Unicode PDF text without another font pipeline. Remote fetching, PHP and JavaScript execution are disabled. Text is escaped; operation-specific temporary files stay private and are removed in `finally`. No public PDF URLs or permanent runtime document copies.
- Existing stale-revision, transaction, idempotency, session, Origin/CSRF, rate-limiting and error-handling patterns retained. Removal soft-hides an entry from reading/graphs/exports while preserving protected history. Metadata-only audit events contain no diary text. Dates/times use the existing IANA-zone validator: nonexistent or ambiguous DST wall times require an unambiguous time, rather than silently shifting an entry. Europe/London is the initial default; an explicit valid zone can be recorded.
- Text limit: 20,000 characters and 65,000 UTF-8 bytes, with field feedback rather than a database overflow. No social/gallery/clinical/reminder/financial functionality or commercial entitlement policy introduced.

## Migration review, preservation and recovery

Additive `0016_personal_horse_diary` creates two explicit InnoDB tables: author-scoped entries with original horse/canonical identity references, authored UTC/local timestamp/zone, revision, unique author-operation key and soft removal; and metadata-only audit. Foreign keys retain original identities; indexes support author/time/horse/date reads. No existing columns/records are rewritten. Rehearsed on isolated real MariaDB test schema before development application under F48.

Protected complete schema/data snapshot taken before development migration. All original columns/rows compared as multisets afterwards: **70 original tables / 1,637 original rows unchanged**. Snapshot SHA-256: `8bf14739e0cc5c10d33f28475e5c68a81d5000dc13c57a734a4cc8b422bb933e`, stored beneath the existing private AppData HorseLane backups directory as `pre-m6-5-*.snapshot`. No reset, account privilege, service or system configuration changes.

Recovery: revert application code while retaining diary tables/history, or use reviewed forward repair for partial non-transactional DDL. Never automatically drop diary tables or restore over non-disposable development records. Any such destructive restore needs owner approval. Credentials, native sessions, fixtures, PDF verification artefacts, private mail and backups stay outside Git/public roots.

## Executed verification

Commands use the existing protected test JSON/CA; credentials never appear in arguments or this document.

| Check | Actual result |
|---|---|
| `HORSELANE_TEST_CONFIG=<private test JSON> php -d xdebug.mode=off vendor/bin/phpunit --filter Diary` | 6 tests / 54 assertions passed; author/share/history/permission rejection, replay, stale update, date/range/activity validation, DST rejection, filtering, pagination, complete scoped selection and escaped multi-page PDF. Initial synthetic loan fixture omitted its mandatory responsibilities field; corrected the fixture and reran successfully. |
| Consolidated PHPUnit, same test-scoped command without filter | **167 tests / 1,240 assertions passed**; includes existing M6 concurrency/privacy and M2–M5 regressions. |
| Guarded `bin/verify-m6-5.php --config=<test JSON> --ca=<public CA>` | **1 test / 87 assertions passed**: actual HTTPS entry validation, preserved text, XSS escaping, creation/edit/removal, graphs, PDF headers/body and author/portal/Origin/CSRF denial. Includes final malformed multi-value field rejection with inline feedback; final consolidated HTTP rerun also passed. |
| `node bin/verify-layout.mjs` | **793 headless checks passed** including diary collection/create/edit/detail/removal at 320/375/768/1024/1440 widths. |
| `node bin/verify-layout.mjs --diary-only` after final feedback/label adjustments | **80 checks passed**, including narrow/reflow approximations and existing shared validation/reference checks. Not native browser zoom or assistive-technology evidence. |
| Bundled pypdf extraction and Poppler rendering, private synthetic 12-page export | All 48 repeated long paragraphs complete across page breaks, Unicode café/£/punctuation and both scores present; first and final pages visually inspected, readable and correctly numbered. Footer text excluded when checking paragraphs split across pages. No real diary data used. The operation-created verification PDF was removed after inspection; the fixture helper retains no PDF copies. |
| `bin/verify-m6-uat.php --ca=<public CA>` | Existing M6 practical screens: **44 checks passed**. Prepared Maya request remained pending, expiring 19 December 2026 06:55:01 UTC at inspection; no refresh/reset was necessary. |
| `composer validate --strict`, `composer check-platform-reqs`, `composer audit --locked` | Passed; zero advisories. New PDF DOM/iconv/font requirements verified locally; hosting validation remains M0-B. |
| `bin/publish-assets.php --check` | Passed for four application roots. Marketing excluded from publishing/check synchronisation and no existing marketing files changed. |

Final consolidated HTTPS regression passed for M2, M3, M4 (131 checks), M5 (2 tests/169 assertions), M6 (1 test/82 assertions) and M6.5 (final targeted rerun: 1 test/87 assertions). Each test window restored the exact protected application configuration; no service/native security settings changed. Branch CI and final lint evidence follow at the completion checkpoint. Never interpret outstanding owner/native/browser/assistive/security/privacy checks as passed.

## Combined practical UAT

Use **C:/Users/Stuart/AppData/Local/HorseLane/runtime/dev/m6-uat.html** for both milestones. Existing M6 scenarios, credentials and protected guest-code desk remain; three M6.5 checks are appended. `php bin/prepare-m6-5-uat.php --create` appended diary fiction once; `--desk` regenerates the guide without resetting records. Existing `php bin/prepare-m6-uat.php --desk` also preserves the diary section.

Use **Olivia Banks**, `olivia@m6-uat.example`, personal-portal password in the private guide. Her fictional horses **Willow (15)** and **Bramble (16)** have 12 independent backdated/same-day entries and long text for export review. No existing owner/manual records were modified. New examples use existing authorised services; fixture IDs are metadata, not display names.

1. [Open Diary](https://my.horselane.test/index.php/account/diary): add and edit one entry for each horse. Or open [Willow](https://my.horselane.test/index.php/account/horses?view=detail&id=15) / [Bramble](https://my.horselane.test/index.php/account/horses?view=detail&id=16), then Add diary entry. Check selected horse, authored timestamp, paragraphs and intentional ratings.
2. Browse/filter/clear, choose a graph horse and change period/custom dates. Confirm journal filters stay unchanged and same-day scores remain separate; inspect Exact observations.
3. Download filtered PDF, then Export all entries. Check full multi-page text, scores, readable serif layout, final entries and page context. Native keyboard/zoom and practical visual judgement remain owner checks; do not manually repeat automated abuse/concurrency tests.

Existing M6 public demonstration remains at [Willowbrook availability](https://book.horselane.test/index.php/hire?organisation=8&location=11&view=availability&date=2026-12-26). Holds expire naturally; use the existing fresh-request journey if later stale, preserving original history rather than resetting fixtures.

## Retained gates

Both M6 and M6.5 await owner acceptance. No merge, deployment or M7. M0-B, real-data/logging privacy, broader security/load/restore/admin-MFA/Takeout/closure, real notification/payment and outstanding accessibility/browser requirements remain open as previously recorded. Marketing is independently maintained; do not write to its files or include it in future application deployment/synchronisation, and discuss any integration first. Existing future-ideas and Reference material are preserved, unmodified and uncommitted.

## Completion checkpoint

Final PHP lint: **181 files passed** (`php -d xdebug.mode=off bin/lint.php`); shared application asset check passed. The canonical development-only reference now includes the shared journal/chart presentation at `/index.php/design-system#horse-diary`. No existing marketing files changed. Reviewed/staged 43 files, checked against nine protected credential values: zero secret/private-key matches; no marketing, private fixtures/uploads/mail/PDF/backups or unrelated owner material included. Implementation commit `896c0520b0ec1e113a069fe5c60eb1e385370822` passed [GitHub Actions 50351437686](https://github.com/stuartclennett/HorseLane/actions/runs/50351437686) on both MariaDB 11.8.9 and 11.8.10: **167 tests / 1,240 assertions per job**, 181-file PHP lint, asset consistency, Composer validation/platform checks and zero dependency advisories. This evidence-only follow-up is committed on the same branch and its CI checked separately before handover. No acceptance/merge is inferred.
