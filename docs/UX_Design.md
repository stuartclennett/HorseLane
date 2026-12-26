# HorseLane · User experience

**Country Estate · Revision 0.4 · Application-wide terminology review · 21 December 2026**

Companion to `docs/UI_Design.md`. Save this file as `docs/UX_Design.md`. The existing design system remains the authority for the shared shell, brand artwork, accessibility and component conventions. Current functional specifications, accepted decisions and permission rules govern real data and actions.

**What should change?** A rider should recognise their horse before reading a menu. A yard manager should see what needs doing before opening a report. A club secretary should recognise the show they spent months organising. Give each of them a place that feels like theirs.

**Revision 0.4.** Apply [Terminology.md](Terminology.md) to all new user-facing wording. UX.2 reviews existing language across the application before the portal layout work. See UX-22 for scope and evidence, UX-30 for acceptance tasks and UX-32 for sequencing.

**Revision 0.3.** The personal portal now covers the owner’s day, seasonal scenery, single and multiple horses, horse cards and shared filters. UX-07 to UX-09 and UX-18 to UX-19 describe the agreed direction. UX-06, UX-10 and UX-11 retain the photograph, diary and privacy rules. Existing organisation and public journeys remain in scope for design continuity. The user’s implementation brief determines what to change. A screenshot cannot grant permissions or approve deployment.

## 1. First review

Open [HorseLane-Personal.html](ux/HorseLane-Personal.html) locally. Start on Home, compare **Single horse** and **Multiple horses**, then change season. Use **Mock-ups** to visit other roles. Reload to restore the sample data. The pack’s [banner overview](ux/screens/HorseLane-Banners.png) shows all nine scenes in four seasons. The live interface omits the preview controls.

| Start | Try this | Decide |
|---|---|---|
| My Horse | Find Spirit’s next appointment, open Health & care, then add a diary entry. | Does the portrait earn its space? Can you tell care is still due? |
| Personal diary | Read the pheasant story, filter by activity, edit an entry and try saving without choosing both ratings. | Would you enjoy coming back after a ride? |
| Competition result | Open Spirit’s Autumn Show result from his profile or the mock-up menu. | Does the rosette feel like something you would keep? |
| Willowbrook Farm | Find the farrier’s horses. Approve Mia’s first visit, then look at the yard calendar. | Are the time, scope and consequence obvious before committing? |
| Bracken Vale Riding Club | Find the Winter Show, open 70 cm jumping, check Spirit’s start time and clear the class filter. | Could a steward use this at the collecting ring? |
| Greenbank Equestrian | Choose 11:00, review the guest hire, change the time. | Can you tell what it costs, whether you need an account and whether it is confirmed? |

The example date is Monday 21 December 2026. On Chester’s profile select **Add photo → Choose photo** to try an image from your device, or **Try a sample** to see the inset filled. Select the photo again to enlarge, change or remove it. The optional sample is illustrative and is not a photograph of Spirit. Names, dates, entries, prices and results are illustrative. All changes stay in this tab’s memory. Reloading clears them. Use sample text only. The prototype has no live login, backend, messaging, payment or public sharing. The venue journey ends before verification. The club’s pending entry is read-only here. The yard example demonstrates a decision.

Under `docs/ux/screens/`, the four season folders contain 36 full desktop views. `Single horse/` has nine desktop comparisons, `Mobile/` has 13 phone views and `Examples/` includes a combined horse and activity filter. The 12 earlier yard, club and venue references are in `docs/ux/reference/`. Existing live controls omitted from an example must remain available. Only the supplied examples have been exercised. Five-horse search, permission changes, live dates, payment and care transitions require application tests.

## 2. Decisions to review before rollout

| ID | Proposed choice | How to decide |
|---|---|---|
| D1 | On the horse profile use a horse-free countryside background and an inset for the owner’s photograph. Organisation and event pages retain their own image. Use compact headers on working lists and forms. | Compare a portrait, a landscape and no image. Assess the frame size and stacked panels at actual working widths. |
| D2 | Use Lora across the application, including operational tables. | Compare the actual running order and diary at normal and enlarged sizes. Check similar names, digits and prices. The existing Lora candidate still needs visual sign-off. |
| D3 | Give yards **Today at the yard** and clubs **Clubhouse** as landing headings. | Ask users to find the organisation overview without coaching. Retain **Overview** in navigation if the themed label is unclear. Mixed organisations keep a neutral heading unless an activity has been explicitly selected. |
| D4 | Offer an author-only diary excerpt on the personal horse page. | Check visibility when showing the horse page to another person. If owners dislike incidental exposure, use a date and **Read diary** link by default. Never show an excerpt in the organisation portal. |
| D5 | Show a keepsake-style view for a recorded placing. | Ask riders whether it feels earned. Keep standard lists factual, including ties, corrections and unplaced outcomes. |
| D6 | Add an approved countryside illustration to spare sidebar space. | Remove it if it competes with navigation, adds scrolling or loses recognisable detail. |

Record each decision as **Keep**, **Revise** or **Drop**, with the observed reason and the agreed screen reference. Apply accepted changes to the shared design reference first.

## 3. Shared design rules

### UX-01 · Where personality belongs

| Surface | Visual treatment | Example |
|---|---|---|
| Personal horse, diary, result | Warmest. Photograph, date, journal paper or earned rosette. | “Spirit took the stream in his stride. The pheasant, however, was a different matter.” The owner supplies the story. |
| Organisation overview, event, facility | Recognisable place, familiar names, date and next decision. | “A first visit for Mia” followed by the actual hold expiry. |
| Organisation calendar, members, running order | Compact, legible, little decoration. Preserve context and active filters. | “3 confirmed starts · 70 cm jumping” |
| Medical history, money, access, cancellation, errors | Precise, calm, unambiguous. Give the exact subject and effect. | “Booking declined. The hour is available again.” |
| Platform administration | Compact operational interface with clear tenant scope. | “Willowbrook Farm · Booking history” |

Show affection through the horse, the rider’s words, the yard and genuine achievements. Avoid horse puns in feedback, random greetings, confetti, sounds, invented milestones, stock praise, streaks or badges for routine admin. Never gamify animal condition or overdue care.

### UX-02 · Shell and wayfinding

- Keep the white 01C wordmark at 196 px on forest. Below 576 CSS px use the white C2 monogram in its 51 × 44 px box. Preserve the supplied paths and proportions. Use the navy variants on light backgrounds where already specified.
- Keep signed-in identity in the shared header. When space runs out, move secondary actions and identity details into the labelled menu. Keep organisation and location scope visible before any consequential action. Allow long names to wrap.
- At 992 px and above use the existing sidebar, approximately 240 px wide. Below that breakpoint use equivalent offcanvas navigation with focus containment, Escape, a named close button and focus return. No second row of portal tabs or mobile bottom navigation.
- Use a tinted active surface, leading rule and `aria-current`. Detail and edit pages highlight their collection. Breadcrumbs lead back to the correct authorised list with filters and pagination preserved. Restore selection or focus after return.
- One H1. Use the horse, show or facility name where it establishes context. Include the business date for time-sensitive work. State **All locations** explicitly when appropriate. Do not manufacture a location for a club.
- Keep **Account settings → Design reference** visible in development only. Use [the local Country Estate reference](https://app.horselane.test/index.php/design-system) and [approved identity examples](https://app.horselane.test/index.php/design-system#brand) on the WampServer machine.
- Keep one intentional next step per task. A second panel may have its own decision. Keep collection, record and edit views separate. Place **Add** beside the collection heading. Return to the relevant record or list after a successful save.

### UX-03 · Components to add to the reference page

Use Bootstrap 5.3, Bootstrap Icons, the existing PHP partials and the shared theme. The offline study is a visual reference. Use the separate seasonal WebP files in UX-07. Do not copy the HTML’s embedded assets, demo router, dependency bundle, styles or in-memory decisions into the application.

| Pattern | Required content | Fallback and behaviour |
|---|---|---|
| Horse portrait | Accessible stable name, authorised details, location if known, diary and care actions where permitted | Unknown fields disappear cleanly. Missing photo gets the shared neutral placeholder. A long name reflows onto an opaque surface. Keep the actual photograph separate from the decorative background. |
| Organisation or event heading | Title, explicit date or date range, location, next action and one optional image | Remove the photo column if unavailable. Keep a compact heading for ordinary work. |
| Diary page | Date, time, horse, activity, paragraphs, numeric observations and author-only actions | Reading view preserves full text. A labelled excerpt may end early and links directly to the full entry. |
| Agenda row | Date stamp or time, subject, supporting context, destination | Whole row may be one link. A static row has no chevron. Always show the year across a year boundary. |
| Decision panel | Status icon and wording, named subject, exact time and expiry, link to review | Surface the earliest actionable deadline. Link to the remaining queue. Remove resolved urgency when the state changes. |
| Event programme | Start, class, held and confirmed places where relevant, exact fee, class link | Preserve a semantic table. On narrow screens use a labelled scroll region or compact rows with visible field labels. |
| Result | Event, class, date, horse, rider, verified result, access context | Decorative rosette only for a known placing. Always render the result as text. |
| Availability selector | Date, facility, duration, unavailable states, selected times, full price, review action | Keyboard-operable. Selection has a tick, text and pressed state. Unavailable periods never disclose who booked. |

### UX-04 · Type, colour and layout

Retain the Country Estate palette. Use the shared semantic variables for forest `#244C3C`, ivory `#F5F3ED`, pale sage `#E8EBE3`, charcoal `#292E2B` and muted text `#55645B`. Gold `#C3A36B` is a decorative highlight. Sage and gold are unsuitable for small white lettering. Navy belongs to the approved artwork. The blue rosette is decorative and has no status meaning.

Use locally hosted Lora 400, 500 and 600 with the existing fallbacks. Body text starts at 16 px, with roughly 1.55–1.7 line spacing. Keep supporting information at least 14 px and enlarge operational labels when needed. Use tabular figures for times, fees and numbers. Keep forms around 48–52 rem wide and prose around 60–70 characters per line.

**Proposed exception for review.** The study uses larger, editorial headings on personal banners and horse, event, yard or result pages, up to 64 px for a short horse name. Keep ordinary H1s at the existing 24–32 px. Scale and wrap rather than truncating. Try a compact title whenever the subject is long.

Use 16–24 px between groups, 12–20 px within a group, 6–8 px corners, fine borders and restrained depth. A paper edge and gold bookmark belong only to the diary. Avoid a box around every field.

| Width | Expected behaviour |
|---|---|
| 320–575 px | Single column, monogram, visible menu, wrapped controls and full page scrolling. Put a pending decision before a routine agenda. Keep the primary action near the top. |
| 576–991 px | Wordmark and offcanvas. Use one or two columns according to actual content. Collapse before text, controls or prices collide. |
| 992 px and wider | Sidebar, two complementary columns where useful, working forms constrained for reading. Keep full width for the roster and calendar when needed. |
| Enlargement and reflow | Test 200% browser zoom and 320 CSS px. No page-level horizontal scroll or hidden actions. Allow local horizontal scrolling only for genuinely two-dimensional content. |

### UX-05 · Photography

1. Prefer real, authorised images. The sample portrait, people, yard and arena are illustrations drawn from the existing HorseLane visual material. Never assign a stock horse to an actual record or use a generic arena to imply a venue offers it.
2. Keep ears, eye and muzzle in mind. Portrait uploads, group shots and square phone photos will rarely fit a wide banner. Always use a separate inset on the horse profile. Preserve the whole photograph at its natural aspect ratio and keep text outside it. Avoid requiring a new image editor.
3. Keep the name and actions legible with the brightest possible upload and with images disabled. Restrict overlays to crops with verified contrast. Keep text outside user-supplied photographs. Seasonal banner text containers remain transparent; use a subtle image-wide gradient for contrast. Decorative illustrations get empty alternatives.
4. Use authorised thumbnails for lists and a suitably sized image for detail. Reserve the image footprint, lazy-load below the fold and avoid a full-resolution download per card. Remove failed media gracefully. No remote font, tracking pixel or automatic third-party sharing.
5. Preserve per-request access checks. Public use requires explicit publication rights. Use a neutral fallback when a photo is missing, withdrawn or outside the viewer’s scope. Where a yard or event lacks a suitable approved image field, display the text-only version and record a follow-up.


### UX-06 · Horse banner and responsive panels

**Two separate images.** Use the HorseLane meadow as a decorative background with an empty alternative and a forest fallback. The landscape contains no horse. Keep the name, details and controls legible over an image-wide gradient, with transparent text containers and no solid or translucent text rectangle. Use the actual horse’s current authorised profile image in the inset and on its collection card. No second upload or new photo store is needed.

| Viewport in CSS pixels | Horse banner | Below the banner |
|---|---|---|
| 1200 and above | Name, facts and actions on the left. Framed photograph at the right, up to about 344 × 250 px in this study. Constrain the workspace on large monitors. | **Coming up** on the left, **From your diary** on the right. Place the latest eligible result below both. |
| 992–1199 | Keep the sidebar. Scale down the inset within the banner. | Full-width **Coming up**, then **From your diary**, then the result. |
| 576–991 | Offcanvas navigation. Keep the name and photo alongside one another while they fit. Allow the buttons their own line. | Same single-column order. No horizontal swipe or hidden diary. |
| 320–575 | Compact inset beside the name. Details and buttons occupy the full width below that row. Permit wrapping and allow the banner to grow. | Same order. Keep the next appointment visible as early as possible. |

The threshold uses browser width after display scaling and zoom. For the production layout, collapse earlier whenever navigation, enlarged text or translated content leaves insufficient room. Preserve reading and keyboard order. If the diary is unavailable, let the agenda use the full width without a blank placeholder. Keep a genuine empty state distinct from missing permission.

**Photograph states**

- **No photo.** Show a camera and **Add photo** only to someone allowed to change this horse’s profile. Other viewers receive a neutral image placeholder. Do not display a sample horse in the live application.
- **Photo present.** The whole inset is an accessible button. Open the full photograph without covering its subject with controls. Place the edit control and alternatives where the user can reach them by keyboard or touch. Identify the horse in the accessible name.
- **Different shapes.** Preserve orientation. Scale the frame within its size limits and fit the whole picture using `object-fit: contain`. Allow neutral margins for unusually wide or tall images. No stretch or forced panoramic crop. Verify ears, muzzle and any rider remain visible when enlarged.
- **Change or remove.** Reuse the current authorised photo workflow. Keep the previous photo on cancel, failed validation or upload error. Explain the effect before permanent removal. Refresh the card and detail from the same source after success. Respect historical and restricted roles.
- **Preview only.** The HTML uses an in-memory photo picker for JPEG, PNG and WebP up to 20 MB. Those constraints are for this prototype only. The application’s existing server-side safeguards and limits remain authoritative. No selected file is included in an export, network request or persistent browser store.

### UX-07 · Nine personal banners

Each page has a recognisable place. Keep the viewpoint and focal subject consistent through the year. The decorative picture changes with the season. The owner’s photograph, typography, palette and control positions stay independent of it. Use the [comparison sheet](ux/screens/HorseLane-Banners.png) to review the composition.

| Personal page | Directory under `assets/banners/` | Scene | Scope on arrival |
|---|---|---|---|
| Home | `home` | Farm in the Yorkshire hills | Whole account |
| My horses | `my-horses` | Two horses grazing | All available horse cards |
| Horse profile | `horse-profile` | Three oaks, hedges and meadow | One named horse, with inset |
| Diary | `diary` | Tree-lined bridleway | Horse and activity filters |
| Health & care | `health-care` | Stone stable courtyard | Horse filter |
| Calendar | `calendar` | Open gate and field path | Horse filter |
| Bookings | `bookings` | Outdoor school | Horse filter |
| Events & results | `events-results` | Showground, jumps and marquee | Horse filter |
| Account settings | `account` | Modest Yorkshire stone cottage | Account holder |

**File selection.** Each directory contains `spring.webp`, `summer.webp`, `autumn.webp` and `winter.webp`. Use the pack’s `assets/banners/manifest.json` for exact names, native dimensions and page keys. These paths describe the handover. Integrate them through the repository’s existing static asset conventions. Keep a single allowlisted page-to-scene mapping. All horse profiles use the same meadow, regardless of ID. The grazing horses and stable horse are decorative and never stand in for a user’s horse.

**Live behaviour.** For the UK launch, resolve the season from the current Europe/London date at page render. March–May is spring, June–August summer, September–November autumn and December–February winter. Browsing a past diary or future booking leaves today’s season unchanged. Resolve and request just the active file. Use distinct cacheable URLs. If the file is missing, show the solid forest backing with readable content. A failed decorative request must leave the layout and controls intact. Check cached pages at season changes.

**Layout.** Dashboard/Home and ordinary page banners share a 220 px minimum height, reduced to 200 px on small phones. Do not give dashboards a separate deeper banner. Use minimum height rather than fixed height: longer headings and wrapped controls may grow the banner without clipping. A horse profile may need extra natural height for its separate authorised portrait (288 px minimum, 240 px on small phones). Use cover for scenery, with the main subject towards the right and a forest gradient beneath the left-hand title. Centre the meadow behind the inset. On phones favour the right-hand subject and darken the lower text area. Check especially winter snow and the bright cottage. Use empty alternatives for scenic images. Keep meaningful content in HTML. Avoid new large banners on editing forms, detail dialogs and payment steps.

**Review controls.** The personal mockup keeps the selected season and account size while navigating. Its embedded image sheets, fixed December examples, single/multiple switch, season buttons and role chooser belong only in the offline review. They may deliberately show spring scenery with December appointments. Production derives both settings automatically. The live horse filter remains available.

### UX-08 · Horse selection and account size

Count distinct horses available to the current user for the relevant task. Respect existing owner, carer, historical and delegated permissions. A visible horse does not confer access to its diary, billing or care actions. Check access again on every read and save.

| Available horses | Experience |
|---|---|
| None | Keep authorised account bookings, past records and owner events. Offer a permitted first-horse or connection action. Explain unavailable horse-specific tasks. |
| One | Use the horse’s name, hide the redundant filter and preselect the horse for eligible horse-specific actions. Keep owner-only bookings and events visible. |
| Two to four | Below the banner, show **All horses** followed by named buttons with small thumbnails or initials. On a profile, offer just the named horses. |
| Five or more | Use a labelled, keyboard-accessible searchable chooser with the same permitted choices. Disambiguate identical names using permitted identifying details. |

Start a fresh combined view on **All horses**. Carry the selected horse between Diary, Health & care, Calendar, Bookings and Events & results during the personal session. Keep the chosen horse visible and announce changed result counts. Buttons need an accessible pressed state, a visible outline and keyboard focus. Wrap on phones. Keep selection distinct from focus and independent of colour.

Home, My horses and Account settings always show the account view. Visiting them leaves the remembered filter intact. A specific profile action explicitly scopes its destination to that horse. A link to a combined Home list may explicitly reset it to All horses. A profile switch changes the whole profile, including photo, links, care, excerpts and results. Preserve the calling list on Back. Keep activity, date and other local filters specific to their own collections.

If a horse becomes unavailable, clear stale context, explain the change without revealing restricted details and offer a fresh selection. Never transfer a draft to another horse. Clear remembered selections on sign-out or account change. On a shared record show only permitted participants. Do not infer hidden names or counts.

### UX-09 · Owner Home and My horses

**Home.** Show the local date. For one horse use “Your day with Spirit” and a useful next commitment or an honest quiet-day message. For multiple horses use a time-appropriate greeting such as “Good afternoon, Stu”, with horse count and the number of distinct upcoming items this week. Omit an unavailable display name gracefully. For zero horses use the owner greeting. Keep each fact derived from real authorised data.

1. Give owners a compact **My horses** row with the horses’ photos or initials, names and profile links. For large collections keep the full list one action away.
2. Put **Needs attention** before routine appointments. Show overdue care, payments due and booking decisions the user can actually make. Identify the horse or account, due date, amount where relevant and the next action. Link to the authoritative record. Remove resolved items and omit an empty panel. Keep an unavailable source distinct from a clear queue.
3. **This week** combines appointments, bookings and events chronologically. Count each commitment once. Show time, horse names or owner scope, facility or class and meaningful status. Link to Calendar.
4. **From your diary** shows recent author-only excerpts with horse, thumbnail or initial, date and activity. Keep the original privacy safeguards in UX-10 and UX-11. On narrow screens place urgent work first.

**My horses.** Use a responsive grid with one linked card per horse. The [desktop](ux/screens/HorseLane-Cards.png) and [phone](ux/screens/HorseLane-Cards-Mobile.png) references show Spirit’s landscape photo, Willow’s portrait and Chester’s missing-photo state. Keep photo and details inside the same white surface, with a fine border, rounded corners and modest shadow. At desktop widths allow roughly 430–550 px per card where space permits. Collapse to one column before text collides.

Reserve a consistent left-hand area of about 40% for the photograph. Centre the whole photo without distortion or cropping. Keep the details aligned even with a narrow portrait. For a missing photo show a pale, neutral camera tile labelled **No photo yet**. On the right show the stable name, known colour, sex and age, permitted location and **View profile** with an arrow. The whole card is one focusable link with the horse’s name. Keep editing on the profile. A private location or missing fact must leave no empty separator.


## 4. Screen requirements

### UX-10 · A horse of your own

**Owner’s question.** “What have we got coming up, and where do I put today’s ride?”

- An owner with several horses sees the shared photo-card collection, with each horse’s stable name and actual authorised location. Do not assume livery from residence. With none, offer **Add your first horse** where permitted and retain bookings and history.
- On detail, show the animal first. Use one **Add diary entry** action with this horse selected, plus **Health & care**. Retain the existing access to profile editing, location, sharing, yard arrangements, documents and other permitted sections below the summary. No editing in the collection.
- **Coming up** shows the next few authorised commitments in chronological order with an obvious link to the full calendar. Include times, event class or facility and status where useful. Suppress duplicate presentations of the same lesson, appointment or reservation block. A due date and a booked appointment mean different things.
- Show the latest entry only for the diary’s author in their personal context, subject to D4. Offer a direct reading link. A result links to its private detail. If no entry exists, invite the owner to write one. With no results, omit the result strip.
- A yard manager viewing the same horse sees care responsibility, placement and operational facts within scope. They never inherit the owner’s diary, including by being an administrator, co-owner, sharer or new keeper.

**Accept when** a rider can identify the right horse, next dated commitment and writing action without opening a menu. Check with a portrait taken on a phone and with a landscape photo. Verify that changing the image never changes the banner or conceals a control. Test a horse with no picture, a private home location, a previous yard and a long registered name.

### UX-11 · Diary and writing

**Reading.** Default to all authorised horses, dates and activities in the personal collection. A horse-specific link can set a visible filter. Preserve the existing reset, oldest-first view, pagination, date range, graphs and PDF actions. Combine horse, activity and date filters by intersection. Show the matching entry count. Changing one filter preserves the others. Clearing activity leaves the horse selected. A full reset restores the permitted collection. Show newest first initially. Distinguish an empty diary from no matches. An individual entry always names its own horse. Group by authored day, order by authored time with a stable tie-breaker, and label the horse for each entry. The reading view preserves line breaks, punctuation and all paragraphs.

**Writing.** Open a dedicated page for one horse. Preselect a specific horse when arriving from its profile or a specific filter, or when there is just one eligible horse. From **All horses** with multiple choices, require an explicit selection. Never default to the first horse. Editing uses the saved association, regardless of the last filter. Follow the existing rules on whether reassignment is allowed. Default date and time to local now, retain deliberate changes and support backdating. Keep the existing UK date controls or direct entry with labelled formats. Preserve submitted values after error. Offer exactly **None**, **Groundwork**, **Schooling**, **Event or Show**, **Hacking**. Encourage writing with a short optional prompt below a persistent label.

**Ratings.** Condition and Behaviour are separate personal impressions. Display 1 · Awful, 10 · Perfect and the selected value in text. Require a deliberate choice for both on creation, including a deliberate 5. Provide keyboard support and a tap or numeric alternative to dragging. Editing restores the actual stored values. Never translate these observations into clinical scores.

**Saving.** Give missing fields individual errors, focus the first and preserve the story. Guard against double submission. Warn before discarding a changed draft. On success show the saved horse and authored date and a way to read the entry. A backdated entry stays in its correct place. If filters exclude it, explain and offer **View saved entry**. Graphs show individual observations for one horse, with an accessible data equivalent. Export covers the selected records across pages under the existing M6.5 rules.

**Accept when** two same-day entries remain distinct, editing does not duplicate an entry and a failed submission loses no text. Verify the view with an owner who has multiple horses. Use a second user to check privacy.

### UX-12 · Today at the yard

**Manager’s question.** “Who’s due in, what needs my decision and which horses are involved?”

- Show the organisation, scope and date, then the next time-sensitive decision and today’s agenda. Use the yard’s own authorised photo once. Keep the date, location switch and outstanding work visible in a compact version for busy staff.
- Use named rows such as **09:30 · Farrier visit · Bramble, Nell and Jasper**. One visit can involve several horses. The detail shows the responsible party, provider where permitted and an outcome per horse. Completing Bramble never completes Nell or Jasper. Booking a visit never fulfils a care requirement.
- Highlight overdue and due-soon care according to existing rules. Distinguish **Owner arranging** from **Yard arranging**. With no actionable work, say precisely “No requests awaiting approval” rather than implying every yard task is complete.
- Keep **Horses** inclusive. Show every permitted resident by default, including non-paying residents and horses without a package. Search or filter by permitted location and package. Clear search without silently changing unrelated filters.
- Preserve existing calendar, rota, customers, permissions and organisation switching. A combined club and livery operation must still see its relevant work. Never infer a staff member’s full powers from a dashboard link.

**Accept when** a manager can list the three horses for the farrier, identify Mia’s deadline and tell which location is affected. Test a single-location yard, multiple locations, restricted staff and a quiet day.

### UX-13 · A booking decision

From the outstanding list, **Review request** opens a dedicated detail. Include customer, site, facility, booked interval, agreed fee and precise hold expiry with absolute date and time. In the current example a 16:00 hire needs a decision by 12:00. Neither hour may be mistaken for the other.

| State | Customer or manager sees | Allowed next step |
|---|---|---|
| Available | Start, duration, total and relevant restrictions | Choose and review |
| Selected | “No reservation yet” | Change time or continue the existing verification flow |
| Awaiting approval | Hold deadline and expected next step | Authorised manager reviews, customer sees pending state |
| Confirmed | Booking reference, date and facility | View or manage within policy |
| Declined | Decision and available next action | Choose another time or contact the venue where appropriate |
| Expired | “The hold expired at 12:00. Check availability again.” | Refresh availability. No stale approval |
| Cancelled | Cancellation status, date and any applicable next action | View permitted history |

Explain organisation-wide recognition before approving a first-time customer. Show an explicit decision for this booking. Decline releases its hold and does not ban the person. Preserve **None**, **First Time Customers** and **All Bookings** policies. Check current authority, ban, availability, hold and terms on the server. A concurrent approval or expiry must show the new state without duplicating the action. Keep financial status separate. Never suggest a charge or refund has occurred without a verified financial record.

**Accept when** the approved hour appears once in the calendar, a declined hour ceases to be held and a second operator cannot act on stale data. The offline study simulates only the first two outcomes.

### UX-14 · Riding club and membership

**Secretary’s question.** “Who’s coming on Sunday, and who still needs an answer?”

- Offer a club overview with the next event, outstanding applications or entries and clear links to Members, Teams, Calendar and Events where applicable. A premises-free club should have no empty paddock, facility or yard panels.
- Keep members in a searchable list with useful name, membership type, status and renewal information. Preserve expiry and former-member history. Follow the current record to **Edit member** rather than editing the row.
- On enrolment, reuse the existing contact controls for email and confirmation, mobile, other phone, address and postcode. On edit, show the authorised current contact values. Offer email confirmation when required by the approved change flow. Clearly label the organisation’s contact email separately from login identity. Respect established required fields, validation, sharing and permissions.
- A repeated email never silently links records or rewrites the global account. Reuse existing verified association and guardian workflows. For a junior, make the represented rider and responsible contact distinct. Avoid exposing personal details on event-day lists.
- Show the actual venue even when the riding club has no base. For hired venues, state booking confirmation separately from published event status. Keep private notes and contact fields out of public views.

**Accept when** a secretary can find a member, inspect dates and reach contact details without a duplicate person record or fictional venue. The mock-up’s member list is visual only. Test contact editing in the application.

### UX-15 · Winter Show and running order

Make event detail feel like a show programme. Lead with the event name, date, venue and first class. Show changes or cancellation before photography. Retain editing, communication and entry administration in the real record.

- Show start, class, ring where relevant, confirmed count, active holds, capacity and exact fee. A simple total must explain what it counts. If there is no fixed time, say **Time to follow**. Never infer an individual start from the class start.
- Class links open the corresponding running order with its filter visible. **Clear filter** returns all classes. Keep the rider, handler, horse, responsible booker and payer distinct. Permit one rider to enter several classes and keep class-specific information together.
- **Entries** includes pending requests, with their deadlines. Only confirmed starts appear in the example running order. Clearly separate attendance and results. Detect duplicate running positions through existing validation. Keep manual editing, corrections, print and CSV behind appropriate access.
- On mobile prioritise start, rider and horse. Keep the class visible when several classes are shown. On paper repeat event, date, ring, class or filter and column headers as needed. Mark the staff copy private. Public display uses the explicit publication and eligibility rules, excluding protected participants and private contact details.
- Give clinics, instructor rosters and private lessons the same compact schedule language. An instructor sees only permitted assignments. Show single-session and recurring changes with their distinct scope. Do not count a booked lesson and its generated arena block twice.

**Accept when** a steward can find Spirit at 10:20 in 70 cm jumping, distinguish the 10:00 class start and explain why Nina’s pending entry has no start time. Check the printout with the filter applied.

### UX-16 · A result worth keeping

Render a private acknowledgement when the authorised result is available. **Spirit & Stu · 2nd place · 70 cm jumping** is the focal point. The position also appears in accessible text alongside event, class and date. A restrained paper border, engraved landscape and ribbon carry the visual interest.

Use the recorded placing exactly, including equal placings. Never invent an ordinal from list position, calculate a score or display a prize for an unfinished event. For completed without placing, withdrawn, did not start, eliminated or retired, show the actual neutral outcome. Corrections update the displayed result. Do not assume a standard rosette colour across events. No sharing button, download of a certificate or public release is implied.

**Accept when** the placing is understandable without colour or artwork, and an unplaced result remains accurate and dignified.

### UX-17 · Public arena hire

Lead with the facility, location, duration, price and capacity. A visitor sees only published facilities, available periods and explicitly public events. The person hiring a facility is responsible for one reservation. Maximum horse numbers describe capacity. Do not sell four separate places for a four-horse arena.

Keep guest booking prominent. Selecting a time updates the total and end time before review. Retain selection when changing details. The review must show who supplies the facility, the location, full interval, total and terms, visitor policy and whether a place is held. An account or horse profile is unnecessary for permitted guest hire.

Continue through the existing verified guest or signed-in workflow. Recheck availability, price and policy on submission. Preserve contact and choice safely on validation failure. For a lost slot, say “That hour has just been booked. Choose another start time.” Return to the correct facility and date. Support consecutive periods where offered. Hide all private booking names, staff notes, bans and other customers’ contact details.

**Accept when** a visitor can explain the price and the difference between selection, request and confirmation. At Greenbank, 11:00–12:00 costs £24.00 in total. Reviewing alone reserves nothing.


### UX-18 · Personal care and calendar

**Health & care.** Group authorised records by urgency. Put overdue requirements first, then due soon and booked work, then recent completions. Distinguish each status in text. Show the horse, care type, due date, appointment time if present and an appropriate link. Use existing due windows and completion rules. A booked visit can still have outstanding care. Show one requirement once in its most useful group, retaining its booking details. Keep completion history accessible after it leaves the summary.

For example, Chester’s dental check is overdue, Willow has a vaccination booked and Spirit has a farrier visit tomorrow. Filtering to Willow removes Chester’s and Spirit’s items. One farrier appointment covering three horses appears once in the agenda. Completion remains per horse. Recording two trims leaves the third outstanding. Preserve the separate care diary and authorised-carer rules.

**Calendar.** Show one chronological agenda for the selected date range, with linked appointments, hires and club events. Retain existing date navigation and other supported calendar views. Deduplicate by the authoritative occurrence, including shared bookings. List the permitted horses together. A horse-specific filter includes shared items involving that horse. Owner-only items remain in the combined view. Distinguish reminders and due dates from confirmed bookings.

### UX-19 · Personal bookings, events and account settings

**Bookings.** Keep the facility, venue, date, start and end, status, charge and payment state together. Support one horse, multiple horses and bookings with no assigned horse where the existing workflow permits. Label an undecided mount **Horse to be decided** and a genuinely personal commitment **Owner only**. A shared hire appears once under All horses and once when either participant is selected. Show the full booking and its single charge. Never multiply the fee by the number of visible horses. Preserve all permitted booking actions and payment routes.

**Events & results.** Separate upcoming entries and club dates from past results. Label horse, rider, class, venue, status and start time where relevant. An AGM belongs to the owner. A placing belongs to its actual entry. Apply the horse filter to both sections. For the private result view follow UX-16. A filtered empty section offers a route back to all horses.

**Account settings.** Use the cottage scene. Keep identity and account actions independent of horse selection. A linked horse summary may lead to My horses. Preserve existing account, sign-in, contact and privacy controls. The offline example deliberately disables real account changes.


## 5. Words and feedback

### UX-20 · Make the language sound natural

Use [Terminology.md](Terminology.md) as the shared writing standard. It applies across the personal, yard, riding club, venue, public and administration interfaces. The examples below illustrate specific interactions. The functional rules determine the meaning of each state.

| Situation | Suggested copy | Behaviour |
|---|---|---|
| A care category has already been chosen | **Update form** or **Continue with farrier care** | Keep the selected category visible. If the form updates automatically, remove the redundant button and announce the change. |
| Visit recorded for only some horses | “Bramble’s care is recorded. Nell and Jasper are still outstanding.” | Show remaining horses. Retain the single authoritative completion control and required evidence. |
| Empty diary | “Your first page is waiting.” · **Add diary entry** | Offer only when authorised. |
| Filter gives no matches | “No hacking entries in this date range.” · **Clear filters** | Distinguish a filter from an empty diary. |
| No upcoming bookings | “No bookings for today.” | Preserve date navigation and only offer booking creation where allowed. |
| Successful edit | “Olivia Banks’s contact details have been updated.” | Return to the correct member. Show only after success. |
| Error during save | “We couldn’t confirm the save. Check the record before trying again.” | Preserve the draft safely. Recheck before an uncertain retry. |
| View-only history | “This membership ended on 30 Nov 2026.” | Explain why edit actions are absent. Offer permitted history. |
| Restricted access | “You don’t have access to this page.” | Provide a safe return link. Never reveal the restricted name or a purchase prompt. |

Use British English, sentence case, ordinary equestrian terms and explicit verbs. Use exact GBP amounts, 24-hour times and unambiguous dates. Pair relative phrases with an absolute date when the action may be revisited or expires. Use the configured organisation or user time zone as appropriate. Distinguish clock changes and ambiguous times through existing validation.

### UX-21 · Interaction and recovery

- Keep confirmations for meaningful effects. If the review already states all consequences, test whether a second click adds value. Keep cancel, decline, ban and delete as distinct actions. Do not change the existing secure, immediate sign-out flow.
- Loading must not briefly announce an empty list. Mark the relevant region busy, preserve layout and announce completion. For slow submissions disable repeat activation and show progress. Re-enable safely on a recoverable failure.
- Bind errors to fields, give a summary and move focus appropriately. Show a clear success state at the destination. Use brief toasts only for minor changes with persistent visible evidence. Avoid automatic dismissal for decisions or errors.
- Confirm leaving changed forms. Keep valid values after errors. Handle stale saves with a clear explanation and a safe way to compare or reload. Never store private drafts in local browser storage. On expiry, protect private data, explain the session has ended and return to sign-in.
- Keep permission, scope and ownership checks on every read and write. Render permitted historical names from snapshots only. Do not expose disallowed details through inferred counts, images, previews, alternative text, exports, URLs or keyboard-accessible hidden elements.
- For a weak signal, distinguish delayed, failed and uncertain writes. Never show success before confirmation. No new offline synchronisation is assumed.

### UX-22 · Application-wide terminology review

**UX.2 outcome.** A person can tell what a label means, what will happen when they act and what remains outstanding afterwards. Review all existing user-facing surfaces, including earlier milestones. Carry the same standard into subsequent development.

| Review area | Include |
|---|---|
| Shared interface and accounts | Sign-in, onboarding, account settings, role and location choices, navigation, headings, breadcrumbs, search and filters |
| Personal and business workflows | Horse records, sharing, diary, care, calendar, yard work, livery, facilities, bookings, membership, shows, classes, entries, running orders, results and finance |
| Public, guest and administration journeys | Availability, verification, consent, decisions, access restrictions, configuration and administrative actions |
| Controls and feedback | Buttons, field labels, dropdown options, help, tooltips, accessible names, status announcements, validation, errors, confirmations, notifications, loading and empty states |
| Communications and outputs | Email subjects and bodies, reminders, reports, printouts, PDFs and human-readable export headings |

1. Inventory the actual templates, shared components, message sources and generated outputs. Walk the rendered journeys as each relevant role. Include failed, empty, pending, expired, cancelled and restricted cases.
2. Compare the words to the underlying state and permissions. Identify technical language, conflicting names, ambiguous actors, misleading promises and undefined counts. Check whether a single shared phrase fits every use.
3. Record representative issues and decisions using the table below. Group repeated occurrences by their shared source. Escalate meaning or policy questions separately. Prioritise mistakes involving the wrong horse, access, payment, booking commitments and care completion.
4. Apply agreed wording at the shared source where appropriate. Preserve context-specific wording where different roles or outcomes need it. Update affected expectations and tests. Keep internal identifiers, stored data and machine-readable contracts unchanged.
5. Compare the rendered result on desktop and phone, including enlarged text and assistive labels. Follow a decision through the screen, email and printed output. Check singular and plural forms, times, deadlines and amounts. Document coverage, outstanding ambiguities and untested outputs.

| Area / role / state | Current words | Revised words and reason | Shared source or screen | Check / outcome |
|---|---|---|---|---|
| Example · guest booking awaiting review | Book now | Request booking — the yard must approve it | Booking review and acknowledgement | Verify the page and email both say awaiting approval |

**Completion evidence.** Include a short coverage summary by portal and output type, consequential before-and-after examples, any remaining decisions and the results of U19–U22. Update the terminology guide when a new convention is agreed. A mockup or a text search alone cannot establish that the live application has passed this review.

## 6. UAT and implementation

### UX-30 · Small, repeatable human tests

Use fictitious data. Let the tester start without pointing to the right button. Ask them to describe the state before they commit. Record the first click, wrong turns, time to the answer, any help and their exact words. End by asking “What felt like your own horse, yard or club?” and “What would get in the way on a wet Tuesday morning?”

| ID | Task | Evidence of success |
|---|---|---|
| U01 | From Spirit, find the next farrier appointment. | Identifies 22 Dec, 09:30 and understands it is booked, with care still due. |
| U02 | Write a backdated hacking entry. Leave a rating untouched, recover, edit and filter. | Keeps text, records intentional scores, creates one entry, finds it in the right place. |
| U03 | Find today’s yard farrier visit, then decide Mia’s request. | Names the three horses. Distinguishes noon expiry from 16:00 hire and recognition across sites. |
| U04 | Reset and decline the request. | Sees the release and understands Mia can request another visit. |
| U05 | Use the show programme to find Spirit’s start and print the class. | Finds 10:20, three confirmed starts, no pending entry in the running order. |
| U06 | Find the earlier Autumn Show result. | Reads 2nd place and knows the view is private. |
| U07 | Price an hour at Greenbank as a guest and change the time. | States £24.00 total, knows approval is required and no time is held yet. |
| U08 | In the real app, switch between an owner, a yard role and a former relationship. | No personal diary or unauthorised image appears. Scope, historical access and permitted actions remain accurate. |
| U09 | In the real app, edit a club contact, verify a junior’s representation and try a repeated email. | No silent account association, unauthorised update or duplicated contact workflow. |
| U10 | In the real app, work with no photo, a long name, no data, an expired hold and a stale update. | Each state stays usable. No hidden scope, lost text, false success or inaccessible controls. |
| U11 | Choose an inset photo, resize the browser from 1440 through 1199 to 390 px, then enlarge, change and remove it. | The whole photograph fits. The two panels stack at 1199 px. The meadow remains visible and an invalid file leaves the prior photo intact. |
| U12 | Compare one horse with three, then open each card on a phone. | The greeting, counts and controls adapt. Spirit, Willow and Chester open their own profile. Each photo retains its shape. |
| U13 | Select Willow and Hacking, clear activity, navigate to Care and return. | One matching hack initially. Clearing activity shows Willow’s entries. The horse choice persists. |
| U14 | Start an entry with All horses and leave Horse blank. Then save for Chester and reopen it. | Validation preserves the draft. The entry appears under Chester alone. A profile shortcut preselects its horse. |
| U15 | Compare the shared arena hire, undecided booking and AGM in the combined and filtered lists. | One charge per booking. Shared hire appears under each participant. Owner-only records remain accessible. |
| U16 | Review the dental, vaccination and farrier examples. In the application, complete care for two of three horses. | A booking alone never clears care. The remaining horse stays outstanding. Home reflects the real state. |
| U17 | Cycle all four seasons on every page. In the application verify 1 Mar, 1 Jun, 1 Sep and 1 Dec, missing images and slow loads. | Correct asset only, legible titles, stable controls, no change to horse data or photos. |
| U18 | In the application test zero, one, two, four and five eligible horses, including duplicate names and revoked access. | Correct chooser and empty states. No cross-account data, stale actions or silently reassigned drafts. |
| U19 | Ask an owner and yard manager to explain a booking request, approval and payment. | Each identifies who acts next, the hold deadline if any and whether money is still due. Page and acknowledgement agree. |
| U20 | Ask a groom to identify which horses still need care after a shared visit. | The wording distinguishes booked from completed and identifies each outstanding horse within access scope. |
| U21 | Follow a club entry from application to running order, result and printed output. | The secretary can distinguish pending and confirmed entries, class and individual times, rider, payer and placing. |
| U22 | Review a failed save, an empty filtered list and a restricted page with keyboard and screen reader. | Labels and messages identify the action, safe recovery and permitted subject. No private details leak. Text reflows at 320 px and 200% zoom. |

**Starter review.** Run U01, U03 and U05 first. These cover personal, yard and club use. Extend to the remaining tasks once the visual direction is agreed. Compare with today’s implementation using the same data. A new layout that increases wrong turns needs revision even if it looks better.

**Observation template**

| Build / device / width | Role and task | First action / delay | What happened and what the tester said | Severity | Decision / retest |
|---|---|---|---|---|---|
| | | | | | |

Treat incorrect state, unintended disclosure, wrong-record actions or lost work as blockers. Prioritise anything preventing completion without help next. Record purely cosmetic preferences separately.

### UX-31 · Accessibility and field checks

1. Aim for WCAG 2.2 AA. Verify contrast on actual states, including focus, error, disabled context and text over photographs. Target 4.5:1 for normal text and 3:1 for qualifying large text and meaningful graphical boundaries. Status always has a word or number and an additional cue. Check greyscale and common colour-vision simulations.
2. Prefer 44 × 44 CSS px for practical touch targets. Test one-handed use on a phone outdoors, with glare and reduced dexterity. Never require hover, swipes or accurate dragging alone.
3. Run keyboard-only paths for the drawer, filters, sliders, confirmation, cancel and return. Check visible focus on both header and content. Use screen-reader tests for headings, landmarks, error association, status changes, prices, rosters and diary chart alternatives.
4. Check 320, 390, 768, 992, 1280 and 1440 CSS px, landscape, 200% native zoom and enlarged text. Inspect browser back, refresh and focus restoration. Check Windows desktop, Android Chrome and iOS Safari on available devices. Respect reduced motion and avoid parallax.
5. Test slow images, failed images and no script on the server-rendered application. A photograph must never block the next action. Measure representative page weight and interaction time against the current build. Keep secondary imagery off the critical path.

### UX-32 · Delivery sequence

The milestone workstreams below use dotted numbers. UX-01 to UX-32 are specification references.

| Workstream | Work | Evidence |
|---|---|---|
| UX.1 · Shared design system | Review D1–D6, shared navigation, type, colour and components. Include empty, restricted, long-name and error states. | Compare the reference with real pages on desktop and phone. |
| UX.2 · Terminology and plain English | Review all portals and outputs under UX-22 and [Terminology.md](Terminology.md) before applying the portal layouts. | Record coverage, decisions, unresolved issues and U19–U22. |
| UX.3 · Personal portal | Implement the agreed seasonal, single-horse and multi-horse patterns across the nine pages. Reuse existing diary, care, photo, graph and PDF services. | U01, U02, U06, U08 and U11–U18. Verify existing actions remain available. |
| UX.4 · Livery yards | Review yard agenda, care responsibilities, locations, booking decisions and mixed-business roles. | U03, U04, U08 and U20. |
| UX.5 · Riding clubs and events | Review membership, shows, competitions, running orders, results and print layouts. | U05, U06, U09 and U21. |
| UX.6 · Public bookings and venues | Review facility availability, guest hire, verification, charges and approval wording. | U07, U10 and U19. |
| UX.7 · Responsive layouts, accessibility and usability | Repeat cross-portal checks after integration. Include errors, keyboard use, real devices, print and human review. | UX-31, U22 and regression results. Record untested cases. |

Apply accessibility and language checks throughout. UX.7 brings the results together and verifies complete journeys.

**Engineering boundary.** Inspect the current branch and its instructions before implementation. Reuse services, server-rendered partials, Bootstrap assets and permission checks. Map each displayed fact to an existing authorised source. Flag gaps such as unavailable cover photographs or cross-module summaries before proposing a data change. Never implement a second source of availability or a second diary. The separately maintained marketing site is outside this review.

**Out of scope for this visual pass.** Photo galleries, social posting, anniversary reminders, WhatsApp delivery, new notification types, additional subscription tiers, automated scoring, payments, public certificates, new roles, storage infrastructure and offline operation. Keep those ideas in the appropriate backlog. No artificial restriction on maintaining existing functionality is intended.

**Verification boundary.** The supplied walkthrough is a disposable interface model. See the handover README for the review coverage. It cannot establish production performance, privacy, actual appointment completion, concurrency, verified guest identity, native-device accessibility or owner acceptance.


## Current application-wide owner rule — F72

Use plain English across all HorseLane portals: concise, familiar equestrian and everyday business terms, without corporate language, database terminology or unnecessary technical explanations. Apply this now to every new or modified screen. The comprehensive review of existing wording remains in the UX milestone; this instruction does not approve the other proposed redesign choices in this document.

Class means an individual competition within a show. Session means a facility booking or a period of instructor-led tuition, including clinics/private lessons. Use the right term consistently in page titles, headings, buttons, breadcrumbs, notifications and validation. Competition editing follows Organisation → Shows → Show name → Edit Class. See UI_Design.md F72 for the binding shared validation and populated-class timetable rules.
## M7.5 implementation disposition (F73)

The handover is approved for visual implementation following accepted M7 main CI. See M7_5_REVIEW.md for actual coverage, delegated choices D1–D6, verification and unexecuted manual tasks. The live data remains authoritative: illustrative Spirit/Greenbank/Mia dates, prices, participants, results and counts are not seed requirements. U01–U22 must be exercised using equivalent existing demonstration records; no fictitious start time, award or financial state is manufactured to resemble a screenshot.

The accepted model has no horse association for ordinary facility hire. Those bookings remain account commitments; horse-filtered calendars do not invent participant links. A public venue/event without an approved cover-photo field uses the text-only design and existing organisation logo. Neither exception authorises new data models, photo infrastructure, finance or business policy. Human explanation tasks U19–U22, native zoom, screen readers and real-device review remain owner/QA tasks until actually executed.


### Owner visual refinements — 22 December 2026

Banner text containers must be transparent, without a solid or translucent panel, border or panel padding. Use a subtle gradient across the original image for readable headings and supporting text; keep the image visible and retain contrast with winter snow and other bright scenery. Keep the solid forest fallback only for the banner itself when artwork is unavailable. Buttons retain their accessible surfaces. Preserve the supplied seasonal files unchanged; use shared CSS cover sizing and focal positioning rather than editing or replacing artwork.

Dashboard/Home banners use the same baseline height as ordinary page banners at each breakpoint. Allow content to grow, retain whole horse portraits, and never clip longer headings to force a fixed height. No page-specific sizing overrides.

Collapsed sidebar sections have compact separation (8 px between groups) and summaries with a minimum 44 px click/touch target. Remove compounded group and heading margins; retain subtle grouping, visible keyboard focus and automatic disclosure of the active section. Apply centrally across portal layouts.

## Second-pass owner approval — 22 December 2026

HorseLane-UX-Pass-2.md, the interactive HorseLane-Horse-Edit.html and its four supplied screenshots govern this iteration's visual details. References are extracted outside the repository and are not runtime assets. Implement all five account themes, the diary writer/editor and comprehensive horse editor, retaining accepted functional specifications and every first-pass refinement.

- Default to Oak & Gold; expose Original, Meadow, Saddle and Pine as labelled preview tiles in Account settings. Theme keys are private account settings, saved server-side through the normal protected POST flow and read on each authenticated request. A different portal/device for the same account receives the saved preference; another account does not. Unknown/absent keys fall back safely. Use one central semantic palette stylesheet across application surfaces, without browser-local persistence or mockup review controls.
- Match the approved diary date panel, photo/activity choices, ruled writing area and two independent continuous 1–10 sliders. Preserve all current activities, intentional default-5 selection, keyboard/touch/numeric alternatives, backdating, validation/draft recovery and private historical export. Edited entries keep their horse and stored timezone; new entries use the UK civil date. The horse photo is shown only where existing image permissions allow it.
- Match the About [name] / photograph two-column horse editor and mobile stack. Use a shared **shallow editor banner** (about 138px minimum, 150px on small phones), distinct from the unchanged common 220/200px dashboard/list banner baseline. Both grow for long content. Keep text containers transparent. Retain full date-of-birth precision as well as the existing estimated/known year, Unknown sex, controlled colour options, all passport/care/responsibility/notes/provider fields and current image limits. These authoritative extras may extend the illustrative screen. Open an invalid optional section automatically. Saving remains atomic; no profile editor changes placement, ownership or authorisation.
- Home with one horse has no redundant horizontal horse strip. Multi-horse Home strips use names without initial-letter circles. The profile dropdown has no extra search box. Preserve the other account-size-specific chooser conventions.

Compare the real rendered desktop/mobile screens with the supplied screenshots, not just the component reference. Verify all palettes, account isolation/persistence, long names, one/many horses, missing/portrait/landscape photos, cancel/save, errors, denied access, keyboard/emulated touch and enlarged text. Record actual results in M7_5_REVIEW.md. Owner visual acceptance, real-device/assistive-technology checks and launch/privacy gates remain open. No deployment or subsequent milestone.

## M7.5C — approved shared filters, records and terminology

The owner authorises the complete scoped handover in HorseLane-M7.5C.zip: Codex-prompt.md and Design-notes.md were read in full; the interactive Calendar/Customers/Bookings prototype and both screenshots were inspected. Source references remain temporary/untracked, outside application runtime. Reuse the five saved account themes, Lora, real seasonal assets, PHP/Bootstrap components and authorised services; do not import the reduced demo shell, fixed dates, fake transactions or demonstration controls.

Implement first on my.care.calendar, app.livery.customers and app.bookings.list, and apply their shared partials to equivalent existing variants. UI_Design.md's M7.5C section establishes filter draft/apply/reset behaviour, one-source responsive records, exact permission-bounded collection counts, statuses/empty states and compact 144/116px collection headers. Calendar retains all existing views/filters and actions while giving the week/day agenda priority. Customers distinguish duplicate names using authorised contacts/horses/locations; a personal account is optional. Bookings retain protected decisions, historical prices and reservation rules; pending requests appear in one list.

Keep dashboards/navigation for M7.5D, editors for E, public entry flows for F, onboarding for G and final native-device/accessibility/end-to-end verification for H. Yard jobs/handover remain later proposals. Infrastructure, hosting, relocation, LAN and marketing are outside this task. See M7_5C_REVIEW.md for rollout inventory, actual tests, six-P3 disposition and the new candidate audit compared with M7.5B. Neither baseline promotion nor the next workstream is automatic.


## M7.5D — approved active handover and boundary

C is owner-accepted as a continuing basis, not a promoted screenshot baseline. D uses HorseLane-M7.5D.zip (Codex-prompt.md, Design-notes.md, three interactive HTML references and six screenshots). All nine states are presentation over real work: new/established/staff yard; new/established club and show organiser; new/established venue and day planner. Mixed activities and scoped access remain combined, not new exclusive organisation/user types. Apply the carried C refinements centrally.

Mock toolbar, role switches, reset behaviour, fictional transactions, jobs/handover and approval shortcuts are not production features. Existing PHP/MariaDB/Bootstrap services, dates, artwork, consent, history and authority remain authoritative. Reliable first actions belong to D; comprehensive onboarding remains G, Yard Jobs/Handover M9, editors E and public journeys F. The M6 exclusive-facility reservation model remains intact; omit unsupported place/hour totals, new finance, judge allocation and steward sheets. See M7_5D_REVIEW.md for actual verification and candidate comparison. No infrastructure work, baseline promotion, main merge, deployment or E is authorised.


## Coordinated E–G implementation authority — F78

The owner accepts D as a continuing basis and authorises E, F and G together; earlier separate stage holds are historical. Reuse approved A–D and personal-editor patterns across business forms, public discovery/selection/verification/review/management and optional record-derived Getting started. Current functional/security specifications prevail. UI_Design.md F78 records the permanent interaction rules. Internal E/F/G commits do not require separate owner approval.

One consolidated changed-surface catalogue/UAT/report is required, prioritising complete usable journeys over exhaustive screenshots. Preserve old packages and clearly identify focused coverage and unchanged prior evidence; do not call omitted screens removed or silently reuse old images as new verification. Carry five D findings and native-device/accessibility/security/privacy/launch checks forward without automatic closure. No Avondale replacement, infrastructure work, marketing changes, baseline promotion, main merge/deployment or M8. See M7_5_EFG_REVIEW.md.

## Shared application frame and filtering — M7.5 owner refinement

These rules supersede earlier page-level width limits and expanded multi-field filter layouts.

- Centre the complete application frame (header, sidebar, workspace and footer) within **1600 CSS pixels**; use all available viewport width below that limit. Use a subtle theme-derived background outside the frame. Align page content and banners through one shared workspace gutter. Narrow forms constrain their own contents, never the page banner. Calendars and dense tables may use the entire workspace, with scrolling confined to the component. Keep sticky navigation aligned to the actual header/footer and retain mobile offcanvas navigation; do not conceal layout overflow.
- Use the shared compact **Filters** disclosure/dialog for multi-field collections, initially collapsed. Keep common horse/location selectors and search visible where useful. Keep a single-field filter directly visible. Size selectors to their contents within responsive limits rather than stretching them across the page.
- Provide **Apply filters** and **Clear filters** inside the panel. A valid application closes it; invalid values retain accessible feedback. Show the active criterion count on the button and a visible **Clear filters** action outside when criteria are active. Cancel/Escape discards unsubmitted panel changes. Retain the native disclosure and GET submission without JavaScript.
- With no explicit criteria, collections show **all permitted records**, without silently inheriting a horse from a previously visited profile. Explicit horse shortcuts remain valid. Calendar display periods and diary graph horse/reading order remain view context rather than hidden record restrictions.
- Preserve existing search behaviour: **Clear filters** clears filter criteria while retaining the separately visible search text and the current organisation/section. Clearing search restores results subject to any remaining explicit filters; **Reset view** restores the collection defaults. Never remove server-enforced tenant, horse or staff-location restrictions. Dedicated Shows navigation retains its competition scope when cleared.
- Implement these rules centrally through the application frame CSS and shared collection-filter component, including care, documents, calendars, diary, bookings and events; do not add page-specific width or disclosure workarounds.

### Permanent record-list navigation and sizing — M7.5 owner refinement

Apply the permanent tables/record-lists convention in UI_Design.md across all implemented portals and future shared components. It supersedes earlier mock-ups that show redundant Action columns or View/Edit buttons beside a meaningful record identifier.

Use native identifying links, with authorised editing available on details or the existing editor as the primary destination. Keep related horse/customer/facility links independent. Genuine operations retain their safeguards and belong on details where suitable; no new deletion is authorised. Never stretch a link across a row/card containing independent links or controls.

Use content-aware widths with generous identity/email/description space and compact short statuses/numbers. Mobile record cards share the same permitted data, use readable long values, and do not require an action slot. The shared desktop search input should normally be approximately 320–420px where space permits, with responsive container sizing, keyboard focus and no-script GET submission. Preserve valid filter/pagination/return context. Verification must cover duplicate and long values, multiple horse links, restricted accounts, operational controls and keyboard navigation.


### Permanent sidebar navigation — owner correction

Follow [SIDEBAR_NAVIGATION.md](SIDEBAR_NAVIGATION.md) across shared navigation and future milestones. Its independent disclosures, activity-aware fresh-login defaults, scoped session choices, stable current-route identities, non-directional leaf ornaments and natural desktop/mobile scrolling supersede conflicting earlier sidebar mock-ups. Keep existing permissions/destinations/personal navigation/context/width/themes, no-script access and drawer/keyboard/focus/forced-colour behaviour. Enumerate all headings in regression checks so future and single-link sections automatically inherit the convention; retain default, expanded, nested-active and mobile audit scenarios.

## Permanent UX preservation — owner instruction

These requirements apply to all subsequent development. They supersede conflicting illustrative mock-ups, not accepted functionality. Omission from a new mock-up/prompt is not removal authority; record intentional owner-approved changes in DECISIONS.md and the versioned presentation inventory.

- Preserve HorseLane marks, approved typography, Oak & Gold and every supported saved account theme, preference persistence, seasonal selection/artwork, the centred 1600px application frame, shared gutters/cards/spacing and responsive desktop/mobile layouts.
- Keep approved page-specific seasonal heroes and horse photographs or intentional placeholders. Use existing seasonal components/art. Place authorised primary Add/Edit actions in their applicable header/hero, once. Never replace a hero with a plain heading during unrelated work.
- Follow SIDEBAR_NAVIGATION.md: independent section disclosures; activity/account-aware defaults (Overview and Livery Management for yards); scoped session state; non-directional leaf ornaments; arrows only on expandable controls; correct active destination; reachable permitted links, natural desktop document flow and accessible mobile drawers. Horses is active on list/detail/editor routes, never Dashboard.
- Preserve identifying and related native hyperlinks, content-aware columns, responsive record cards and keyboard access. Omit redundant View/Open/Edit columns; keep genuine protected operations.
- Reuse M7.5C shared collection filters: usable primary search, collapsed secondary criteria, active indicators/removal, clear/reset, counts/sorting where supported, responsive and native GET/no-script operation. Avoid repeating filter context already clear in a visible primary selector. Preserve all existing supported criteria and permission bounds.
- Group related record actions in matching cards (heading/background/borders/padding/button heights/gaps/alignment/style). Place primary Edit in the hero. Keep actions in one horizontal desktop row when space allows, with natural wrapping/touch targets on smaller screens; avoid forced breaks, scattered buttons and duplicated context.
- Horse lists use seasonal horse landscape art, Horses heading, organisation context/switching and authorised Add horse in the hero. Retain horse search and move supported location/current-package criteria into shared Filters. Keep responsive cards, independent customer/location/package links, original photos and explicit no-photo placeholders. Do not change demonstration records to mask image problems; distinguish absent photos, failed requests, lazy loading/capture timing and access denial.
- Horse detail uses seasonal art, individual photo/fallback, horse-name heading, relevant context and authorised Edit horse in the hero. Retain all information/related links and personal profile functions. Business Health & care retains Care history, Record care, Arrange appointment and Documents under existing permissions. Matching Livery management immediately follows, with task-accurate information/contacts, Move / change livery and Record departure or existing Record arrival as applicable. Arrival-request navigation stays in Livery Management, not individual business horse detail. Retain useful safety context, collapsed Livery history and owner-connection disclosures, confirmation and authorisation rules.

The machine-readable contract is tools/ux-audit/presentation-requirements.json; extend shared families and explicit exceptions using approved documentation, design references and Git history. The newest screenshot is not authority. Existing audit measurements/checks must fail for missing protected components, failed images, wrong seasons/action placement/navigation, broken responsive layouts or themes, respecting permissions/empty states. Never weaken tests or automatically promote baselines. Review equivalent pages; restore only confirmed unambiguous regressions, and report uncertain/unrelated issues separately. See UX_Audit.md.
