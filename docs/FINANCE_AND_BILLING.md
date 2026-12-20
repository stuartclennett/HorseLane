# HorseLane — Finance and billing

**Status:** Detailed planning draft | **Date:** 15 December 2026

**Authority:** `HORSELANE_SPEC.md`, `UI_Design.md`, `ARCHITECTURE.md`, `IDENTITY_AND_PERMISSIONS.md`, `DATA_MODEL.md`, `DECISIONS.md` and root `AGENTS.md`. Read those before implementation. Confirmed requirements below restate agreed product behaviour; proposed workflows, fields and defaults require owner approval before dependent implementation. Open decisions are gates, not permission to invent policy. Stable filenames; Git records changes.

**Decision references:** D04, D07, D08, D09, D10, D16 (master decision register).

## 1. Confirmed scope
Level 2 operational bookkeeping: invoices, payments, income, expenditure including miscellaneous expenses, and exports for accountants/Sage. No full ledger, tax filing or direct card handling. Organisation finances, personal finances and HorseLane subscription revenue are separate authority domains. Only cash, bank transfer and online payment. Cash and bank transfer are manually recorded; verified provider confirmation may automatically record online settlement. Support expenses for owners (tack, vet, dentist, farrier), yards (fencing, hay, utilities), clubs (venue hire, rosettes, medals). A receipt is optional (proposed). Currency GBP initially, exact arithmetic, no floating point amounts.

## 2. Proposed domain records
| Entity | Behaviour |
|---|---|
| Catalogue item | Product/service, description, unit, category, active state, applicable activity/location |
| Price | Effective dated, currency, unit rate, optional package/location/agreement override |
| Supply policy | Included, allowance or separately billed; optional, compulsory or customer supplied independently |
| Recurring rule | Agreement/membership, frequency, anchor date, service periods, rate, advance/arrears |
| Charge | Source, customer, service dates, quantity, price snapshot, amount, status, dedupe key |
| Invoice/line | Customer and supplier snapshots, issue/due dates, currency, line sources, exact amounts |
| Payment/allocation | Method, payer, amount, date, reference, allocation to obligation(s) |
| Expense/other income | Description, category, date, amount, supplier if known, receipt optional, payment status |
| Financial account | Proposed bank/petty cash record; not a bank feed or full ledger |
| Allocation | Optional attribution to horse, location, event, facility, activity; split amounts reconcile |

Catalogue prices may vary by location. Example compulsory yard hay £5/bale, straw included, customer-arranged feed; policies are independent of charging. Archive used categories/items rather than remove references. Historical financial records must not change when catalogue edits occur.

## 3. Charging rules and billing
Confirmed frequencies: livery weekly/monthly; club membership annual/monthly; private facility hourly/half-hourly; venue hire per event per organiser at agreed price; ad hoc products/services and class fees. Proposed billing periods represented as local calendar ranges with explicit anchors, start/end and price snapshots. Define monthly dates such as 31st, leap years, part periods and price changes before automation. Never equate monthly with four weeks. Advance/arrears, discounts, consolidated invoices and pro-rata remain open.

Recommended initial workflow for approval: administrator selects scope and billing cut-off; preview eligible recurring rules and uninvoiced charges; show exceptions, included services, missing rates, proposed total; create drafts transactionally with unique source/period keys; review; issue immutable invoices; notify customer. Rerun finds existing charges/drafts rather than duplicate. Do not enable unattended issuance until approved. Draft can be amended under permission; issued invoice correction uses explicit adjustment/credit process, not overwrite. VAT support and delegated reasonable rounding are confirmed; actual tax treatment, exact examples/boundaries and invoice numbering must be settled before production issuance (see §9). Maintain references to superseded prices and agreement versions.

## 4. Payments and allocation
Manual payment entry requires tenant, payer/payee, method cash/bank transfer, amount, currency, date, optional reference; authorised user can allocate against one or more invoices. Proposed partial payment and credit balance handling, lock payment and invoice rows in deterministic order; reject over-allocation or cross-tenant/currency mismatch. Distinguish paid, part paid, outstanding and overdue from invoice lifecycle. Record cash expenses as legitimate expenses; no mandatory online provider. Payment date is distinct from invoice/expense date.

Stripe is preferred; PayPal is not required initially. Stripe Connect account type, liability, onboarding, fees and payouts remain D10 decisions. Recommended direct organisation receipt, hosted payment page, signed provider webhook, verify account/environment/object/amount/currency, unique provider event and settlement IDs, replay-safe processing. Browser return is never proof of payment. Keep processing fees, gross receipts and net settlement distinct. Unknown or mismatched payments go to an exception queue; never attach to arbitrary invoice. Refunds require authorised workflow and provider confirmation where applicable. No collection/storage of card details. Never hold DB locks while calling provider. Platform subscriptions use distinct provider references and records.

## 5. Expenses and reporting
Proposed mobile quick-entry: date, description, category, amount, payment method, optional supplier, location/event/horse allocation, receipt image, notes. Separate obligation and settlement if expense unpaid; capture miscellaneous outgoings without supplier or invoice. Allow custom categories seeded for each activity. Split £400 hay delivery between sites without recording £800; unallocated shared costs remain visible at organisation level. For an event track actual venue hire, officials, rosettes and fees; budget separate from actual (proposed). Own venue hosting its own show creates no fictitious self-invoice.

Reports proposed: cash income/expenditure, issued invoice totals, outstanding invoices/customer statements, category summaries, location/event profitability, financial year, personal horse spend. Clearly label report basis and dates; never add invoices and settlements together as income. A linked £350 yard receipt appears once in authorised personal expenditure and once in yard receipts; private personal notes/expenses not visible to yard. Use source links rather than duplicate personal entry. Handle refunds consistently and preserve historical snapshots. Cash transfers between internal accounts, if implemented, are not revenue/expense. CSV exports use stable columns, explicit amounts/currency/dates, escaping against spreadsheet formula injection, scope and report basis. Sage-specific mapping later; no claim of Sage import compatibility until tested.

## 6. Screens and permissions
Catalogue, supply policies, price history, recurring rules, billing preview, drafts/issued invoices, payment entry/allocation, quick expense, suppliers/categories, financial reports, export and exceptions. Owner/treasurer grants determine scope; staff may record completed services without reading all finance. Customer sees only authorised own charges/payments/statements. No arbitrary tenant or personal report IDs. Audit issuance, payment, correction, refund, export and rate edits. Use secure document delivery for invoices/receipts.

## 7. Acceptance criteria
- FB-01: weekly and monthly livery plus annual/monthly membership; retries generate one charge per source/period.
- FB-02: compulsory separately charged hay and included straw coexist; included service does not generate another fee.
- FB-03: change catalogue rate; previously issued invoice unchanged.
- FB-04 (conditional on approval of receipt-optional expense policy): record £85 cash hay expense without receipt; appears once in report/export.
- FB-05: £100 invoice paid £40 cash and £60 bank transfer; balance zero, £100 receipts, not £200 income.
- FB-06: provider replay and browser success redirect cannot duplicate/forge settlement.
- FB-07: split expense across two sites; sum remains original; no unauthorised site access.
- FB-08: owner sees linked payment once and private vet cost; yard cannot see vet expense.
- FB-09: club hire and medals reduce event surplus; own venue produces no self-invoice.
- FB-10: former customer retains authorised invoices/payments without paid My Horse.

## 8. Gates and exclusions
Approve tax/VAT treatment, invoice numbering, currency/rounding, date anchors/pro-rata, manual vs automatic runs, correction/refund rules, reporting basis and reconciliation, provider/funds flow, retention and accountant export mapping. Do not implement live billing until relevant gates closed. No general ledger, balance sheet, payroll, bank feeds, tax filing, card storage or accounting API integration initially.

## 9. Confirmed M0 finance decisions and remaining gates

**Confirmed scope; delegated implementation default (D09/F21):** Support VAT within Level 2 bookkeeping for registered and non-registered organisations. Use configurable effective-dated tax codes/rates, inclusive/exclusive prices and distinct zero-rated/exempt/outside-scope treatment where needed. Do not charge VAT merely because the software supports it; preserve historical tax values. No tax-return/general-ledger feature is implied. Verify actual tax treatment, rates and legal invoice details before releasing billing.

The owner delegates reasonable rounding. The working proposal is decimal arithmetic, integer pence for posted totals, fixed-precision quantities/unit prices/rates/intermediates, and nearest-penny half-away-from-zero at defined line/tax boundaries. Sum recorded line totals consistently; do not round every intermediate step or alter issued documents. Exact boundaries and examples for VAT-inclusive prices, discounts, split allocations and credits must be documented/tested before billing. A compliant alternative remains possible after checking applicable rules. This delegation does not finalise a universal tax calculation algorithm. Numbering, billing anchors, pro-rata, automated runs and report basis remain open.

**Confirmed policy capability/template (D11/F22):** The organisation service provider defines its cancellation/refund policy. Offer an editable starting template: more than 48 hours' notice = 100% refund; 24–48 hours inclusive = 50%; less than 24 hours = 0%. This is not a compulsory platform-wide rule. Preserve the version disclosed and accepted at booking/entry; later edits must not reprice historical commitments. Organisation defaults with optional facility/event overrides are a recommended structure, not an approved precedence algorithm. Exact cutoff/time-zone implementation, payment timing, exceptions and administrator overrides remain open before implementation. Respect applicable consumer rights; audit cancellations/refunds without erasing history.

**Owner preference (D10/F23):** Stripe is preferred; PayPal is not required initially. Retain only Cash, Bank transfer (manual) and Online payment (verified provider confirmation) as method categories. Use hosted provider payment and development sandboxes; HorseLane collects/stores no card details. Validate signed webhooks, ownership, amount/currency, references and idempotency, and reconcile fees/refunds. Stripe Connect is a candidate only: account type, liability model, onboarding, fee flow and payouts require review. Keep HorseLane subscription revenue separate from organisation customer receipts. No live provider calls in M1.

Optional receipts remain proposed: FB-04 is conditional on approval of receipt-optional expense policy. TC-03/LV-10 charge generation depends on approved service/inclusion rules; test wording alone is not policy approval.

## Current milestone sequencing — F57

Financial foundations/manual transactions, provider payments, subscriptions, platform subscription income and reports/exports are consolidated into M8 under DEVELOPMENT_ROADMAP.md, preserving existing decisions and gates. M5 care costs are informational integer-pence values and create no expense, charge, invoice, payment or payer liability. Earlier milestone numbers remain historical. Live financial transactions and detailed unapproved finance policy remain separately gated.

## M6 booking boundary — F60

M6 stores exact GBP per-slot and total quote snapshots with access, rule/policy versions and cancellation conditions. It records reservations and explicit cancellations, not payments, invoices, VAT calculations, debts or refunds. Show Payment not processed by HorseLane; confirmation is distinct from payment. No repricing of existing reservations. M8 remains responsible for the retained financial foundations, provider flows, payment links/refunds, subscriptions and reports; its policies and all live-money/privacy/hosting gates remain unchanged.
