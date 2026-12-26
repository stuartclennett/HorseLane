# HorseLane — UI Design System

**Date:** 15 December 2026  
**Companion to:** `HORSELANE_SPEC.md`
**Audience:** Product owner, developers and Codex  
**Status:** Country Estate implementation defaults approved for the M1 reference page, subject to accessibility and responsive verification; later product details remain qualified below.

This document defines the visual language and reusable interface conventions for HorseLane. It complements the master functional specification; it does not supersede business rules, permissions, security requirements or subscription decisions. Keep this filename unchanged and track revisions in GitHub.

**Current M2 authority:** DECISIONS.md F42–F47 and M2_DECISIONS.md §10 approve the amended local M2 slice, subject to schema/security prerequisites and separate system-change approval. Earlier open/proposed wording is superseded only for that subset. No hosting/real data/live mail/payment authority.

## 1. Design intent and decision status

**Confirmed decisions**

- Use Bootstrap initially, within the PHP/MariaDB application and shared-hosting constraints.
- Adopt the **Country Estate** visual identity: forest green, sage, muted gold, ivory and charcoal.
- Maintain a coherent visual identity across the HorseLane portals and public-facing pages.
- Offer limited organisation branding for public organisation pages, rather than a general-purpose website builder.

**Approved M1 design defaults (M0_RESPONSE.md §4):** the detailed tokens, fonts, component layouts, breakpoints, accessibility targets and interaction conventions below. Use these as approved reference-page defaults without treating them as new commercial or functional commitments. Resolve material deviations with the product owner.

HorseLane should feel like modern British countryside meets professional business software: calm, understated, warm and trustworthy. Avoid rustic ornament, novelty equestrian icons, busy backgrounds, excessive gradients, gratuitous animation and generic dashboard-template styling. The software is for real work, often outdoors on a phone or tablet. Clarity and speed outrank decoration.

## 2. Frontend implementation

| Item | Initial direction |
|---|---|
| UI framework | Bootstrap 5.3.x, pinned to an approved maintained patch release |
| Icons | Bootstrap Icons, one consistent icon family |
| Rendering | Server-rendered PHP templates and reusable partials |
| Interactivity | Vanilla JavaScript and Bootstrap's official JS bundle; progressive enhancement where practical |
| Styling | Shared HorseLane theme CSS, semantic CSS custom properties and Bootstrap component overrides |
| Fonts | Locally hosted Lora, with Georgia and generic serif fallbacks; delivered M3 theme accepted 17 Dec 2026 |
| Build | No mandatory Node.js, Sass compilation or frontend framework on the production server |
| Browser targets | Current mainstream desktop and mobile browsers; verify Android Chrome and iOS Safari as well as desktop browsers |

Use Bootstrap grid, utilities, forms, cards, tables, alerts, navbar, dropdowns, offcanvas and accessible modal patterns before introducing custom components. Build special controls (e.g. facility calendars) only where ordinary Bootstrap components cannot meet the need. Keep third-party dependencies minimal, pinned and documented. Do not add React, Vue, Angular, jQuery or an admin template by default.

Host production assets locally where practical. Use asset versioning/cache busting. Keep layout, theme and components shared in source control, without requiring private application credentials or a private database connection on the isolated corporate marketing host.

Suggested asset organisation (not a committed directory structure):

```text
assets/
  vendor/bootstrap/
  vendor/bootstrap-icons/
  fonts/
  css/horselane-tokens.css
  css/horselane-theme.css
  css/horselane-components.css
  js/horselane.js
```

The theme must load after Bootstrap. Use CSS variables for shared tokens and explicit component-level Bootstrap variable overrides where necessary (buttons, links, forms, pagination, focus rings, etc.). Changing `--bs-primary` alone does not recolour every compiled Bootstrap component. Avoid patching vendor files and avoid page-specific copies of common CSS.

## 3. Country Estate colour system

### 3.1 Brand palette (agreed)

| Colour | Hex | Role |
|---|---|---|
| Forest | `#244C3C` | Country Estate interface accent, main navigation, primary buttons, key headings |
| Sage | `#829580` | Secondary decorative accent, illustrations, subtle visual elements |
| Muted gold | `#C3A36B` | Restrained premium accent, decorative highlights |
| Ivory | `#F5F3ED` | Default page background |
| Charcoal | `#292E2B` | Primary text |

### 3.2 Supporting UI tokens (approved M1 defaults)

| Token | Hex | Purpose |
|---|---|---|
| `--hl-primary` | `#244C3C` | Forest |
| `--hl-primary-hover` | `#1B3B2E` | Hover/pressed primary controls |
| `--hl-sage` | `#829580` | Decorative sage |
| `--hl-gold` | `#C3A36B` | Decorative gold |
| `--hl-bg` | `#F5F3ED` | Page background |
| `--hl-surface` | `#FFFFFF` | Cards, form fields and tables |
| `--hl-surface-alt` | `#E8EBE3` | Sidebar, quiet panel backgrounds |
| `--hl-image-placeholder` | `#DCE4D8` | Horse/facility photo placeholder |
| `--hl-text` | `#292E2B` | Main text |
| `--hl-text-muted` | `#55645B` | Secondary text |
| `--hl-divider` | `#D8DDD5` | Decorative separators |
| `--hl-control-border` | `#6A796D` | Input and other meaningful control boundaries |
| `--hl-focus` | `#244C3C` | Visible keyboard focus on light surfaces |
| `--hl-success` | `#166534` | Success, paid, approved |
| `--hl-warning` | `#8B541C` | Warning, review required |
| `--hl-danger` | `#9F2727` | Errors, declined, destructive actions |
| `--hl-info` | `#255C85` | Informational status |

Use semantic tokens, not hardcoded colours scattered across templates. Brand colours are distinct from status colours. Forest is the default primary action; use muted gold sparingly, not as a substitute for warning. Sage and gold are not suitable for small white-on-colour text.

### 3.3 Contrast and accessibility

Aim for WCAG 2.2 AA: 4.5:1 for normal text, 3:1 for qualifying large text and relevant non-text UI boundaries/states. Never communicate status by colour alone. Combine readable labels with optional icons and colour. Focus indicators must remain visible on both light and dark backgrounds (use a contrasting light or dual outline on forest navigation). Do not remove Bootstrap focus styling without an equivalent.

Calculated contrast examples for the approved M1 light-theme defaults (rounded, sRGB relative luminance):

| Foreground / background | Ratio | Normal text |
|---|---:|---|
| White / Forest | 9.66:1 | Pass |
| Charcoal / Ivory | 12.45:1 | Pass |
| Muted text / Ivory | 5.63:1 | Pass |
| Forest / Alternate surface | 8.01:1 | Pass |
| Charcoal / Gold | 5.77:1 | Pass |
| White / Sage | 3.20:1 | Fail |
| White / Gold | 2.39:1 | Fail |

These checks cover specific colour pairs only; they do not certify the completed interface. Verify all actual text, controls, status states, focus indicators and organisation branding combinations, including hover and disabled behaviour. Decorative dividers are not control boundaries.

### 3.4 Example theme foundation

Illustrative CSS, not production code or a complete theme:

```css
:root {
  --hl-primary: #244c3c;
  --hl-primary-hover: #1b3b2e;
  --hl-sage: #829580;
  --hl-gold: #c3a36b;
  --hl-bg: #f5f3ed;
  --hl-surface: #fff;
  --hl-surface-alt: #e8ebe3;
  --hl-text: #292e2b;
  --hl-text-muted: #55645b;
  --hl-control-border: #6a796d;
  --bs-body-bg: var(--hl-bg);
  --bs-body-color: var(--hl-text);
  --bs-primary: var(--hl-primary);
  --bs-primary-rgb: 36, 76, 60;
  --bs-link-color: var(--hl-primary);
  --bs-link-hover-color: var(--hl-primary-hover);
  --bs-body-font-family: Lora, Georgia, serif;
}
.btn-primary {
  --bs-btn-color: #fff;
  --bs-btn-bg: var(--hl-primary);
  --bs-btn-border-color: var(--hl-primary);
  --bs-btn-hover-color: #fff;
  --bs-btn-hover-bg: var(--hl-primary-hover);
  --bs-btn-hover-border-color: var(--hl-primary-hover);
  --bs-btn-active-color: #fff;
  --bs-btn-active-bg: var(--hl-primary-hover);
  --bs-btn-active-border-color: var(--hl-primary-hover);
  --bs-btn-focus-shadow-rgb: 36, 76, 60;
}
```

Complete the outline, disabled, validation, focus, link, form and other component states before use. Do not infer support for dark mode from this light-only sample.

## 4. Typography, spacing and surfaces

| Use | Recommended treatment |
|---|---|
| HorseLane wordmark | Approved outlined artwork, unchanged; never recreated with a font |
| Editorial/marketing headings | Lora medium (500), Georgia, serif |
| Application headings | Lora semibold (600), Georgia, serif |
| Body, forms, labels, tables, cards and navigation | Lora regular (400); medium controls (500); Georgia, serif fallbacks |
| Money and numeric columns | Lora with lining/tabular numeric feature requests, exact decimal values and clear alignment |
| Base text | 16px / 1.65 line height (respect browser zoom); shared M3 theme accepted 17 Dec 2026 |
| Page heading | 24–32px depending on viewport |
| Section heading | 18–22px |
| Secondary metadata | 14px normally; avoid tiny text for operational information |

Use actual heading hierarchy and form labels, not just visual bold text. Use normal sentence case. Avoid all-caps except short optional section labels. Retain the approved HorseLane wordmark artwork unchanged; application typography must never retype or replace its outlined lettering. Confirm redistribution licences for font files and vendor assets.

Prefer Bootstrap's existing spacing scale (4, 8, 16, 24, 48px at the default root size). Use 12px where compact grouping calls for it. Use restrained 6–8px corners, fine borders and little or no shadow; reserve stronger elevation for overlays. White cards on ivory backgrounds; pale sage sidebar; forest top bar. Maintain clear whitespace between sections. Avoid nesting cards unnecessarily.

## 5. Responsive layout and navigation

Use Bootstrap's standard mobile-first breakpoints: xs <576px, sm ≥576px, md ≥768px, lg ≥992px, xl ≥1200px, xxl ≥1400px (CSS viewport widths). Use fluid application layouts; constrain reading/form widths where helpful. Test both portrait and landscape tablets, rather than relying on device detection. At narrower widths, reflow content without hiding essential information.

### 5.1 Common application shell

A consistent top bar contains HorseLane branding, context where appropriate, notifications and a user/profile menu. Provide a skip-to-content link, semantic navigation landmarks and a visible current page indication. Breadcrumbs are useful for deeper administration pages. Provide access to the personal or organisation portal through the account menu when the user has appropriate access; platform administration is not promoted to ordinary customers.

### 5.2 Organisation portal — `app.horselane.co.uk`

- At `lg` and above: persistent left sidebar (suggested 240–260px), top bar and main workspace.
- Below `lg`: offcanvas sidebar with a labelled menu trigger; keep current organisation/location visible in the header or content.
- Provide organisation and location selectors, including an organisation-wide view where authorised. Distinguish all-locations from a particular location and never silently switch scope on a financial or destructive action.
- Show only navigation permitted by the user's roles and active business entitlements. Server-side authorization is still mandatory.
- Suggested common navigation: Overview, Locations, People & customers, Horses (where relevant), Bookings, Tasks, Events, Finance, Communications and Settings. Add activity-specific items as required; do not hardcode a livery-only menu.
- Dashboard: actionable items (visitor approvals, booking requests, overdue payments, outstanding tasks), today's calendar, concise metrics and relevant shortcuts. Adapt widgets for clubs without premises, venue operators and yards. Avoid fake data and irrelevant widgets in production.
- Staff operational screens favour a simple task list, location/horse context, large completion controls and minimal scrolling.

### 5.3 Personal portal — `my.horselane.co.uk`

- One interface for standard customer access and activated full My Horse functionality. No second login or separate portal for upgraded functionality.
- Emphasise horse photographs, upcoming commitments, organisations, messages and financial history. Horse cards indicate relevant location or residency without implying a commercial livery agreement.
- Suggested mobile bottom navigation: Home, Horses, Diary, Finance, More. Adapt to available features; keep navigation labels stable where possible. On desktop/tablet landscape, use the shared sidebar or suitable desktop navigation. Reserve space for bottom navigation and device safe areas so it does not cover content or form actions.
- Standard users can see their authorised records, bookings, competition entries, payments and history. Do not put these behind an upgrade prompt. Full My Horse activation is an explicit opt-in; additional features appear in the same interface. Detailed entitlement matrix remains part of product design.
- Provide clear current/historical relationships, account settings and Takeout access without a subscription requirement. Use a generic horse/photo placeholder when no image is supplied.

### 5.4 Platform administration — `admin.horselane.co.uk`

Use the same visual system with a clearly identified platform-administration header and compact operational tables. This is the HorseLane operator's interface, not an organisation's accounts or settings portal. Avoid tenant brand overrides here. Privileged actions must clearly state the affected organisation and consequence; enforce separate authorization and applicable security controls from the master specification.

### 5.5 Corporate marketing website — `horselane.co.uk`

Use Lora editorial headings, forest and ivory surfaces, restrained photography and plain calls to action. Describe the platform's value to individuals, yards, clubs and venues. Provide sign-in/registration entry points. It remains independently hosted and must not directly access the private application database. Share the theme as static/versioned assets if deployed separately.

### 5.6 Public organisation pages and booking journey

Public transactional hostname `book.horselane.co.uk` remains proposed, not settled here. Reuse the public theme and allow shareable direct links to organisations, facilities and events. Public visitors must not need a HorseLane account to book or enter where the organisation permits guest participation.

Suggested order: organisation identity and introduction, location/contact details, livery packages and availability, facilities, events and competitions, membership enquiries where relevant, terms and booking/entry actions. Show only published content, enabled services and public facilities. Do not expose private staff, customer, horse or internal calendar details. Do not display private reservation details to public visitors; show availability only.

## 6. Limited organisation branding

Allow organisations to personalise their public pages with a display name, logo, cover/facility photographs, introductory text, contact details, selected visible sections and a primary accent colour. These are proposed initial controls within the agreed limited-branding approach.

- Keep the page structure, form layout, accessibility behaviour, status colours and booking/entry flows consistent.
- Permit a validated colour value or accessible preset; calculate contrast for the intended text and control states. If a colour cannot be used safely, choose a suitable foreground or restrict it to decorative accents and retain accessible HorseLane controls.
- Keep HorseLane identity visible (suggested unobtrusive “Powered by HorseLane” footer); exact co-branding policy to be agreed.
- No custom HTML, scripts, arbitrary CSS, custom font uploads or freeform layout builder initially. Escape/sanitise text; validate upload content, dimensions and size on the server. Apply permissions and distinguish draft from published content.
- Branding is scoped to the relevant public organisation pages. Personal, operational and platform admin interfaces retain HorseLane branding. Organisation-level branding is the initial default; location-specific variants and custom domains are not agreed requirements.

## 7. Reusable UI components

| Component | Convention |
|---|---|
| Primary button | Solid forest, white text; one dominant action per task/form |
| Secondary button | Forest outline or neutral treatment; e.g. Cancel, Back |
| Destructive button | Explicit action label and danger styling; confirm material consequences |
| Links | Forest, visibly distinguishable from text; underline inline links |
| Card | White surface, subtle border, clear heading; use for genuine grouping |
| Status label | Short readable text, optional icon, semantic colour; never colour alone |
| Form field | Visible label above input, optional help text, inline error and clear required status |
| Data table | Semantic headers, sortable columns, relevant filters, pagination; numbers right-aligned |
| Record list | Compact rows or cards on mobile; preserve essential fields and actions |
| Search/filter toolbar | Search, common filters and clear/reset; keep current scope visible |
| Date/time picker | Labelled, keyboard accessible; support direct entry or native controls where suitable |
| Calendar | Day/week/month or agenda as appropriate; provide non-drag alternatives and text status |
| Modal | Small, bounded tasks or confirmations; no stacked modal workflows |
| Wizard | Numbered steps, Back/Continue, current step, validation, save/resume where supported |
| Alert | Persistent inline alert for consequential errors; transient toast for minor successes only |
| Empty state | Explain absence of records and offer a relevant next action if permitted |
| Loading state | Visible progress for slow operations; avoid repeated submissions |
| File attachment | File name/type/size, clear upload status, preview/download and authorised removal |
| Photo card | Consistent aspect ratio, descriptive alt where informative, fallback placeholder |

Use labelled buttons for consequential actions (Approve booking, Record payment, Cancel entry). Icons supplement text. Icon-only utility controls need accessible names and sufficiently large touch targets; tooltips cannot substitute for labels on important actions. Use actions consistently: New [entity], Edit, Save changes, Cancel, Archive, Delete. The selected action and entity must be obvious. Avoid presenting a destructive action as the default.

## 8. Data entry and operational workflows

### 8.1 Forms and lists

- Use one-column forms on narrow screens and grouped two-column fields on wider screens only when relationships are clear. Keep labels visible; placeholders are examples, not labels.
- Use appropriate input types, autocomplete attributes and mobile keyboards. Do not disable paste in credential or verification fields.
- Indicate required fields in text or with a clearly explained marker. Validate on the server and optionally provide immediate client feedback. Associate errors with fields; provide a summary and focus the first invalid field on failed submission.
- Preserve entered non-sensitive values after a validation failure. Warn before discarding meaningful unsaved changes. Provide a distinct successful save state; do not imply a write succeeded before server confirmation.
- Keep common record screens consistent: list/search → detail → edit. Preserve search, filter and pagination state when returning from a record. Use pagination/server-side search for large datasets.
- Use full pages for long editing and multi-step workflows. Use modals for short actions, not entire nested records. Primary and secondary form actions should be in consistent order and remain accessible on small screens.
- Avoid wide fixed tables on mobile; prioritise fields, provide expandable details or deliberate horizontal scrolling for genuinely tabular data. Never silently omit totals or essential controls.

### 8.2 Organisation and location onboarding

Use a guided wizard: identity → organisation → first business activity → optional initial location → facilities for that location → staff/officials as appropriate → subscription → dashboard. Respect the master specification's requirement that a riding club need not have premises. Use a single facilities selection page per location, with labelled quantity controls. Create individual facility records, allowing subsequent naming/configuration. Reuse the same page when adding locations later. Keep facility and livery customer management accessible through the selected location; a horse, not its owner, is assigned to a livery location.

### 8.3 Personal onboarding and activation

New horse workflow includes a location step: select an available livery location linked to an existing organisation relationship, request to join a new organisation before choosing its location, or record a private/non-HorseLane location where applicable. Distinguish requested, approved and active relationships. Do not treat a location selection as a commercial agreement. Activation of full My Horse adds capabilities within the personal portal, with existing authorised data and history intact.

### 8.4 Bookings and visitor approval

Public facility booking should show the location, facility, hire period, total charge, maximum capacity as an informational rule, terms and availability. Use one responsible booker per reservation, not individual shared-capacity slots. Show the price before confirmation. A guest can enter contact details without registering. Offer optional sign-in without disrupting guest flow.

Clearly distinguish requested, awaiting approval, awaiting payment, confirmed, declined, cancelled and expired bookings as applicable. Do not label a provisional request as confirmed. First-time visitor approval and bans are organisation-wide; facility access rules remain facility-specific. Present approval actions in the organisation dashboard and show scope explicitly. Exact provisional hold duration/payment sequencing remains to be specified.

### 8.5 Events and competitions

Public event pages present organiser, venue, dates, classes, entry fees, eligibility, deadlines and rules. An event may use several facilities; each class may identify its ring/arena. External venue facility descriptions can be free text. Entry forms support multiple horse/rider or handler combinations and classes in one workflow, including guest entries. Summarise itemised charges and total before submission. Make clear which organisation is receiving payment. Public results and individual records must follow publication and privacy rules.

### 8.6 Livery availability and public enquiries

Display capacities and availability by location and livery package, not only total vacant stables. Clearly distinguish not offered, full, available and (if published) future availability. Livery enquiries do not create an active livery agreement automatically. Exact waiting list and enquiry lifecycle UI depends on agreed business rules.

### 8.7 Finance and daily operational use

Use consistent financial tables and totals, explicit date ranges, customer/horse/location/event context and status labels. Distinguish invoices, recorded payments and expenses; avoid double-counting or presenting outstanding amounts as received income. Payment methods are Cash, Bank transfer and Online payment only. Display verified payment status; do not ask for card details in HorseLane. Include a fast mobile expense-entry workflow with optional receipt attachment. Provide a clear success/error indication and protect against repeated submission. Daily staff tasks should prioritise horse, location, instruction, due time and completion action; chargeable service details appear only where permitted. Do not show financial or private information solely because it is present in a shared database.

## 9. Accessibility and real-world usability

- Target WCAG 2.2 AA, with a practical 44 × 44 CSS pixel target for common touch controls wherever feasible. Allow comfortable spacing to reduce accidental touches. The 44px goal is a HorseLane usability preference, not a claim that every WCAG AA target requires that size.
- Support full keyboard navigation, logical focus order, visible focus, screen reader labels, form error announcements, semantic headings and landmarks. Offcanvas/modal focus must be managed and returned on close.
- Support browser zoom and text enlargement. Test at 320 CSS pixels and at 200% zoom; allow necessary two-dimensional content such as calendars/tables to scroll within its container, not force the whole page to scroll sideways.
- Avoid hover-only interactions, colour-only distinctions, small tap targets, mandatory gestures and motion-dependent features. Respect reduced-motion preferences.
- Use meaningful text and short, direct instructions. Prioritise legibility in bright sunlight. Keep essential banner text readable using a subtle image-wide gradient and transparent text containers; keep text separate from user-supplied record photographs.
- Use UK English (`organisation`, `authorised`, `licence` as noun), GBP currency initially, 24-hour time and unambiguous British display dates (e.g. `15 Dec 2026`, `15/12/2026` where compact). Use the configured business/location time zone, initially Europe/London, and account for daylight saving. Do not assume the browser clock is authoritative for bookings. Backend storage and date calculations follow the technical architecture.
- Keep mobile pages lightweight: responsive thumbnails, image compression, lazy loading where appropriate, pagination, minimal JavaScript and no autoplay. Show clear network errors and allow safe retries; do not silently lose entered information. Offline operation/synchronisation is not an agreed initial requirement. Never persist sensitive data in browser storage merely to simulate offline support.

## 10. States, feedback and privacy

Design representative screens for normal, empty, loading, error, access denied, expired session, read-only/historical and restricted entitlement states. Use straightforward language: “No bookings today”, “Awaiting approval”, “Payment received”, “This membership ended on …”. Never substitute an upgrade prompt for a permission or error state.

A status change with material consequences should explain those consequences before confirmation. Account closure, bans, refunds and cancellations require particularly explicit scope and effects. Historical records remain readable where authorised; do not offer edit/delete actions that violate record retention or audit rules. Avoid exposing private names or details in publicly visible calendars, notification previews or shared URLs. UI visibility is not a security boundary; all requests and mutations require server-side checks.

## 11. Dark mode, branding assets and deferred design

The initial theme is light. Keep colour tokens semantic so a separately tested dark theme can be added later. Do not simply enable Bootstrap dark mode without defining and testing HorseLane-specific values for every surface and state. No obligation to ship dark mode in the initial release.

The logo/wordmark/monogram artwork and integration are approved as documented in §15 and the F41 acceptance below. Open design details: any later change to M1 text-font defaults; final product navigation and calendar implementation; organisation colour customisation and co-branding controls; public transactional hostname; dark mode rollout. Advanced themes, custom domains, custom page builders and native/offline apps are not part of this UI baseline unless later agreed.

## 12. Design acceptance checklist

Before implementing multiple modules, create a reusable design-system reference page or equivalent in the development environment, showing typography, palette, navigation, forms, controls, tables, statuses and common states. Use fictional test data only. It must not be a publicly deployed production admin/debug endpoint. Have the product owner review representative views before rolling out further screens.

| Check | Expected outcome |
|---|---|
| Brand | Country Estate palette is recognisable across portals; no unthemed Bootstrap primary blue controls |
| Responsive | Layout usable at 320/390/768/1024/1440 CSS px, portrait and landscape as relevant; no page-level unintended overflow |
| Keyboard | Navigation, modal/offcanvas, forms and booking controls usable without a mouse |
| Contrast | All real foreground/background pairs, focus and control boundaries tested; status readable without colour |
| Organisation context | Location/organisation clearly visible; access-dependent menus and actions match server authorization |
| Club with no location | Onboarding and dashboard work without fictional premises or irrelevant yard widgets |
| Standard personal portal | Multiple yards, clubs and historical records accessible without My Horse activation |
| Guest booking and entry | Can complete allowed public actions without an account; pending approval distinct from confirmation |
| Facility booking | Capacity presented as rules, not independently sold rider slots; no conflicting facility reservations |
| Custom branding | Logo and accessible accent work without changing shared controls or exposing private content |
| Finance | Numeric columns, statuses, payment methods and confirmation states clear on mobile and desktop |
| Resilience | Empty, loading, failure, retry, permission and session-expiry states present; writes not duplicated |

## 13. Instructions for Codex

1. Read `HORSELANE_SPEC.md` alongside this document. The master specification governs product functionality and technical constraints. Do not implement deferred features or infer commercial entitlements from a UI example.
2. Establish a shared Bootstrap theme, layouts, accessible components and representative reference screens before mass-producing module pages. Use reusable PHP partials and semantic tokens, not duplicated HTML/CSS per module.
3. Use approved M1 design defaults for the reference page; keep unresolved product decisions explicit. Never introduce arbitrary dependencies or infrastructure incompatible with shared PHP/MariaDB hosting.
4. Verify the design against the checklist, including actual browsers and assistive-technology checks where practical. Automated checks are useful but do not establish complete accessibility compliance.
5. Keep `UI_Design.md` and the master specification filenames stable. Track changes in GitHub with descriptive commits. Record significant changes to agreed design in the project decision log when used.

No application implementation or production assets are supplied by this specification. The CSS excerpt and layout conventions are illustrative design guidance.

## 14. M1 implementation and owner review

Following explicit local M1 authorisation, the Country Estate reference is available at `https://app.horselane.test/index.php/design-system`. The owner reviewed the direction and explicitly approved continuing it for four fictional portal shells. Each application host has one `/index.php/preview` layout using shared components; no further application screens or business workflows are approved by these examples. Marketing remains a separately deployable static site.

Implemented theme snapshots use Bootstrap 5.3.9, Bootstrap Icons 1.13.1, Inter and Lora with local font/icon files and licences, semantic theme tokens, shared PHP components and vanilla JavaScript. No runtime CDN/font-provider request or frontend build dependency is required. Synthetic data and illustrative prices are not policy decisions. Reference/preview routes are disabled in production and require explicitly enabled local/test configuration and a loopback peer. Actual responsive, keyboard, contrast and browser evidence plus outstanding accessibility checks are recorded in M1_REVIEW.md; owner direction approval is not a WCAG compliance claim or approval of M2 workflows.

**Owner disposition, 16 December 2026 (F39):** The owner intends to introduce the approved HorseLane branding and undertake a final visual review before formal M1 acceptance. No branding assets, replacement files or implementation scope are selected by this disposition alone; apply the specifically approved branding when instructed. Remaining M1-AC-05 checks carry forward as outstanding requirements without blocking acceptance. Continue browser/accessibility verification during branding and subsequent development; never record unexecuted checks as passed. M1 remains unaccepted, with no merge/deploy/M2 authority.

## 15. Approved HorseLane artwork — local integration, 16 December 2026

**Authority (F40/F41):** The owner approved the supplied HorseLane-brand.zip, authorised integration on codex/m1-baseline, subsequently approved the integration/visual design and formally accepted M1 on 16 December 2026. Branding/docs commit/push and a CI-gated merge/main push are authorised. Hosting, system configuration and M2 are not authorised.

The accompanying pack README identifies the **01C outlined wordmark** and **compact C2 monogram**, in **midnight navy #07182B** and white. Original lettering and paths are used unchanged; no font recreates the identity. Application/editorial typography is independent of the approved outlined wordmark; the accepted M3 Lora theme changes interface fonts only. The Country Estate forest/sage/gold/ivory/charcoal interface and Bootstrap 5.3 component library remain intact. `--hl-brand-ink` identifies the navy artwork colour separately from `--hl-primary` forest and status colours.

### 15.1 Variants and accessible placement

- Use supplied navy wordmark/monogram on light surfaces and supplied white variants on dark surfaces. No recolouring, stretching, clipping, CSS filtering or substituted letterforms.
- Shared application headers use white wordmark on forest, changing to the white monogram below 576 CSS px. Static marketing uses the navy equivalents on ivory. Desktop wordmark width is 196px; compact artwork sits in a 51×44px box with its original proportions preserved. Footer wordmarks remain 144px wide, with intrinsic height. Preserve clear space and a minimum 44px linked-logo touch target.
- The design reference contains approved light/dark wordmark, monogram and favicon examples; the previous typed HL ornament and improvised text wordmarks are replaced. Internal administration's platform avatar also uses the supplied monogram. Personal/fictional organisation initials are contextual identities, not platform logo substitutes.
- Identity images have a meaningful HorseLane alternative where informative; duplicate decorative marks use empty alternatives. Keep explicit portal/organisation labels, visible focus, and text/icons for statuses. Branding does not replace non-colour status information. Calculated navy/white contrast is 17.88:1, navy/ivory 16.11:1; white/forest remains 9.66:1. These pair calculations are not complete accessibility certification.
- All six surfaces and standard application error pages use local favicon SVG, multi-size ICO (16/32/48/64) and the supplied 180px Apple touch PNG. No PWA, service worker or installation workflow is introduced.

### 15.2 Source ownership, publication and provenance

Canonical runtime files are the seven selected assets in `assets/branding/`. The existing `bin/publish-assets.php` copier publishes identical files into each public root's `assets/branding/`; `--check` verifies consistency. PHP components share the brand/favicons markup; marketing retains equivalent static markup and needs only its own public directory to deploy independently. All runtime asset requests stay on their own origin.

Source ZIP SHA-256: `B282ACE7562597BD0F343778345267025936D876F24B93D645E2A53D1B95E4C9`. The selected files were compared byte-for-byte with their archive entries. Git attributes preserve these bytes across operating systems. Only the following runtime subset is distributed:

| File | SHA-256 |
|---|---|
| wordmark.svg | 104BF0A68B5DB80F747019913AD86BF918C27756BEEE37A04529327CBF6FD529 |
| wordmark-white.svg | B254AF0CDB04355779E83E5C83D73F21A2A717CE8103E6AD76219CD77337FA71 |
| monogram.svg | 190148EF8A0D0EB6BE21A44EAED894042805FF5472BA7E24ADB29DA39E2E1F0B |
| monogram-white.svg | A1FC0406B070CC33EBC70ED6C43557A8A2121D61718535113879FF202454B36F |
| favicon.svg | E386F47D626E9D3225D4ABE9176453739EA08DC8711F6D4046EC508E06F22C9E |
| favicon.ico | 1BAF4243147D5EADB6B0EFD24B6C7E1B7324F6FBA1E6AD8ACD8AD3C92EDE269E |
| touch-icon-180.png | AA70D01D7CD0E2459F64D2128ED4C4E60669AD8C498E524A0FA308EA87FA19F5 |

The ZIP is ignored for case variants, including HorseLane-brand.zip/HorseLane-Brand.zip, and remains outside public roots. Pack README, preview, redundant raster wordmarks/monograms, unused app-icon sizes and design/source material are not extracted into runtime assets or committed. Selected SVGs were inspected for executable/event/external-resource content; only the supplied self-contained vector artwork is used. No image-generation/editing or external icon service is needed.

### 15.3 Organisation branding and review gate

HorseLane platform branding is managed by shared components independently of fictional organisation display names/initials and public content. Preserve §6's limited organisation branding provision: later approved organisation logos/accessible accents can occupy their own scoped public-page context, while the HorseLane platform identity stays visible and platform controls/status meanings remain consistent. No organisation-branding settings, uploads, custom CSS, permissions or commercial workflows are implemented here.

See M1_REVIEW.md §§15–16 for executed regression/browser observations, limitations and formal owner acceptance. The design-system reference at `https://app.horselane.test/index.php/design-system` (identity examples at `#brand`) is the **canonical visual reference for future development**. Reuse its components and approved identity; keep it development-only. Continue browser/accessibility checks as components and workflows change. Carried-forward checks remain outstanding, not passed. Merge/main publication requires successful automated checks and no unresolved conflicts; no hosted deployment or M2 authority follows from M1 acceptance.

## 16. Approved M2 identity and optional organisation journeys — F42–F47

Keep the accepted Country Estate components and canonical local design reference. Registration/sign-in uses a unique verified email, not username, and is available independently from age 16. Do not require an organisation invitation/selector/setup before personal access. Empty personal state should explain optional later horse management/organisation association accurately, with no fake horse CRUD or organisation subscription demand in M2. Full My Horse is standalone in its later milestone, including private/non-HorseLane locations; personal activation commercial details remain separate.

The same account may open a separate my./app. session through reauthentication; clearly explain current-host versus everywhere logout and show the intended tenant/location on writes. Initial expiry is 60-minute idle/12-hour absolute. Keep admin functions denied and omit an admin signup path. Customer-link consent and issuer confirmation are distinct visible steps; shared contact email or name match cannot imply success. Location creation does not create an activity/subscription; permit multiple same-type activity instances and no-location clubs.

Use private synthetic code delivery/fixed-page forms initially. Convenient email activation/recovery links are retained as future requirements subject to logging privacy verification. No token in URL/query/fragment or diagnostics meanwhile. Preserve exact Origin/CSRF/cookie/TLS validation and accessible error feedback. M2_DECISIONS.md §6 criteria are approved targets, not tested results; continue M1 screen-reader/keyboard/zoom/device gaps honestly.

## Current M2 screen implementation

Local/test account and organisation journeys use the accepted topbar, compact branding, sidebar/offcanvas, Bootstrap panels and shared labelled form component. Error summaries are alert/focus targets with field links and associated aria-invalid/describedby errors; submitted passwords/codes are never echoed. Multiple-instance form targets include server-validated record IDs. Current-host versus global logout and separate portal sign-in are explicit. Organisation setup remains draft/synthetic; independent personal empty state imposes no tenant dependency. Canonical design-system reference and static marketing assets are unchanged. Native 200% zoom/registration validation observations and remaining precise viewport/assistive/offcanvas checks are recorded honestly in M2_REVIEW.md; this is not a new visual acceptance.

## M3 operational navigation — usability revision

Separate browsing, read-only detail and editing tasks. Personal navigation groups horses, independent locations, shared profiles and invitations. Organisation operations group overview, horses, packages, admissions/history, customers and associations. Record details provide a primary edit/management link; placements, transfers and departures use focused forms/confirmation views. Keep context visible: organisation, authorised location/filter, selected horse and responsible customer. Empty lists explain a useful next action. Customer records remain optional-account tenant records; horse linkage does not expose private data.

Reuse Country Estate panels, Bootstrap tables/cards/nav/offcanvas and labelled forms. View/record/location parameters contain no secrets and never grant authority: datasets and writes remain server scoped. Form errors retain the selected task; codes/passwords are never echoed. Fixed-page invitation review remains separate from explicit consent/confirmation. A protected offline synthetic UAT desk replaces repeated manual console-code retrieval, without a website mailbox. This revision awaits owner usability review; it does not certify the outstanding keyboard, viewport, screen-reader or browser matrix. The development design-system page remains the canonical visual reference.

## Permanent UI standards — owner-confirmed, M3 onwards

These standards apply during the current M3 refinement and every subsequent milestone. Implement them incrementally with functionality; fundamental usability must not wait for a final redesign. They supersede conflicting earlier presentation examples, without expanding milestone functionality.

### Screen separation

- Separate collection/list, record-detail and create/edit workflows. Never embed editing forms beneath, alongside or within collections. Tables/cards support browsing, selection and navigation, not inline editing.
- Place collection-level Add actions near the collection heading. Dedicated create/edit views provide consistent Save, Cancel and validation feedback. After saving, return to the appropriate detail or collection view.

### Collection presentation

- Personal and organisation horse collections use photo-based cards through one shared horse-card component, populated only with context-specific authorised fields. Use a consistent photograph placeholder when no photograph exists.
- A livery yard can browse all horses in its permitted scope, with location and package filters. Do not exclude horses without a current package or non-paying residents from the unfiltered collection.
- Horse photography remains a product requirement. Placeholder presentation does not implement photography delivery; do not add unapproved upload infrastructure prematurely.
- Use tables for information-dense operational/financial records. Use cards where visual identification or summary information assists navigation.

### Record relationships

- Explicitly show relevant associated records in tables, cards and detail views. Link authorised related records using meaningful record names, rather than opaque IDs or generic link text.
- Distinguish current from historical relationships. A historical label does not imply current access. Never fetch/expose inaccessible details merely to supply a relationship label; use the authorised historical snapshot or a neutral restricted/unavailable label, without a link.

### Consistency and acceptance

- Reuse shared list, card, detail and form components. Keep organisation/location context clear; preserve responsive layouts, accessibility and Country Estate branding.
- Usability review is a standard milestone acceptance requirement. Record actual human observations separately from automated technical checks and carry forward unexecuted checks honestly.

### Portal navigation and shared layout

- The sidebar is the primary portal navigation; mobile presents the equivalent navigation through the shared offcanvas menu. Do not duplicate it with horizontal tabs or button groups in content. Reserve tabs for related subsections within an individual record.
- Group sidebar links logically, placing everyday operational tasks first. Clearly mark the active item with the Country Estate palette, a visible non-colour cue and `aria-current`. Record/create/edit tasks highlight their parent collection.
- Consolidate password, login email and other account-management choices under **Account settings**. Show the signed-in identity consistently in the application header, rather than repeating it on individual pages.
- Use one principal page heading, with meaningful record/task context and no redundant repetition. Use subordinate headings only for genuine subsections.
- Use available screen width with comfortable responsive spacing. Avoid persistent development reminders in operational layouts. Keep design-reference access under Account settings and retain its development-only route restrictions.
- Personal and organisation portals reuse shared header, sidebar/offcanvas and page-heading components. These standards apply to current refinement and subsequent work without expanding milestone scope.

### Direct, secure sign-out and purposeful steps

- Selecting **Sign out** immediately submits the existing secure, CSRF-protected POST workflow, terminates only the current portal session and redirects to sign-in. Do not present an intermediate sign-out page or perform logout through GET. Retain **Sign out everywhere** as a separate protected action under Account settings.
- Avoid intermediate pages and confirmation steps that serve no meaningful user purpose. Preserve meaningful security, authorisation, consent and consequential-action checks; this rule does not waive them.
### M3 typography and overflow review — accepted implementation, 17 December 2026

The shared theme now uses the existing locally hosted Lora variable font (400/500/600), with Georgia and generic serif fallbacks, throughout body text, navigation, headings, controls, buttons, cards and tables. Shared editorial headings use medium weight; operational headings/emphasis use semibold. Body/control spacing and lining/tabular numeric feature requests support reading operational data. The design-system reference shows the candidate and numerical samples. This was presented for visual review and is retained as part of the implementation accepted with M3 on 17 December 2026 (F53); earlier candidate/Inter-Lora M1 snapshots remain historical evidence. Acceptance does not certify unexecuted browser/accessibility checks. No external font requests or new dependencies. The original outlined HorseLane wordmark, palette and Bootstrap conventions remain unchanged.

Remove the operational Development only sidebar reminder and synthetic-development banner rather than hiding their overflow. Retain a plain Design reference link under Account settings; no access-control or production-route restriction is changed. Shared flex children have shrinkable minimum widths and long text wraps; page-level overflow must not be hidden/clipped as a substitute for a working layout. Information-dense tables may scroll inside their responsive container without widening the page. Verify actual page/menu widths at mobile and desktop sizes and record manual/native zoom/accessibility limitations honestly.

### Fundamentals-first record management — M3 refinement and future milestones

Prioritise routine creation, viewing, search, editing and management of horses, people/customers, locations and facilities before advanced relationships. Horse details are the natural starting point for location, arrival, move/livery-change and departure actions. Show essential details/common actions first; use contextual disclosures for sharing, loans, yard connections and historical data. Do not make these secondary features dominant portal navigation. Use equestrian language (stable name, arrival, move, livery package, owner connection, departure), not canonical identity, controller or database terminology. Preselect known horse/customer context; derive a move destination from its selected authorised package rather than requiring duplicate selections. Return saves/actions to the relevant record. Preserve explicit recipient consent, two-party linking, current permissions, tenant/location isolation, quota transactions, historical periods and no silent cross-yard termination.

Horse profiles have a **mandatory stable name** as their primary everyday display/search name and an **optional registered name** for formal identification/future competition use. Both personal and organisation collections use the common photograph-led card with stable name, optional registered name and permitted keeper/customer, sharing and location information. Distinguish recorded involvement from verified legal ownership. Search both names only within existing authorised scope; names never prove identity or trigger automatic matching. Photography remains required; placeholders do not authorise upload infrastructure.

Use shared presentation helpers for UK dates (`16 Dec 2026`), 24-hour times (`14:30`) and exact GBP (`£125.00`, including £0.00). Persist ISO/date-only and UTC timestamps; date-only values do not shift timezone. Timestamp presentation honours the organisation timezone, defaulting to Europe/London for personal views; this reversible engineering default does not rewrite stored dates. Input date controls retain valid ISO values. Money remains integer pence; presentation must not introduce floating-point calculation. Synthetic fixture display names should be realistic; scenario IDs/descriptions belong in technical metadata/UAT documents. Never rename manually created data as fixture cleanup.

Checkboxes/radios sit immediately beside their associated clickable labels through shared form styling. Flexible fieldsets and wrapping action rows must keep every action inside its panel and viewport at narrow widths/200% zoom; do not conceal overflow. Confirmation forms show one meaningful task heading, retain an accessible fieldset legend without redundant visible headings, and preserve necessary consent checks.

### UI backlog

- **Sticky footer:** keep the shared footer near the viewport bottom on short pages, in normal document flow, without covering content/actions. Not implemented in this refinement; review narrow layouts, zoom and keyboard traversal when scheduled.
- Continue native 200% zoom, mobile/browser, focus and assistive checks. Automated headless reflow/label measurements supplement rather than replace owner visual judgement.

### Owner feedback carried into the proposed core-record milestone — 17 December 2026

M3 and its focused follow-up UAT are owner-accepted. The following are upcoming improvements, **not changes implemented by this acceptance/documentation task**:

- Give sign-in and other short forms responsive maximum widths on large screens, through shared components; keep mobile widths comfortable and collection/table layouts spacious.
- Clearing the search field must restore results rather than leave a stale filtered list. Proposed detail for review: clear the keyword filter while retaining separately visible location/package filters; Clear all restores the full permitted collection.
- Show new-customer fields only when creating a customer. Selecting an existing customer must hide creation-only fields; server validation must not create/overwrite a customer from hidden/stale fields.
- Existing-horse admission must support both owner-initiated and yard-initiated entry points, reusing existing horse identity/authorised records with appropriate consent. Do not force duplicate horse creation as a navigation prerequisite. Retain two-party authority, private-data separation, one current home, package/capacity checks and historical continuity.
- **Sticky footer remains in the backlog:** bottom-of-viewport placement on short pages, in normal flow without covering content/actions, with narrow/native-zoom/keyboard verification.

The proposed next scope in DEVELOPMENT_ROADMAP.md prioritises comprehensive core record management, including photographs and multiple/emergency/kin contact records, before advanced relationships or finance. Owner review/implementation authorisation is still required; all current visual/security/accessibility conventions remain binding.

## M4 core record implementation standard — F54

M4 is owner-authorised by M4_CORE_RECORDS.md; the earlier proposed M3-C/planning holds are superseded. Reuse the shared record field catalogue, dedicated list/detail/edit/photo views, bounded repeatable contact/address/emergency controls and authenticated private image renditions. Structured names are completed intentionally; never split historical display names automatically. Profile contact changes do not change login credentials. Sharing a personal contact snapshot is explicit and excludes DOB/private notes/emergency contacts/photos; no automatic propagation or global directory.

Short authentication forms use a responsive 30rem maximum; richer profile forms use 52rem while collections retain available width. Search clearing submits the current filters immediately. New-customer inputs are conditional on selecting new customer and ignored server-side for an existing customer. The account workspace uses normal-flow flex layout to place its footer at the bottom of short pages; no fixed overlay or root overflow masking. Keep photo-led shared horse cards and placeholders, unchanged platform marks, Lora/Country Estate, one page heading, sidebar/offcanvas and contextual advanced actions. M4 media is private raster-only local processing; operational photographs/logos do not replace HorseLane identity. Native browser/accessibility checks not executed remain outstanding.

## Permanent M4 owner UAT refinements — F55

Use one comprehensive Add/Edit Horse form, including every available optional horse-profile field and integrated upload/replace/remove photograph controls. Only stable name and existing context requirements are mandatory. Do not split basic editing, full-profile editing and photograph editing into redundant workflows. Accepted limited shared-horse grants remain limited to their authorised basic fields. My profile opens the signed-in person's own detailed record; its Edit includes name, addresses, contacts and photograph management.

Photograph controls belong only to horses and people; organisations may manage a logo. Hide provider/location/facility/activity photograph controls and reject new writes there, while preserving existing files/metadata without cleanup. Person emergency/next-of-kin, additional contact methods and additional addresses are collapsible, with emergency/kin above additional contact details. Providers have labelled business contacts and their own emergency telephone, never personal emergency/NOK forms. Categories use a controlled, multi-select, extensible lookup; nominations show the appropriate professional category and are validated server-side.

Current registered-customer contact details use an authorised live projection, not manual update/share buttons or old snapshots. Display source/provenance, keep personal fields read-only to organisations, and permit organisation-specific customer notes/status/billing details separately. Unregistered customer contacts remain editable locally. Emergency information is accessible to appropriate operational staff in their permitted current customer/site context. Eligible horse names/registered names and current involvement are basic identification, not links to private profiles or additional sharing/admission authority. Historical data must be labelled historical and never masquerade as current contact details.

Sidebar navigation retains Customers over the shared Directory model and Organisation setup over its profile/configuration; remove duplicate Directory/Organisation profile entries. Highlight Arrivals & history and Arrival requests correctly. Expose Arrange arrival from horse details and Arrival requests from relevant customer/site/organisation pages and navigation. Use one shared, accessible, navigable breadcrumb component beneath page headings/hero areas, containing only authorised record labels. Owners land on all permitted locations by default; collection filters narrow results, while site-specific operations explicitly select and revalidate their site. Scoped staff never obtain an all-location permission from that presentation default.

## Permanent M4 UAT refinements — F56

- Populate structured names from saved fields. Show a legacy-only display name separately with an explicit invitation to complete First name and Surname; never split or replace it implicitly.
- Use one shared emergency/next-of-kin relationship lookup across portals: Spouse or Partner, Parent, Sibling, Child, Relative not immediate, Friend, Neighbour, Grandparent, Other. Other reveals a descriptive text entry. Preserve historical unlisted descriptions as Other with their original text when edited.
- Additional contact entry exposes Label and Value only. Validate and infer email/telephone on the server, with clear feedback for unrecognised values; existing internal type/primary metadata is retained where applicable.
- Existing-customer editing keeps the selected record/person fixed. Business nominated-contact selection is for business records only; intentional billing/responsibility nominations remain separate. Current authorised personal details must be visibly read-only values in both view and edit contexts, with a brief customer-maintained explanation, never empty editable substitutes.
- Put Edit beside the record heading or immediately adjacent summary, using wrapping shared actions rather than extreme-right alignment. Successful login needs no redundant Signed in success banner; retain errors, security notices and header identity.
- Organisation logos remain secondary to HorseLane branding, preserve aspect ratio and fit a responsive maximum 12rem by 6rem. Show the authorised logo on Organisation overview as well as setup. Preferred providers is a collapsible optional section.
- Label the existing horse passport identifier Unique Life Number (UELN). Place the authorised nominated veterinary practice, telephone and emergency telephone near the beginning of both ordinary and comprehensive horse details; do not require navigating a private provider directory to read the permitted emergency projection.

## Deferred UI improvement — personal location summary

Owner feedback: personal/independent location detail pages lack a useful summary. Add a concise summary of existing authorised location information and context in a future UI refinement, reusing shared detail components. This cosmetic improvement is non-blocking for M5 and must not delay it; it does not authorise additional location functionality or commencement of M5.

## M5 shared presentation — F57

Centre portal content within the available workspace using a default maximum width of approximately 1440px. Retain comfortable responsive spacing and the existing narrower form limits. Calendars and genuinely data-heavy views may opt into the available wider workspace through the shared wide-layout class; do not mask overflow. The earlier personal-location summary backlog is now delivered in M5: show existing authorised location type, description/address/contact and independent-location context without creating an organisation/subscription.

Horse detail is the entry point for Health & care. Keep common routine actions near headings, dedicated collection/detail/edit forms, category-specific facts, collapsible optional cost/responsibility sections and separate care/due/appointment semantics. Use the shared month/week/agenda component, source links, UK dates/24-hour times, visible textual source/status labels and a practical narrow-screen agenda. Private costs/notes and documents must be clearly distinct from explicitly shared operational care. Original PDFs are authenticated downloads, never trusted embedded content. Care/rota/notification navigation belongs in the shared sidebar/offcanvas, not duplicate horizontal portal tabs. Keep the approved HorseLane marks, Lora and Country Estate palette.

## Permanent validation, filtering and entry standards — F58

- Failed submissions identify affected fields using relevant inline messages, visible invalid styling and programmatic associations (aria-invalid and aria-describedby). Focus an accessible error summary with links to fields; open optional sections containing errors. Text explains errors; colour alone is insufficient. Retain entered non-sensitive values. Never repopulate passwords, one-time codes, file inputs or other secrets. Client feedback complements, never replaces, server validation; business/permission errors may also require a general explanation.
- Collection views start with all permitted horses, locations, categories and dates. Apply a filter only when explicitly chosen; primary sidebar/offcanvas navigation must not inherit the current record as an implicit filter. Calendar starts without a horse filter; normal month/week display periods remain appropriate. Preserve explicitly selected filters during collection pagination/calendar navigation, tenant isolation and staff site restrictions. Detail-page contextual actions may explicitly select the relevant record.
- Add care uses a category selector and clearly labelled Update care form action. Preserve common entered values during category changes without creating a record. Completion uses an explicit per-horse outcome and submission, without an additional attestation checkbox.
- Organisation sign-in automatically enters the sole accessible organisation at all permitted locations. Show organisation choice when several are accessible; retain switching and intentional, authorised return links. With none, retain organisation creation/selection entry.
- Staff shift selection includes all currently eligible staff in the authorised context. At all locations, show site-assigned staff as candidates; saving their shift still requires their assigned location. Never substitute the signed-in user for the eligible staff list.

## M6 facilities and public hire — F60

Use the shared hire-availability day/resource component in public and private booking journeys; its read-only example is in the canonical design reference (#facility-hire). Display facilities side by side when space permits and stack usable labelled slots on small screens, with date/location/facility controls. Text must distinguish Available, Booked and Unavailable. Never show another customer's identity, private block reason, internal rate or booking reference publicly. Maximum riders is informational and comes from the existing facility profile, not separate ticket inventory.

Keep selection through guest verification/sign-in. Review consecutive times, duration, per-slot prices/total, contact, conditions and approval policy before one submission. No compulsory account/horse or separate visitor application: the first booking is the approval request. Show Awaiting approval and expiry distinctly from Confirmed. Present a prominent pending queue linking to detail and explicit CSRF-protected actions; do not put editing forms in collection tables. Routine cancellations are available before start, with policy/financial-consequence text; past records remain readable and never imply attendance or a refund.

Keep rules, booking detail/note editing, hire publication settings and block editing separate from collections. Preview opening slots and reservation/block conflicts before saving rules. Contextual Book a facility, Hire settings and Booking permissions reuse facility/customer detail. Visitor permission management is reached from Booking policy or customer context, avoiding a second primary Customers menu. A public profile uses only explicitly approved business fields and a modest approved organisation logo, preserving HorseLane identity. Retain UK dates/24-hour times/GBP, Lora, accessible feedback, wrapped actions, max-width and sidebar/offcanvas conventions.

## M6.5 personal diary — F62

Personal Diary uses paper-like shared ivory panels, full paragraph-preserving timeline entries, separate create/edit/detail views, date grouping and clear author-private context. Each 1–10 subjective score requires an intentional choice: an untouched 5/10 slider is not submitted as an observation. Provide keyboard-accessible sliders only (no duplicate numeric dropdowns), explicit Awful/Perfect endpoints, field feedback and visible numerical outputs. Read-only entry views explicitly label activity and both scores as simple text. Diary forms omit the timezone field; stored timezone handling remains internal. Graph controls select one horse without changing journal scope, default all dates, show actual observations and exact accessible data. Direct PDF exports complete scoped entries oldest first, with modest branding, A4 serif text and page context; no app navigation.

## M6 availability-rule UAT refinement — F65

Rule collections show effective dates, explicit Ongoing (no end date) and applicable weekdays. Use a clear preview-to-save progression: initial primary Preview slots and conflicts, a visible final Save action with its readiness explained, and readable dated/status/conflict tables. Distinguish blocking rule conflicts from existing reservations/blocks whose agreements remain unchanged. A changed form requests a fresh preview. Long previews retain accessible Save actions above and below the results. Calendar range labels derive from applicable rule slots, never a fixed daily cutoff.

## Guest booking confirmation controls — F66

Display the verified guest name beside End Guest Access. The reminder-preference form has a Save action only, with no ambiguous Cancel control. Successful preference saves announce success and return to the same public venue/facility/date calendar without ending guest access. Place the navigation-only Return to Bookings link immediately before Cancel booking in the confirmation actions; only the explicit CSRF-protected cancellation POST cancels. Keep these actions adjacent in reading order and allow wrapping at narrow widths.

## M7 clubs, events and tuition — F68

Use the existing portal sidebar, Country Estate components, UK dates/times and exact GBP presentation. Event detail is the starting point for classes/sessions, facility reservation, participants, running order, manual results and communication. Keep collection, detail and editing separate; essential selection/review/confirmation remains one practical flow. Show whether the booker is the rider or is acting for a specifically authorised represented rider; never infer rider identity from a typed name. Show capacity/status and fees in readable tables, with a combined total/terms before submission. Tuition generation uses dated slot/conflict tables and an explicit Preview then Save action; changed details require a fresh preview. Reuse month/week/agenda calendars without public client identities. Private directions are separate from public location descriptions. Club new-contact fields are conditional, existing member identity stays fixed while editing, and operational communication previews authorised recipient counts without email lists. No new design direction or cosmetic scope expansion.

Ordinary lesson offerings must not appear to reserve an entire advertising horizon: explain the booked/held interval separately from optional whole-event hire. Source-linked generated facility blocks must not create duplicate shared-calendar events. Teaching staff have an explicit own-schedule/roster view with contextual attendance editing, rather than tenant-wide management screens. Verified account activation displays authorised historical participation read-only; do not present cancellation controls merely because a history receipt permits reading.

## Organisation shell and dashboards — F69

Every organisation opens at its own dashboard, whose sole principal heading is the organisation name. Place Switch Organisation immediately beside the heading only when more than one organisation is currently accessible. Organisation breadcrumb links return to that dashboard. Keep Choose / create organisation in the sidebar. Desktop and mobile/offcanvas use the same activity-aware, capability-aware navigation, combining multiple activities without duplicate links; a club without livery must not inherit horse-care/livery menus. Shared calendar, contacts, notifications and permitted administration remain available.

Show useful authorised activity summaries, linked headline figures, upcoming dates and outstanding actions: livery horses/customers/package places/residency/care; club members/renewals/teams/events/entries; venue facilities/hire/approvals/events; instruction clients/sessions/clinics/available appointments. All-locations means all permitted locations, never unrestricted tenant access. Empty or unauthorised summaries must not expose private labels/counts. Draft activities remain visibly labelled setup, without claiming commercial activation.

After organisation sign-in, revalidate and open the last accessible organisation dashboard; otherwise open the sole accessible organisation, show the chooser for multiple choices, or offer eligible creation/onboarding for none. A persisted preference conveys no authority. Explicit organisation switching must replace the complete shell context. Preserve contextual record links and ordinary secure POST sign-out.

## M7 owner corrections — F70

Club member creation/editing includes email and confirmation, mobile/other phone, address and postcode using the existing Directory profile/contact methods. Require matching emails; show field-specific feedback and retain valid entered values. Existing selected contacts are reused; contact identity remains fixed on member editing. Authorised live personal information is visibly read-only and remains maintained by the person, never overwritten from a club form. Member summaries show email/mobile and one effective Status. Use the user-facing label Membership Type; preserve agreed type/price/history snapshots.

Competition management uses Shows → Classes → Entries, without generic Class / Session labels. Separate Active/Cancelled/Completed from explicit publication and visibility; Public/Members Only is eligibility. Show date fields are calendar dates; class times are 24-hour local times, with class day for multi-day shows and clearly labelled cm for jump height. No instructor fields in class forms. Preserve hidden facility relationships and historical agreements.

Organiser entry offers an existing member/customer or inline new participant, without leaving the workflow or duplicate identity creation. Default rider/handler to the participant; disclose different rider/guardian selection only when needed. Avoid internal representative terminology and the redundant booker-is-rider checkbox. Actual rider eligibility, guardian authority, guest verification, terms, bans and capacity remain server-checked. Show entry has no manual approval step; legacy pending resolution is explicit. Public calendars link published public shows to details/classes/entry without reserving unspecified facilities.

The shared sidebar background must cover the whole shell/navigation height, including navigation longer than the viewport. Desktop sidebar participates in shell height; mobile offcanvas retains its own scroll. Verify actual geometry/background coverage, never hide overflow as a fix.

## Everyday language and the event editor — F71

Use natural, concise equestrian and everyday business language throughout user-facing screens. Describe the user's task; do not expose database relationships, architectural terminology or internal security concepts in labels unless necessary to make an informed decision. Examples: Venue, Other venue, Who can see this event?, Event contact details, Visitor information and Who can enter?. Necessary privacy distinctions stay clear in everyday language, such as private directions shared only with confirmed bookings.

The event/show editor has one Venue section: One of our venues, An existing external venue, or Add a new venue. Offer only permitted choices and show/enable the fields for the selected option. Existing locations/venues are reused; a new external venue can be saved inline. Visitor information and private directions are optional; never automatically publish a private address from an existing record. Retain the separate explicit facility-reservation workflow for own venues. Hide Business Activity selection and retain/infer its internal association.

Existing show dates and optional start/end times must be populated even after entries exist. Editing unrelated fields must preserve exact stored starts, ends, entry opening and closing instants, including seconds and the event's stored timezone. Blank new start/end times retain the documented all-day meaning; an all-day end includes its whole end date. Keep collection/detail/editor classification based on the event itself, never incidental child rows.

## Application wording, class editing and validation — F72

Plain English is a permanent application-wide rule, across every portal and workflow. All new or modified screens use concise, familiar British equestrian and everyday business language. Avoid corporate wording, database/architecture terms and unnecessary technical explanations. Preserve necessary distinctions in privacy, responsibility and money. The comprehensive wording review belongs to the later UX milestone; this correction does not authorise that redesign.

A **class** is an individual competition within a show. A **session** is a facility booking or an instructor-led period of tuition, including clinics and private lessons. They are not interchangeable. Apply the appropriate term to titles, headings, actions, breadcrumbs, notifications and errors, irrespective of the shared internal model. The competition editor hierarchy is Organisation → Shows → Show name → Edit Class. Organisation links open its dashboard; Shows opens the show collection; the named show opens its detail page. Never link a breadcrumb to an unsupported generic session collection.

Shared validation reports each distinct problem once in its summary, with links only to the relevant visible controls. Field errors also appear beside their controls with accessible highlighting; retain non-sensitive entered values. JavaScript must reuse server-rendered feedback rather than append duplicate summary messages. General booking or business conflicts remain general errors, never assigned to a convenient unrelated field.

Existing class values, including the start time and show day, populate from the saved record in the show's timezone. Minute-precision controls must not turn unchanged timestamps into amendments. Ordinary descriptive edits remain available when entries exist. A material timetable amendment requires explicit acknowledgement that existing entries remain and participants will be notified; display the current start beside that acknowledgement. Recheck applicable conflicts and keep historic entry fees/terms intact. Capacity cannot fall below reserved places. This is a focused correction using existing forms, not a new edit wizard.

## M7.5 implementation standard — F73

The approved visual handover is `UX_Design.md`, `Terminology.md` and the supplied offline mock-ups/artwork. They supersede earlier shell presentation where inconsistent; accepted functional specifications still determine behaviour. Keep the development design reference as the canonical implemented component reference, and apply those same components to actual application routes. The independently maintained marketing site remains outside scope.

Use the shared Country Estate shell: Lora, original HorseLane marks, quiet full-height sidebar, mobile offcanvas, clear active item and a centred workspace (1440px by default, wider for calendars/rosters). Keep short forms constrained. Use one ordinary application footer in document flow; do not duplicate development footers or conceal overflow. Keep the organisation name as its dashboard title, with combined activity-aware navigation and permission-scoped summaries.

The nine personal page scenes use locally published seasonal WebP assets resolved at render from today's Europe/London date, independent of the date being browsed. Use transparent banner text containers, an image-wide contrast gradient and empty decorative alternatives; failed scenery must preserve content and controls. Horse portraits remain separate, authorised, fully contained images with neutral placeholders and keyboard-accessible enlargement. No stock photograph may stand in for a real record. Existing photo validation, storage and access controls remain authoritative.

Personal Home summarises the actual account; horse profiles combine their own authorised agenda, the current author's private diary excerpts and recorded results. Never infer a placing, financial status, individual competition start or horse association from a name. Facility hires with no recorded horse association remain account bookings. Care dates, booked visits and completed care are distinct. Diary reading preserves paragraphs, activity and scores; numeric/keyboard alternatives supplement sliders without weakening intentional-score validation.

Use task-authorised horse choices: no redundant chooser for one horse, named links for two–four, searchable native selection for five or more. Show permitted identifying facts for duplicate names. Carry explicitly chosen horse context between personal task collections within the portal session; revalidate it every request, clear revoked choices and preserve All horses reset. Home, My horses and Account settings remain account views. Never use remembered context to reassign an edited record or grant access. Retain account-wide commitments independently of horse-specific records.

Show programmes distinguish confirmed entries, places held, class times and individual starts. Filtered running-order prints include confirmed entries only; historic entry records remain available separately. Public availability uses readable time choices, status text and an exact selected total, clearly stating that selection creates no reservation. Existing approval, capacity, guest verification and financial rules are unchanged.

Warn before leaving changed record/diary forms without storing private drafts in browser storage. Retain safe values on errors and preserve immediate CSRF-protected POST sign-out. Disable accidental repeated submission only as an interface aid; server idempotency remains mandatory. All new wording follows Terminology.md across screens, messages, notifications and outputs. Record actual automated and manual evidence separately; usability and assistive-technology approval require human review.

## Approved second UX pass — account appearance and editors

The owner approves HorseLane-UX-Pass-2.md and its interactive/screenshot references for local implementation. Use **Oak & Gold** by default, with **Original, Meadow, Saddle and Pine** also available. The Original palette above remains an explicit selectable theme, not the application-wide default. Preserve approved HorseLane artwork, Lora, semantic statuses and Country Estate character. Theme colours belong in central semantic custom properties, including compiled Bootstrap component overrides; never scatter per-page palette literals. Seasonal imagery is independent of theme. Keep first-pass transparent banner text, standard dashboard heights and compact sidebar spacing.

Account settings presents five labelled preview tiles, a visible/accessible selected state, the Oak & Gold default indicator and immediate saving/success feedback. Save via the existing authenticated, CSRF/Origin-protected POST settings workflow. Theme selection is private to the immutable login account, persists across sessions/devices and follows that account in personal and business portals. Unknown/absent stored keys use Oak & Gold. No localStorage or shared cross-host preference cookie. Anonymous public application pages use the safe default; privileged admin activation remains gated.

Diary add/edit uses a shared shallow bridleway header, a date/time panel with Today/Yesterday/Choose date, authorised horse photo choices, illustrated native activity choices, lined writing area and independent continuous integer 1–10 sliders. Show numeric values and endpoints while keeping untouched new ratings explicitly unchosen; selecting 5 must work deliberately on keyboard/touch. Keep numeric and no-JavaScript alternatives discreetly available. Use real civil dates (UK for new entries; retain a historical entry's zone), backdating, fixed edited horse identity, author privacy, graphs/filters/exports, accessible feedback and draft protection. Never silently choose a horse after a failed explicit selection.

Horse editing starts from Edit profile. Use the shallow meadow header, stable name and permitted location, About [name] everyday fields, optional passport/microchip and less-frequent sections, and an adjacent whole-photo panel that stacks on phones. Preserve every existing field, allowed/unknown option, precise date and identifier check; the mockup's year-only input is not a schema change. Native radio choices may present short option lists as buttons. Open invalid optional sections automatically. Upload replacement/removal remains staged until the existing atomic Save; Cancel/error retains the saved image. The authoritative 8 MiB/24-megapixel limit prevails over the illustrative 20 MB caption. Do not edit ownership, yard placement, account links or care authority through this form.

Home omits the horizontal horse strip for a single horse. Multi-horse Home links no longer display initial-letter badges. Larger-herd profile switching retains the dropdown without a redundant search input; other task-specific choosers retain their approved behaviour. Mockup review bars, season/demo selectors, local-storage code, sample data, standalone HTML and sidebar artwork are not imported. Native device/assistive-technology and final visual acceptance remain human checks.

## M7.5C — Shared collection patterns (confirmed owner approval)

Apply these reusable patterns to the personal/organisation care Calendar, yard Customers and shared authenticated booking lists. The supplied M7.5C brief, interactive reference and desktop/phone images govern this scoped visual pass; existing functionality, permissions and account themes remain authoritative. Do not convert unrelated tables or editors automatically.

- Keep the main horse selector or search visible. Secondary criteria use a labelled Filters disclosure without JavaScript and an enhanced native dialog with JavaScript. Opening restores applied values. Apply submits GET; Cancel, Escape and close discard drafts and restore trigger focus. Date errors retain input, identify the field and focus an accessible summary within the dialog. The phone panel scrolls within the available viewport.
- Count each applied criterion once, with a date range counted once, and offer individually named removal links. Search remains explicit; no asynchronous search is required. Clear filters preserves search, organisation and permissions. Reset view clears search and restores the initial date/view/sort defaults. Criteria or sort changes reset pagination. Preserve validated list context on detail/back/validation journeys; no arbitrary return URL may be followed.
- Search and sort the full permitted result set before pagination. Keep useful result counts, sorting and paging together. Distinguish unavailable/empty collections from no matches; a failed search offers reset rather than suggesting duplicate creation as its only remedy.
- Use one semantic record/action source. Suitable customer/booking tables become labelled cards at approximately 850px of available collection width, not an assumed device width. Preserve column-header associations, unique IDs and a single focus stop per action. Comparative grids remain tables. Names, emails and values wrap; never conceal page overflow.
- Status has visible words and another cue such as an icon/border, with readable contrast across all five themes. Use Add customer, Book a facility, Review, View and Clear filters, with correct plurals and existing UK date/GBP helpers. Keep meaningful 44px targets and visible keyboard focus.
- These collection banners use the existing seasonal assets at about 144px desktop / 116px phone minimum height. Text remains transparent over the shared contrast overlay; long headings may grow. This is a scoped exception to the retained dashboard/other-page baseline, not a dashboard redesign. Keep existing HorseLane artwork, Lora, portal context and saved palettes.

Calendar week view has one Monday-first strip and coordinated Previous/Today/Next navigation. A day selects/focuses its agenda; selecting it again or Full week restores the week. Preserve Month/Week/Upcoming agenda, date jump, every existing filter and both appointment/external-event actions. Group by actual local date, distinguish source types, handle all-day/cross-month periods and keep overdue care separate. Do not manufacture reservations for manual events.


## M7.5D — Business dashboards/navigation and carried C refinements

Use shared activity-aware dashboard panels, urgency-first summaries, a named organisation heading, original seasonal art and all saved themes. Business banners aim at 150–175px desktop / 130–145px phone minimums; names, context and enlarged text may grow them. Transparent text containers and legibility overlays remain mandatory. Organisation switching stays next to the title when more than one organisation is accessible, with an accessible compact phone label. Location controls default to all permitted sites and remain server-scoped; valid context travels through links, not a new permission or forced single location.

First-action panels link to existing records/forms and derive completion from those records only. A club can start with membership or events and need not own premises. Do not show empty management panels as setup instructions. No guided/persisted onboarding in D; no Yard Jobs/Handover panels or controls.

Show programmes order classes by time/ring; keep the selected class and entries/running-order/search immediately together on phones. Individual starts, class times and entries are distinct. Print and detail returns preserve valid class context. Day planners use authoritative opening/slot boundaries and text-labelled confirmed/held/blocked states. An informational event does not reserve a facility. A continued hourly session on a half-hour comparison row must not masquerade as a new half-hour booking; show its actual session range. Preserve an accessible single-facility view and full record links.

Carried C standards: visually hide redundant primary filter labels while retaining their accessible names; keep secondary field labels. On phones use a concise meaningful parent breadcrumb instead of repeating the full trail/current heading. Fit sort selectors to their selected text without clipping or page overflow. Reduce Calendar stacking through shared spacing and inline removable criteria. On customer cards give identity/contact/horse information the available width and place account status alongside the action below it. Keep one data/action source, native/no-JS fallbacks and visible focus; never conceal page overflow as a fix.


## E–G shared workflows and onboarding — F78

Business editors use shared constrained forms, logical sections and responsive field grids. Keep essential identity/contact/date/price fields visible; optional guardian/break/note/reference details may use native disclosures. Open sections containing validation errors and preserve submitted non-sensitive values, exact saved dates/times, optional fields, live read-only contacts and historical terms. Grouping is presentation, never a field removal or permission. Use common adjacent Save/Cancel actions and comfortable controls without page overflow.

Public application discovery uses clear event/class/session cards with actual dates, location, fee, availability and textual status. A progress indicator describes selection → details/verification → review → management; it must not imply that selection holds a place or that confirmation means payment. Preserve separate guest verification, facility approval policy, automatic eligible competition confirmation, secure management and return context. Marketing remains separate.

Getting started is an optional, persistent navigation destination. Saved records determine progress; no forced sequence, compulsory profile disclosure, artificial completion state or paywall. Personal guidance supports independent accounts/horses/private locations; affiliation is optional. Business guidance combines enabled activities and permitted scope; clubs need no premises. Normal Home/dashboard remains usable. An organisation chooser links to a dedicated creation view; server entitlements still govern creation. All manual visual/device/assistive acceptance and carried D findings require actual review.

## Shared application frame and filtering — M7.5 owner refinement

These rules supersede earlier page-level width limits and expanded multi-field filter layouts.

- Centre the complete application frame (header, sidebar, workspace and footer) within **1600 CSS pixels**; use all available viewport width below that limit. Use a subtle theme-derived background outside the frame. Align page content and banners through one shared workspace gutter. Narrow forms constrain their own contents, never the page banner. Calendars and dense tables may use the entire workspace, with scrolling confined to the component. Keep sticky navigation aligned to the actual header/footer and retain mobile offcanvas navigation; do not conceal layout overflow.
- Use the shared compact **Filters** disclosure/dialog for multi-field collections, initially collapsed. Keep common horse/location selectors and search visible where useful. Keep a single-field filter directly visible. Size selectors to their contents within responsive limits rather than stretching them across the page.
- Provide **Apply filters** and **Clear filters** inside the panel. A valid application closes it; invalid values retain accessible feedback. Show the active criterion count on the button and a visible **Clear filters** action outside when criteria are active. Cancel/Escape discards unsubmitted panel changes. Retain the native disclosure and GET submission without JavaScript.
- With no explicit criteria, collections show **all permitted records**, without silently inheriting a horse from a previously visited profile. Explicit horse shortcuts remain valid. Calendar display periods and diary graph horse/reading order remain view context rather than hidden record restrictions.
- Preserve existing search behaviour: **Clear filters** clears filter criteria while retaining the separately visible search text and the current organisation/section. Clearing search restores results subject to any remaining explicit filters; **Reset view** restores the collection defaults. Never remove server-enforced tenant, horse or staff-location restrictions. Dedicated Shows navigation retains its competition scope when cleared.
- Implement these rules centrally through the application frame CSS and shared collection-filter component, including care, documents, calendars, diary, bookings and events; do not add page-specific width or disclosure workarounds.

## Permanent tables and record lists — M7.5 owner refinement

These confirmed conventions apply across personal, organisation, public application and administration views, and supersede conflicting earlier mock-up examples.

Link the identifying customer, horse, event, facility, package, member or appointment information to its existing authorised destination. Use another meaningful field or combination when a name is unsuitable. Remove separate columns or mobile-card slots that only repeat View, Open, Details or Edit navigation. Prefer detail with Edit available there; link to an editor when that is the existing primary destination. Retain independent related-record links, including customer horses, and valid organisation/filter/pagination/return context. Do not invent a detail route for a read-only historical or restricted projection.

Keep explicit genuine operations and their existing confirmation, permission, CSRF and business rules. Place them in record details where appropriate; list-level operations need a clear workflow reason. This convention grants no new delete capability. Never turn a row or card into one broad click target when it contains other links or controls.

Use natural/content-aware table layout, not equal-width columns. Identity/contact/descriptive fields get room; short statuses, numbers and amounts remain compact. Let long values wrap when necessary without page overflow, clipping or hiding information. Dense tables may scroll within an accessible component. Mobile cards use the same permitted record source, meaningful links and readable full-width identity/contact content. An Action column is optional and only justified by genuine operations.

Shared search inputs should be approximately 320–420 CSS pixels wide on desktop when space permits and fit the available width on narrow screens. Retain accessible labels, native GET/no-script behaviour, Enter submission, normal hyperlink behaviour and visible keyboard focus. Verify shared consumers and representative long/duplicate records, filters, pagination, related links, restricted accounts and operational controls.


## Permanent sidebar conventions — M7.5 owner correction

The owner-supplied sidebar package establishes [SIDEBAR_NAVIGATION.md](SIDEBAR_NAVIGATION.md) as the maintained navigation specification, superseding conflicting sidebar examples in older mock-ups. Every permitted nonempty section is independently collapsible, including single-link and future sections. Fresh login opens Overview and at most one permitted primary activity section. Session/organisation/activity-scoped choices persist across requests; new destinations reveal their section, while a subsequent deliberate collapse remains visibly marked. Horses is current on horse-record/detail/editor routes; Dashboard is current only on Dashboard. Native headings carry right/down indicators; ordinary links use non-directional decorative diamonds. Desktop uses natural document scrolling; mobile drawers retain accessible vertical scrolling/focus and every permitted link remains reachable without scripting. Preserve existing routes, authority, personal navigation, selected context, application width and saved themes. The linked specification defines permanent automated and audit coverage.

## Permanent development and UX preservation

The owner mandates incremental preservation across all development. Follow the permanent UX preservation section in [UX_Design.md](UX_Design.md), root [AGENTS.md](../AGENTS.md), and the versioned [presentation inventory](../tools/ux-audit/presentation-requirements.json). These supersede conflicting earlier illustrative layouts; omission never authorises removing approved features. Existing sidebar/table corrections remain authoritative.
