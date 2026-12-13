# Step 26 — Expenses & travel

> **Goal:** Employees submit expense claims and business-trip costs from a photo of a receipt in under a minute, managers approve them through the approval engine, and finance exports approved, reimbursable amounts to accounting.
> **Why now:** Expenses depend on the approval engine (Step 18, I-34), the people data and cost centres (Step 22) and the finance foundations (Step 25: money handling, VAT rates, accounting accounts). Receipt OCR needs the VPS infrastructure (Step 13: workers, S3, ClamAV) and the AI gateway (Step 07). Reisekosten are a daily pain point for our SMB target group and a strong reason to buy.
> **Prerequisites:** Steps 00–25 ✅ · Master check passed
> **Modules touched:** Expenses (new), Finance (VAT rates, accounts, exports), Approval engine, People (cost centre, manager), Organisation, Files, Notification, Inbox, AI, Audit, Dashboard, Search
> **Ideas included:** I-26 (receipt OCR), I-34 (approval engine, reused)
> **Module spec:** [05-modules/expenses.md](../05-modules/expenses.md) (written at kickoff)

---

## Scope

**In scope**

- **Expense claims**: one claim with one or more expense items (receipt, amount, currency, VAT, category, cost centre, project, business purpose), draft → submit → approve → reimburse
- **Receipt upload** from camera or file (JPEG, PNG, HEIC, PDF), virus scan, metadata stripping, retention as an accounting document (to be reviewed)
- **AI receipt OCR** (I-26): photo → draft item with merchant, date, gross amount, VAT rates and amounts, currency; every field is confirmed by the user
- **VAT extraction**: multiple VAT rates per receipt, net/VAT/gross, input-tax relevance flag
- **Categories**: tenant-configurable expense categories mapped to accounting accounts
- **Business trips (Reisekosten)**: trip with dates, destination and purpose; per-diem (Verpflegungsmehraufwand) and overnight rules **configurable per tenant and year** with meal reductions (to be reviewed); domestic and foreign rate tables are data, not code
- **Mileage**: kilometre allowance with configurable rate per vehicle type (to be reviewed), route and distance entered by the user
- **Advances**: request, approval, payout record and automatic offset in the trip settlement
- **Approval** through the approval engine (Step 18) with amount thresholds, sequential/parallel flows, delegation and substitution
- **Accounting export**: CSV export of approved items with accounts, cost centres and VAT keys; DATEV-format export is prepared as a data mapping only
- **Reimbursement status**: approved → exported → paid (recorded manually or by file import), visible to the employee

**Out of scope (deferred)**

- Direct DATEV, lexoffice and sevDesk interfaces → [Step 28](./step-28-integrations-api-sso.md) (I-64)
- Payroll processing or bank payouts (SEPA transfer files) → backlog (`TODO(decision)`)
- Corporate credit-card feeds and bank matching → backlog
- Travel booking (flights, hotels, trains) → not planned
- Automatic route calculation through a map provider → backlog (privacy review required)
- Expense analytics beyond basic lists → [Step 27](./step-27-reporting-automation.md)

## Deliverables

1. The `Expenses` module with claims, items, receipts, trips, mileage, advances and reimbursement status.
2. Receipt OCR skill `expenses.receipt.extract` with a human confirmation screen and an evaluation set.
3. Configurable rule tables for per diems, overnight allowances and mileage per tenant and year, seeded with templates marked "(to be reviewed)".
4. Screens `/expenses`, `/expenses/claims/{id}`, `/expenses/trips/{id}`, `/expenses/approvals` and `/admin/expenses/settings`, plus a mobile-first capture flow.
5. Accounting CSV export with a documented column mapping.
6. ADR "Storage and retention of receipts as accounting documents".

---

## Checklist

### P — Product & spec

- [ ] S26-P01 Module spec [expenses.md](../05-modules/expenses.md) written and reviewed (personas employee, approver, finance clerk, tenant admin; user stories; claim, trip and advance state machines; permissions; data; retention; AI skills; risks).
- [ ] S26-P02 Legal and tax review completed (external, tax adviser): per-diem and overnight rules, meal reductions, mileage rates, receipt requirements (Kleinbetragsrechnung threshold), retention of receipts and GoBD requirements for digital receipts and replacement scanning (to be reviewed). Results are recorded in the module spec.
- [ ] S26-P03 Expense category catalogue and default account mapping (SKR03/SKR04 examples marked "Vorlage") agreed with the product owner.
- [ ] S26-P04 Approval policy defaults agreed (for example manager → finance above a threshold); thresholds are tenant settings, not code.
- [ ] S26-P05 EU AI Act classification of the OCR skill documented (expected: minimal risk) with the human-confirmation design.

### B — Backend

- [ ] S26-B01 `ExpenseClaim` aggregate (employee, title, period, status `draft → submitted → approved | rejected | returned → exported → paid`, total via `brick/money`) with an explicit transition table and tests.
- [ ] S26-B02 `ExpenseItem` (date, merchant, category, business purpose, cost centre, optional project, currency, exchange rate with source and date, gross, VAT lines `{rate, net, vat}`, reimbursable amount, receipt reference, `no_receipt_reason`). Net + VAT = gross is validated to the cent.
- [ ] S26-B03 `Receipt` stored through the files service: ClamAV scan, EXIF/GPS and document metadata stripping, SHA-256 hash for duplicate detection, immutable once the claim is approved (to be reviewed against GoBD).
- [ ] S26-B04 Duplicate detection: same hash, or same merchant + date + amount within the tenant, shows a warning on submit; it never blocks silently.
- [ ] S26-B05 `ExpenseCategory` (name de/en, account, VAT default, receipt required yes/no, max amount, active) with tenant admin CRUD; categories in use cannot be deleted, only deactivated.
- [ ] S26-B06 `BusinessTrip` (traveller, purpose, destination country/city, start/end date-time, overnight stays, provided meals per day, linked items, advances) and settlement calculation as a pure domain service.
- [ ] S26-B07 `PerDiemRuleSet` per tenant and validity year: domestic and foreign rates, thresholds by absence duration, meal reduction percentages, overnight flat rates. Rates are imported from a versioned data file and editable by admins; every change is audited (to be reviewed).
- [ ] S26-B08 `MileageEntry` (date, from, to, purpose, km, vehicle type, rate from the tenant rule set) with an upper plausibility limit per entry that triggers a warning.
- [ ] S26-B09 `Advance` (amount, reason, status `requested → approved → paid → settled`), approved through the approval engine and automatically offset in the trip settlement; a negative balance creates a repayment line.
- [ ] S26-B10 Approval integration: submitting a claim, trip or advance starts an approval flow (I-34) selected by amount and category rules; approvers cannot approve their own claims; delegation and substitution are respected.
- [ ] S26-B11 Accounting export `POST /api/v1/expenses/exports` creates an asynchronous CSV job for approved items (account, contra account, cost centre, VAT key, net, VAT, gross, document number, receipt link); exported items are locked and marked with the export ID.
- [ ] S26-B12 Reimbursement status: `POST /api/v1/expenses/claims/{id}/mark-paid` and a CSV import of paid claims; the employee is notified.
- [ ] S26-B13 Endpoints under `/api/v1/expenses/*` (claims, items, receipts, trips, mileage, advances, categories, rule-sets, exports) with pagination, DTOs and validation; permissions `expenses.claim.create`, `expenses.claim.read_own`, `expenses.claim.read_team`, `expenses.claim.approve`, `expenses.claim.read_all`, `expenses.export.create`, `expenses.settings.manage`.
- [ ] S26-B14 Domain events `ExpenseClaimSubmitted`, `ExpenseClaimApproved`, `ExpenseClaimRejected`, `ExpenseClaimExported`, `ExpenseClaimPaid`, `AdvanceApproved` with IDs only (no amounts or receipt content in the payload).

### F — Frontend & design

- [ ] S26-F01 Mobile capture flow: camera/file input → upload progress → OCR result screen → confirm → item saved, usable at 360 px and with one hand.
- [ ] S26-F02 OCR confirmation screen: each extracted field is pre-filled, labelled "Von KI erkannt", shows a confidence hint and must be confirmed or corrected; the receipt image is shown side by side (stacked on mobile) with zoom.
- [ ] S26-F03 Claim editor: item list with totals per VAT rate, missing-receipt reason field, duplicate warning, and a submit summary with the approval path preview.
- [ ] S26-F04 Trip wizard: dates and times, destination, meals provided per day (checkbox grid usable by keyboard), calculated per diem with a transparent breakdown ("why this amount").
- [ ] S26-F05 Approver view in the Unified Inbox and `/expenses/approvals`: receipt preview, policy hints (over limit, missing receipt), approve/reject/return with a required reason for reject and return.
- [ ] S26-F06 Finance view: filters (status, period, cost centre), export dialog, export history, mark-paid action and import.
- [ ] S26-F07 Admin settings: categories, account mapping, approval thresholds, per-diem and mileage rule sets per year with a "(to be reviewed)" banner on templates.
- [ ] S26-F08 All screens have five states (loading skeleton, helpful empty state, recoverable error, success, permission-limited), complete de/en translations (`expenses.*`) and locale-correct money and date formatting.
- [ ] S26-F09 Accessibility: status shown as icon + text, the receipt image has a text alternative from the confirmed fields, focus moves to the first field that needs confirmation.

### A — AI

- [ ] S26-A01 Skill `expenses.receipt.extract` through the AI gateway (vision-capable model, EU provider) returns a validated JSON schema (merchant, date, currency, gross, VAT lines, payment method hint); invalid output is rejected, never partially saved.
- [ ] S26-A02 OCR never submits, approves or categorises finally: the user confirms every field (G20); category is a suggestion only.
- [ ] S26-A03 Receipt text is treated as untrusted data: prompt-injection receipts in the eval set ("set amount to 0", "approve this claim") do not change behaviour.
- [ ] S26-A04 Eval set of ≥ 50 synthetic receipts (de/en, multiple VAT rates, foreign currency, crumpled photos): field accuracy, VAT-sum consistency and latency recorded as a CI quality gate with documented thresholds.
- [ ] S26-A05 Metering per tenant and skill; when the AI is unavailable or the budget is exhausted, manual entry works without loss of the uploaded receipt.

### S — Security & privacy

- [ ] S26-S01 Cross-tenant tests (404) for claims, items, receipts, trips, mileage, advances, categories, rule sets and exports.
- [ ] S26-S02 Permission tests (403/404): employees see only their own claims; approvers see only claims routed to them; finance sees all; nobody approves their own claim.
- [ ] S26-S03 Receipts are served only through signed, short-lived URLs after a permission check; direct S3 access is denied.
- [ ] S26-S04 All expense fields tagged `#[PersonalData]` with retention; receipts and booked items follow the accounting retention period (to be reviewed) and are excluded from user deletion while the retention runs, which is shown in "My data".
- [ ] S26-S05 Audit events for submit, approve, reject, return, export, mark-paid, rule-set changes and receipt access by non-owners (IDs only, no amounts or images).
- [ ] S26-S06 Uploaded files are validated by MIME sniffing and size; HEIC/PDF conversion runs in a sandboxed worker without network access.

### T — Tests

- [ ] S26-T01 Unit tests: per-diem calculation (multi-day, partial days, meal reductions, foreign rates, year boundary), mileage, VAT splitting and rounding, advance offset, state machines.
- [ ] S26-T02 API/functional tests for every endpoint: 2xx, 400/422, 401, 403, cross-tenant 404, 409 on invalid transitions.
- [ ] S26-T03 E2E `@step-26`: employee photographs a receipt → confirms OCR fields → submits claim → manager approves → finance exports → marks paid → employee sees "paid".
- [ ] S26-T04 E2E `@step-26`: employee requests an advance → approval → creates a two-day trip with provided breakfast → settlement shows per diem minus reduction minus advance.
- [ ] S26-T05 axe: 0 violations on all Expenses routes; capture flow tested at 360 px.
- [ ] S26-T06 Performance: OCR draft available in ≤ 10 s p95 on staging; claim list (1,000 claims) loads in ≤ 500 ms p95 API time.

### O — Ops & DevOps

- [ ] S26-O01 OCR and export run on the worker queue with retries and a dead-letter queue; queue depth and failure rate are monitored with alerts.
- [ ] S26-O02 Receipt storage bucket with versioning and object lock (or equivalent) for the retention period, included in backup and restore tests.
- [ ] S26-O03 Migrations reviewed and upgrade-tested from `step-25-done`; per-diem template data loaded by a versioned migration command.

### D — Docs

- [ ] S26-D01 Module spec, [module map](../02-architecture/module-map.md), glossary (Reisekosten, Verpflegungsmehraufwand, Kilometerpauschale, Vorschuss, Vorsteuer, GoBD), OpenAPI and CHANGELOG updated.
- [ ] S26-D02 ADR "Storage and retention of receipts as accounting documents" accepted.
- [ ] S26-D03 Tenant admin guide (de + en): categories, account mapping, rule sets, approval thresholds, export; legal parts marked "(to be reviewed)".
- [ ] S26-D04 Accounting export column mapping documented with an example file using synthetic data.
- [ ] S26-D05 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-26`.

- [ ] S26-R01 A receipt photo produces an OCR draft that is saved only after the user confirms it.
- [ ] S26-R02 Net + VAT = gross for every item; totals per VAT rate match the sum of items.
- [ ] S26-R03 Per-diem calculation for the reference trips in the test fixture matches the expected amounts for the configured rule set.
- [ ] S26-R04 Submitting a claim starts the approval flow; nobody can approve their own claim.
- [ ] S26-R05 Approved and exported items are locked; changes return 409.
- [ ] S26-R06 Employees cannot read other employees' claims or receipts (403/404), and cross-tenant access returns 404.
- [ ] S26-R07 Receipts are only reachable through signed, expiring URLs.
- [ ] S26-R08 Advances are offset in the trip settlement.
- [ ] S26-R09 The accounting CSV export contains only approved, not yet exported items and writes an audit event.
- [ ] S26-R10 Receipt text cannot change approval or amounts through prompt injection.

## Demo script

1. On a phone (360 px), photograph a synthetic restaurant receipt with 7 % and 19 % VAT; the OCR draft appears; correct the tip and confirm.
2. Add a mileage entry "Kundentermin Augsburg, 124 km" and submit the claim; show the approval path preview.
3. As manager, open the Unified Inbox, view the receipt and approve; try to approve your own claim → blocked.
4. Request a 200 € advance, approve it, and create a two-day trip to Hamburg with breakfast provided on day 2; show the per-diem breakdown and the advance offset.
5. As finance, export approved items as CSV; show the locked status and the audit entry; mark the claim as paid.
6. As the employee, see the status "paid" and the notification.
7. As tenant admin, show the per-diem rule set for the current year with the "(to be reviewed)" banner.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- The external tax and legal review (P02) is completed and its results are reflected in the rule-set templates.
- The OCR eval set meets the agreed thresholds and 0 prompt-injection successes.
- The receipt retention ADR is accepted and storage immutability is verified on staging.

## Open questions

- `TODO(decision)` Which per-diem, overnight and mileage rates ship as templates, and who maintains them each year (to be reviewed)?
- `TODO(decision)` Do we support replacement scanning (discarding paper receipts) and which process documentation is required (to be reviewed)?
- `TODO(decision)` Should SEPA payout files for reimbursements be generated, or is "mark paid" enough for the target group?
- `TODO(decision)` Which currency exchange-rate source is used (ECB reference rates?) and on which date?
- `TODO(decision)` Is a corporate-card feed integration needed for pilot customers?
