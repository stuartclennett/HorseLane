# HorseLane · Terminology and plain English

**Revision 1.0 · 21 December 2026 · Application-wide writing standard**

Use this guide for every new or changed user-facing phrase. [UX_Design.md](UX_Design.md) defines how to review existing wording during UX.2. The functional specifications and current permissions determine what an action does, who can perform it and which facts may be disclosed.

## 1. Start with the person doing the task

A rider should know which horse a diary entry belongs to. A yard manager should know what approving a request will do. A club secretary should be able to read the running order aloud without translating the headings.

- Name the subject, describe the current state and give the next useful action. Omit facts the person already knows unless they prevent a mistake.
- Use familiar British equestrian terms. Keep **farrier**, **livery package**, **class**, **entry**, **placing** and **running order** where they describe the task.
- Give the same action the same label across the application. Change the wording when the actor or consequence changes. A customer **requests a booking**. A manager **approves the request**.
- Preserve distinctions that affect money, responsibility, privacy, availability and animal care. Check the actual effect before changing a label.
- Write for the audience. A technical identifier may be useful to support staff. Show customers a meaningful reference they can quote.

## 2. Preferred terms by context

These are choices to make in context. Never apply the tables as global search-and-replace rules.

### Accounts, people and places

| Use | When it fits | Watch for |
|---|---|---|
| Sign in, Sign out, Account settings | Account actions | Use **sign-in** as a modifier, as in “sign-in email”. Use **email address** on forms. |
| Yard, riding club, venue | The user is working with one known business type | Keep **organisation** for genuinely shared settings, mixed businesses and decisions affecting the whole organisation. Name the affected locations. |
| Location, facility | A location is a place. A facility is something there that can be booked. | Prefer the actual name, such as **Willowbrook Farm** or **Outdoor school**. A club may have no premises. |
| Member, applicant, customer, visitor | The relationship determines the label | A pending applicant has not yet joined. A contact or booking does not imply membership or a sign-in account. |
| Owner, authorised carer, yard staff | Distinct responsibilities and access | A horse’s location does not establish ownership. Say what a person can see or change when sharing access. |
| Rider, handler, competitor, parent or guardian | Use the actual role for that entry | The person making the booking, rider and person paying may be different. Use **participant** only when the group genuinely includes several roles. |

### Personal portal and care

| Use | Meaning and example |
|---|---|
| Home, My horses, View profile | Use the stable name in context. “View Spirit’s profile” is a useful accessible name for a repeated link. Avoid **equine record** in owner navigation. |
| All horses | All horses available for this task. A shared appointment appears once. Use **Owner only** for a personal commitment and **Horse to be decided** for an unassigned booking. |
| Needs attention | An action is due. Name the horse or account, explain what is outstanding and link to the action. Avoid alarms for routine information. |
| Diary, Add diary entry | Personal writing and observations. **Condition** and **Behaviour** are the author’s ratings. Do not imply a clinical assessment. |
| Health & care, Care diary | Use **Health & care** for the overview and **Care diary** for the operational care log where provided. Keep the private Diary distinct. Never promise “Only you” on a shared record. |
| Care due, Due soon, Overdue | A care task has a due date. Use **Care schedule** or **Repeat every** when configuring future work. Use **care requirement** only where the rule itself needs explaining. |
| Booked, Completed | “Farrier booked for 22 December” describes the appointment. “Trim completed on 22 December” requires a recorded outcome for that horse. |
| Record care, Mark as completed | Use the first when opening a form and the second only when the action actually records completion. For several horses, identify which ones the action covers. |

### Bookings, clubs and competitions

| Use | Meaning and example |
|---|---|
| Booking, Bookings, Arena hire | Use the named facility when known. Replace **facility reservation** in ordinary navigation. |
| Choose a time, Review booking | Choosing a time creates no promise. If nothing is held, say “This time is still available to others.” |
| Request booking, Confirm booking | Match the button to the actual outcome. If approval is required, say who decides and what happens next. |
| Awaiting approval, Confirmed, Declined, Expired, Cancelled | Preserve distinct states. State a hold deadline only when a hold exists. A declined request does not ban a visitor. Confirmed does not mean paid. |
| Event, show, clinic, lesson | Use **event** for a mixed list and the specific type when known. A venue booking and event publication have independent states. |
| Class, ring, start time | A class is a competition within a show. A ring is where it runs. Distinguish **Class starts** from **Your start time**. Use **Time to follow** when appropriate. |
| Entry, Entries, Running order | Entries may be awaiting approval. The running order shows scheduled starts. Label counts explicitly, such as “12 confirmed entries” or “2 places held”. |
| Result, placing, score | Use the recorded outcome. Preserve equal placings, withdrawals and unplaced results. A list position is not a placing. |
| Join the club, Apply for membership, Renew membership | Choose according to the current workflow. Applying must not imply immediate acceptance. |

### Money and commitments

| Use | Meaning |
|---|---|
| Charge, amount due, payment, refund | A charge creates an amount to pay. A payment records money received. A refund returns money. Keep **transaction** for a mixed financial history where accurate. |
| Paid, Partly paid, Payment due, Overdue | Match the authoritative balance and date. A recorded payment may leave a balance. Do not promise a refund on cancellation unless confirmed. |
| Record payment, Pay £20.00 | The first records money received elsewhere. The second initiates a payment. Make the amount and recipient clear before commitment. |
| This booking, This and future bookings | State the actual scope of a recurring change. Never imply a series-wide change when only one date will change. |

## 3. Writing conventions

- Use British English and sentence case. Write **authorised**, **organisation**, **behaviour**, **cancelled** and **programme**. Keep HorseLane and people’s chosen names, business names, class titles and registered horse names intact.
- Use **My horses** for navigation and **Your booking** when speaking to the reader. Use **Save changes**, **Add horse**, **Review request** and **Cancel booking**. Use **Back** or **Keep booking** to leave a cancellation review safely.
- Keep labels visible. Tooltips can explain unfamiliar details. They must never carry the only instruction. Include the visible action in the accessible name, adding the subject when needed.
- Use “Tuesday 22 December 2026” or “22 Dec 2026” and 24-hour times such as “09:30”. Pair relative dates with an absolute date for deadlines. Use DD/MM/YYYY where direct date entry is required. Apply the configured time zone.
- Use “£20.00” for payable totals, “70 cm” for a jump height and “1 entry” or “2 entries” according to the count. Label what each number measures. Explain unfamiliar abbreviations on first use.
- Keep headings and buttons free of trailing full stops. Use complete sentences for guidance. Avoid forced humour, blame, celebratory error messages and unexplained technical codes.

## 4. Messages to reuse or adapt

| Situation | Suggested wording | Condition |
|---|---|---|
| Missing horse | Choose a horse for this diary entry. | Keep the draft and focus the field. |
| Invalid date | Enter a real date, for example 22/12/2026. | Associate the error with the input. |
| Failed sign-in | The email address or password is incorrect. | Keep the same response for either error. |
| No diary entries | You haven’t added a diary entry yet. | Offer **Add diary entry** only if permitted. |
| Filtered list | No hacking entries for Willow in this date range. | Offer **Clear filters** and preserve the distinction from an empty diary. |
| Partial completion | Spirit’s trim is recorded. Willow’s is still outstanding. | Only name horses the viewer may see. |
| Pending request | The yard will review your request. Your booking is awaiting approval. | Include a real hold expiry if applicable. |
| Confirm cancellation | Cancel the outdoor school booking on 24 December at 11:00? | Explain any charge or refund. Use **Keep booking** and **Cancel booking**. |
| Successful save | Changes saved. | Prefer a specific message when useful, such as “Willow’s diary entry saved.” Wait for confirmation. |
| Uncertain outcome | We couldn’t confirm your booking. Check Bookings before trying again. | Offer a safe way to check. Never invite a duplicate payment. |
| Restricted access | You don’t have access to this page. | Offer a safe return without revealing restricted names or details. |

Use the same status and subject in the page, confirmation, notification, email, report and PDF. Adapt detail to the audience. A public running order must omit private contact details. Keep private diary text out of email subjects and notifications.

## 5. Keeping the standard current

Review new wording alongside the feature. If a term has two plausible meanings, record the audience, actual behaviour, proposed wording and a concrete example. Resolve uncertainty with the relevant functional specification or product owner. Add the decision here so later work uses it consistently.

Keep internal PHP names, database columns, routes, translation keys, stored values, API identifiers and machine-readable export contracts stable during wording changes. Check human-readable headings separately from importable data. Preserve user-entered text, historic snapshots and approved legal wording. Flag any proposed change to meaning, permissions or workflow for separate consideration.

## Implemented shared conventions — M7.5

Use **Tuition** for the instructor business area; its stored activity code remains `instructor`. Use **Staff access** for an optional staff assignment, **Update organisation contact** for permitted current contact editing, and **the person managing the horse's record** where record-control authority must be explained. Never imply that this verifies legal ownership. Use **record shared care** and **booking contact**, preserving the actual scope and consent rules.

**Booked** is a visit on the calendar, not evidence of completed treatment. **Awaiting approval** is a decision state; show its hold expiry separately from the booked time. **Entry fee / booking charge** is an agreed amount, not proof of payment. **Confirmed** means the booking/entry is confirmed, not paid. A **class start** and an **individual start** are different; show Time to follow when no individual time is recorded. A neutral result card must not imply a placing.

Plain English applies to human-readable notices, email payloads, printouts and PDFs as well as controls. Preserve stable stored identifiers, audit events, historical snapshots and machine-readable CSV contracts. Do not rewrite user-entered names or historical record contents as a terminology cleanup. The privileged administration interface remains deferred until its independent security prerequisites are approved.


## E–G workflow wording

Use Getting started for optional guidance, Your next steps and recorded for progress backed by saved records; avoid mandatory-sounding completion percentages. Use Choose a time, Review booking and the policy-accurate Confirm booking / Request booking; a first-time policy may use Submit booking with its explanation when the outcome depends on existing approval. Guest verification and booking approval are separate. A class is still a competition; tuition and facility hire use session. Never relabel a confirmed booking as paid.
