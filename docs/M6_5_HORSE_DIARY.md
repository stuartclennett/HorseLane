# HorseLane — M6.5: Personal horse diary

**Owner-requested milestone:** 18 December 2026  
**Repository destination:** `docs/M6_5_HORSE_DIARY.md`  
**Sequence:** M6 Facilities and Public Hire → M6.5 Personal Horse Diary → M7 Riding Clubs and Competitions.  
**Authority:** Owner authorises complete local implementation on the existing `codex/m6-facilities-public-hire` branch before M6 acceptance (18 December 2026, F62). This explicitly supersedes the original M6 acceptance/merge prerequisite. Both milestones are formally owner-accepted for local development on 20 December 2026, including implemented UAT corrections (F67). Passing regression/CI gates the specifically authorised publication/main merge. This is a small, self-contained addition, not a redesign of horse care or the calendar.

## 1. Purpose

Give personal horse owners an enjoyable, quick way to keep a dated account of life with their horses, monitor their subjective impressions of condition and behaviour over time, and download a readable diary as PDF.

Use the existing PHP/MariaDB/InnoDB, personal portal, canonical horse identities, shared UI and permissions. Do not create another horse profile, medical record, membership or social-media system. The main user experience should feel like a paper diary rather than an administrative table.

## 2. Diary entry

Each entry relates to one horse and belongs to the personal diary of its author. Provide a clear **Add diary entry** action from the personal horse detail and personal Diary collection. From a horse's page, preselect that horse; from the collection, allow the owner to select a permitted horse. No organisation membership is required.

| Field | Requirement |
|---|---|
| Horse | Required, linked existing authorised horse record |
| Entry date | Required; defaults to today's date in the user's local time zone, editable |
| Entry time | Required; defaults to the current local time, editable |
| Diary entry | Required multiline free text, preserving paragraphs and line breaks |
| Condition | Integer slider from 1 to 10 |
| Behaviour | Integer slider from 1 to 10 |
| Activity | Single selection from the exact lookup below |
| Author and creation/update timestamps | Recorded automatically, distinct from the authored diary date/time |

Activity options, in this order:

1. None (default)
2. Groundwork
3. Schooling
4. Event or Show
5. Hacking

Both sliders use the same scale: **1 = Awful; 10 = Perfect**. Display both end labels and the selected numerical value, e.g. 7/10. Each must be keyboard-controllable and accessible with visible labels and focus. Validate integer range on the server. Suggested UI default: start at 5/10 but show the initial value explicitly; require an intentional rating selection before submission so an untouched default does not silently become a historical observation. Editing preloads stored scores. Use only the two sliders with visible numerical outputs; do not add duplicate score dropdowns. Clicking or adjusting a new slider intentionally selects its rating; untouched new defaults still require a choice.

Condition and behaviour scores are the owner's subjective diary observations, not formal body-condition assessments, veterinary measurements, diagnoses or an automatically calculated health score. Never equate these scores to the existing M5 structured weight/body-condition records.

Allow more than one entry per horse/date, including historical backdated entries. Store authored date/time correctly and display UK date format and 24-hour time (Europe/London default); handle daylight-saving transitions. Do not present a timezone field in diary forms: use Europe/London internally for new entries and preserve the stored zone of existing entries when editing. New entries default to now but never replace the user's selected entry timestamp on save. Apply existing validation, stale-update and duplicate-submission protections. Allow the author to edit their own entries and correct/remove an unwanted entry using a deliberate, accessible action, consistent with application retention rules.

## 3. Personal diary presentation

Provide **Diary** in the personal portal and contextual diary access from each horse detail. No duplicate horizontal navigation or inline editor on the diary collection. Use the approved Country Estate palette, Lora/serif typography, paper-like ivory surfaces, modest separators and excellent text contrast.

- An attractive, readable, chronologically ordered journal or timeline, not a dense data table.
- Group entries by date, displaying weekday/date and entry time. Preserve text and line breaks rather than truncating the entry in the reading view.
- The read-only entry view explicitly labels Activity, Condition and Behaviour as simple text (scores out of 10), without editable controls.
- Show horse's stable name (especially in an all-horse diary), activity, and both scores with clear text such as Condition 8/10 and Behaviour 9/10. Colour is optional and must not be the only meaning cue.
- When several entries share a date, order deterministically by authored time and stable ID. Proposed reading default: newest first for easy daily use, with an oldest-first option for reading chronologically.
- Global diary collection defaults to all the owner's permitted diary entries, all horses, all dates and all activities. Allow horse, activity and date-range filters and a visible clear/reset action; contexts explicitly opened from an individual horse may show that horse's diary with an obvious way to return to all horses.
- Use reasonable pagination without silently excluding older entries. Include concise empty states and immediate Add diary entry action.
- Optimise for everyday mobile entry and comfortable desktop reading using existing shared widths, breadcrumbs, navigation, inline validation and responsive controls. Long paragraphs wrap naturally.

Illustrative fictional entry:

> **Friday, 18 December 2026 · 16:30 — Willow**  
> Activity: Hacking · Condition 8/10 · Behaviour 9/10  
> Lovely hack out today. Settled nicely after the first few minutes and seemed much more relaxed than earlier in the week.

No photo gallery, social feed or public diary sharing in this milestone. Those remain in the existing future-ideas backlog.

## 4. Condition and behaviour graphs

Provide two readily accessible time-series charts in the diary for the selected horse: **Condition** and **Behaviour**, each using the recorded ratings and a consistent 1–10 vertical scale.

- Time axis uses authored diary timestamps, not upload dates.
- Adjustable period: all time, useful quick presets (e.g. last 7 days, 30 days, 3 months, 12 months), and custom from/to dates. Default to all available dates in keeping with collection filter policy.
- Plot actual individual observations in timestamp order, including multiple observations per day. Do not fabricate points, fill missing dates with zero, silently average scores or generate clinical recommendations. A simple line with visible markers and exact date/time/value is suitable. Distinguish observations from interpolation.
- Select a single horse for meaningful graphs; never aggregate unrelated horses by default. If the all-horse diary includes several horses, clearly select the horse for charts without changing the diary collection filter unnecessarily. A user with one horse selects it automatically.
- Show a readable numeric listing or accessible data alternative for the plotted values. Avoid reliance on colour alone; two separately labelled charts are preferred.
- Handle no data, one data point, long histories and multiple same-day entries without misleading results. Use established local assets; no external tracking, third-party data export or new large dependency without approval.

## 5. Export diary to PDF

Provide a prominent **Export PDF** action directly on the diary page. Default to exporting the currently selected horse(s), date range and activity scope, with an obvious option to export all of the user's diary entries. The export must include the full selected entries, not just the paginated visible screen.

Produce a directly downloadable, properly paginated A4 PDF suitable for keeping or printing as a paper diary:

- Modest HorseLane branding, title, relevant horse name(s), selected date range and chronological entries (oldest first for a printed diary).
- Each entry includes date/time, horse where appropriate, activity, Condition score and Behaviour score (both out of 10), and full text with paragraphs.
- Legible serif typography, comfortable spacing, repeating page context/page numbers, and appropriate page breaks for long entries. No web navigation, controls, private account details or unnecessary clutter.
- Use an actual PDF download; a print stylesheet/browser Save as PDF can be a supplementary fallback, not the sole intended export experience.
- Use existing approved local PDF capabilities if available, or identify the smallest suitable PHP dependency for separate approval if genuinely required. No remote document-generation service. Verify actual multi-page PDF rendering and completeness using synthetic diary content.
- Enforce owner access on every export and download. Prevent parameter tampering and cross-account/tenant disclosure. Generate securely, keep any temporary file private and clean up only operation-created temporary files. Do not store public PDF URLs, log entry text or create permanent document copies unless explicitly requested.

Chart export is not required initially; the diary PDF must reliably include the actual scores alongside the entries.

## 6. Privacy and continuity

This is a **personal owner diary**, not automatically a yard, club, staff or shared-horse report. Restrict entry creation to authenticated personal users with appropriate current authority for the selected horse. Only the author/account's authorised personal context may read, edit and export its entries. Do not expose a diary to another owner, borrower, carer or organisation merely because that user can see the horse, or to public booking/event pages.

Keep the author's historical diary when a horse changes yard or leaves their care, subject to existing account/historical rights and data retention policies. Do not transfer personal diary notes to a new horse owner or tenant. Existing explicit identity linking and account takeout requirements remain applicable. Future diary/photo sharing requires a separate approved policy; no new sharing privileges in M6.5.

## 7. Delivery and practical acceptance

- Reuse the canonical owner-UAT accounts from the protected `uat-profiles.private.json` registry (F64) across future milestones; do not create another per-milestone user set. This also applies to diary fixtures.
- Reuse F48 routine authority; use the existing `codex/m6-facilities-public-hire` branch under the subsequent owner override (F62). Add reviewed, non-destructive InnoDB migrations and update roadmap/decisions/UI/owner portal docs. Preserve previous milestone numbering and reports.
- Reuse existing portal auth, role/ownership scope, CSRF/Origin, prepared statements, validation and audit protections. Escape free text in HTML and PDF; do not accept executable markup. Protect all list/entry/chart/export endpoints.
- Use realistic, concise and distinct fictional entries for two horses with several scores/dates. Avoid duplicated or repetitive seed prose. Multiple same-day entries remain supported and covered by technical tests; owner UAT fixture tidy-up may retain one visible entry per horse/date. No real diary content, hosted deployment, live email, physical desktop control or system changes. Run focused tests and one consolidated CI/regression pass on both MariaDB targets.
- Verify date/time defaults and editing, historical entries, exact allowed activities, range validation, chronological display, filtering, score graphs (including multiple same-day observations), complete multi-page PDF contents and permissions/negative cases.
- Produce `docs/M6_5_REVIEW.md` and a brief private UAT guide. Keep owner UAT to three practical checks: (1) add/edit a diary entry on each horse, (2) browse diary and change graph period, (3) download and inspect the PDF. Report actual verification and outstanding manual/accessibility/launch gates succinctly.
- Stop on the milestone branch awaiting owner acceptance. Do not merge M6.5, deploy or begin M7 without separate approval.

## 8. Explicitly out of scope

Social/gallery features, photos attached to diary entries, public sharing, training plans, reminders for diary writing, AI analysis or clinical interpretation, expense/invoice generation, offline editing, new role/permission frameworks. Existing future requirements (medication, feeding, emergency sharing, PWA/read-only offline, insurance and commercial plans) remain in the backlog.

## 9. Owner UAT refinements — 18 December 2026

Owner requests concise distinct Olivia fixtures, explicit read-only activity/scores, no visible timezone field and slider-only score entry. These supersede the original numeric-select UI engineering choice, not intentional ratings, server-side validation, author privacy, historical continuity or multiple-entry support. Keep existing M6/M6.5 UAT items unchanged. Both milestones remain unaccepted; do not push these refinements, merge, deploy or begin M7.

## Approved M7.5 diary writer presentation

Add/edit uses the shallow seasonal bridleway header; real date/time shortcuts; authorised photo-based horse choices; illustrated native activity choices; ruled writing area; and independent continuous integer sliders with numeric values and endpoints. Keep all five existing activities, explicit All-horses selection, contextual/single-horse preselection, fixed horse on editing, and two deliberate new ratings including 5. Numeric and no-JavaScript alternatives remain available. Retain exact edited local date/time and stored zone, private author/history boundaries, server feedback, draft protection, filters, graphs and PDF. No fixed demonstration dates, sample writing, localStorage, timezone field, duplicate score dropdowns or new care authority. The photo choices do not grant image access where it did not already exist.
