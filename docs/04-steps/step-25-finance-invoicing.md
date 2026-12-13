# Step 25 — Finance & invoicing

> **Goal:** SMBs manage customers, products and price lists, send versioned offers as PDF, turn accepted offers and approved working hours into invoices with gapless numbering, generate and validate XRechnung/ZUGFeRD e-invoices, import incoming e-invoices and follow up on payments — with immutable, auditable financial records.
> **Why now:** Approved time bookings (Step 18) and service tickets (Steps 16–17) are the main sources of billable work, and the VPS infrastructure (Step 13) provides workers for PDF and e-invoice generation, S3 for archiving and ClamAV for imports. Finance must exist before Expenses (Step 26), which reuses customers, VAT rates and money handling.
> **Prerequisites:** Steps 00–24 ✅ · Master check passed
> **Modules touched:** Finance (new), TimeTracking (approved bookings facade), ServiceDesk / CustomerPortal (customer link), Organisation (tenant company data), Files, Notification, Inbox, Dashboard, Audit, Search
> **Ideas included:** I-35 (time-to-invoice)
> **Module spec:** [05-modules/finance.md](../05-modules/finance.md) (written at kickoff)

---

## Scope

**In scope**

- **Customers / debitors** with billing addresses, contact persons, VAT ID, Leitweg-ID (for public-sector XRechnung), payment terms
- **Products and services** (unit, net price, VAT category) and **price lists** (customer-specific, validity period)
- **Offers (Angebote)** with versions, PDF output, acceptance/rejection status
- **Offer → invoice conversion** (full or partial)
- **Invoices** with **gapless sequential numbering per tenant** (and per number range), finalisation that makes them immutable
- **Credit notes (Gutschrift/Rechnungskorrektur) and cancellation (Storno)** — finalised invoices are never deleted or edited
- **Configurable VAT** rates and categories (standard, reduced, exempt, reverse charge, Kleinunternehmer) with defaults marked "(to be reviewed)"
- **E-invoicing**: XRechnung (UBL/CII) and ZUGFeRD/Factur-X generation with **KoSIT validator** checks
- **Incoming e-invoice import** (XRechnung/ZUGFeRD) with parsing, validation report and readable view
- **Time-to-invoice** (I-35): approved, billable time bookings → draft invoice lines
- **Payment status** (open, partially paid, paid, overdue) with manual payment recording
- **Dunning basics** (reminder levels, fees configurable, human-sent only)
- **GoBD awareness**: immutability, audit trail, archiving and export (to be reviewed)
- **Idempotency keys** on all creating/finalising endpoints; money handled with `brick/money`

**Out of scope (deferred)**

- Expense claims, receipts OCR and travel costs → [Step 26](./step-26-expenses-travel.md)
- DATEV export, bank account sync (FinTS/PSD2), payment providers, accounting software connectors → [Step 28](./step-28-integrations-api-sso.md)
- Finance dashboards and automations (e.g. auto-send reminders on schedule) → [Step 27](./step-27-reporting-automation.md)
- Billing of Workplace subscriptions to tenants → [Step 29](./step-29-saas-enterprise.md)
- Full bookkeeping (Buchhaltung, ledger, balance sheet, VAT return) → not planned
- Sending e-invoices via Peppol network → backlog (`TODO(decision)`)

## Deliverables

1. The `Finance` module (backend + `features/finance`) with customers, products, price lists, offers, invoices, credit notes, payments, dunning and e-invoice import.
2. Finance workspace (`/finance`) with offers, invoices, customers, products and an "Open items" view.
3. PDF templates (tenant branding via tokens) for offers, invoices, credit notes and reminders.
4. XRechnung and ZUGFeRD generators with KoSIT validation in CI and at runtime.
5. A time-to-invoice wizard (I-35) from approved bookings.
6. A GoBD-oriented archive export (data + documents + audit trail) and a procedure documentation draft (to be reviewed).

---

## Checklist

### P — Product & spec

- [ ] S25-P01 Module spec [finance.md](../05-modules/finance.md) written and reviewed (personas owner/managing director, bookkeeper, project lead, sales, tax advisor (read-only); user stories; acceptance criteria; permissions; data; retention; AI skills; risks).
- [ ] S25-P02 External legal/tax review completed: mandatory invoice fields (§ 14 UStG), numbering, corrections and cancellations, VAT categories, e-invoicing obligations and timelines, GoBD requirements, retention periods (to be reviewed). The results are recorded in the module spec.
- [ ] S25-P03 Invoice lifecycle documented as a state machine (draft → finalised → sent → partially paid / paid / overdue → cancelled via credit note) with an explicit rule: finalised documents are never edited or deleted.
- [ ] S25-P04 Numbering scheme defined: number ranges per tenant (e.g. `RE-{YYYY}-{seq}`), gapless, reset rules per year configurable, no number consumed by drafts.
- [ ] S25-P05 Supported e-invoice profiles and versions defined (XRechnung current version, ZUGFeRD profiles EN 16931 / XRechnung) with a version-upgrade procedure.
- [ ] S25-P06 Record of processing for Finance lists contact-person data, purpose, legal basis (placeholder until P02), retention and recipients for every `#[PersonalData]` field.

### B — Backend

- [ ] S25-B01 `Customer` (debitor number, name, billing address, VAT ID, Leitweg-ID, payment terms, default currency EUR, contact persons) with `GET/POST/PATCH /api/v1/finance/customers` under `finance.customer.manage`; optional link to ServiceDesk organisations.
- [ ] S25-B02 `Product` (SKU, name de/en, unit code UN/ECE Rec 20, net price as `Money`, VAT category) and `PriceList` (customer or group, validity, overrides) with `GET/POST/PATCH /api/v1/finance/products|price-lists` under `finance.product.manage`.
- [ ] S25-B03 All amounts use `brick/money` (`Money`, minor units in DB as integer + currency, explicit rounding mode per line and per total); an architecture test forbids `float` in Finance domain code.
- [ ] S25-B04 `VatRate` configuration per tenant (rate, category code S/AA/E/AE/K/Z/O, validity from/to, exemption reason text) with defaults 19 % / 7 % / 0 % marked "(to be reviewed)"; rate changes never alter finalised documents.
- [ ] S25-B05 `Offer` aggregate with `OfferVersion` (lines, discounts, validity date, notes); each send creates a new immutable version; status draft/sent/accepted/rejected/expired; `GET/POST /api/v1/finance/offers`, `POST .../{id}/versions|send|accept|reject` under `finance.offer.manage`.
- [ ] S25-B06 `POST /api/v1/finance/offers/{id}/convert` creates a draft invoice (full or selected lines/partial percentage) referencing the offer version; emits `OfferConvertedToInvoice`.
- [ ] S25-B07 `Invoice` aggregate (customer snapshot, seller snapshot, lines, VAT breakdown, totals, service period, due date, references) with `version`; drafts editable via `PATCH`, `POST /api/v1/finance/invoices/{id}/finalise` under `finance.invoice.finalise`.
- [ ] S25-B08 Gapless numbering: `NumberRange` per tenant with a row-locked counter assigned **only at finalisation** in the same transaction; unique `(tenant_id, number_range_id, number)`; a failed finalisation rolls back the number.
- [ ] S25-B09 Finalised invoices are immutable (domain guard + DB trigger or repository guard + test); corrections only via `CreditNote` (full cancellation/Storno or partial correction) referencing the original invoice; `DELETE` on finalised documents returns 405/409.
- [ ] S25-B10 PDF rendering job (worker) for offers, invoices, credit notes and reminders from the finalised snapshot; the PDF is stored once with a SHA-256 hash and never regenerated differently for the same document version.
- [ ] S25-B11 XRechnung (UBL and CII) and ZUGFeRD/Factur-X (PDF/A-3 with embedded XML) generation from the same snapshot; Leitweg-ID required for XRechnung to public-sector customers.
- [ ] S25-B12 KoSIT validator (pinned version and scenario configuration) runs on every generated e-invoice; finalisation with an invalid e-invoice is blocked and the validation report is returned in Problem Details.
- [ ] S25-B13 Incoming e-invoice import `POST /api/v1/finance/incoming-invoices` (XML or ZUGFeRD PDF, ClamAV scan, XXE-safe parsing, size limit) → `IncomingInvoice` with parsed data, KoSIT report and a human-readable view; status received/checked/approved/rejected under `finance.incoming_invoice.manage`.
- [ ] S25-B14 Time-to-invoice (I-35): `GET /api/v1/finance/billable-bookings?customer=&project=&from=&to=` via TimeTracking facade returns approved, billable, not-yet-invoiced bookings; `POST /api/v1/finance/invoices/from-bookings` creates draft lines grouped by project/ticket/activity and marks bookings as reserved; finalisation marks them invoiced (`BookingsInvoiced`), cancellation releases them.
- [ ] S25-B15 `Payment` recording (amount, date, method, reference) under `finance.payment.record`; status derived from payments (open/partially paid/paid/overdue by due date in tenant timezone); overpayment flagged.
- [ ] S25-B16 Dunning: `DunningLevel` configuration (days after due, fee, text template) and `POST /api/v1/finance/invoices/{id}/reminders` creating an immutable reminder document; reminders are proposed in the Inbox and sent only by a human.
- [ ] S25-B17 Idempotency keys (`Idempotency-Key` header, 24 h retention, request hash) required on create, convert, finalise, credit note, payment and reminder endpoints; replay returns the original response, a different body with the same key returns 422.
- [ ] S25-B18 Archive export `GET /api/v1/finance/exports/archive?from=&to=` (async job) produces a ZIP with structured data (CSV/XML), all document PDFs/XML with hashes and the audit trail for the period (GoBD-oriented, to be reviewed).
- [ ] S25-B19 Events `InvoiceFinalised`, `InvoiceSent`, `CreditNoteIssued`, `PaymentRecorded`, `InvoiceOverdue`; all lists cursor-paginated with allowlisted filters; query-count assertions for invoice list and open items.

### F — Frontend & design

- [ ] S25-F01 Finance workspace (`/finance`): invoices, offers, customers, products and "Open items" as DataTables with status, amount, due date and customer filters persisted in the URL.
- [ ] S25-F02 Document editor for offers and invoices: line items with product picker, price-list prices, quantity/unit, discount, VAT category; live totals and VAT breakdown computed by the API preview endpoint (no money maths in React).
- [ ] S25-F03 Finalise dialog: shows the next number range, validation results (mandatory fields, KoSIT result) and the irreversibility warning; single primary action "Rechnung festschreiben".
- [ ] S25-F04 Finalised documents are read-only with visible actions "Gutschrift erstellen" and "Stornieren"; the UI never offers "Edit" or "Delete" on finalised documents.
- [ ] S25-F05 Offer versions shown as a `Timeline` with diff; PDF preview and download for every version.
- [ ] S25-F06 Time-to-invoice wizard: select customer/project/period → review grouped bookings → choose grouping and rates → create draft; shows bookings already invoiced as excluded.
- [ ] S25-F07 Incoming e-invoice view: human-readable rendering of the XML, validation report with error explanations, approve/reject.
- [ ] S25-F08 Payments and dunning: record payment dialog, open items with overdue indication (icon + text), proposed reminders in the Inbox.
- [ ] S25-F09 Money and dates formatted per locale (de-DE `1.234,56 €`, `dd.MM.yyyy`); amounts right-aligned with tabular numerals; screen readers read amounts with currency.
- [ ] S25-F10 All screens have the five states, de/en translations (`finance.*` namespace), work at 360 px for viewing and recording payments, and axe 0 violations.

### A — AI

- [ ] S25-A01 Skill `finance.offer.draft_text` drafts offer intro/closing text and line descriptions from a short brief; output is labelled AI-generated, shown as a `ProposedActionCard`, and never changes prices, quantities, VAT or totals (G20, G25).
- [ ] S25-A02 AI never finalises, sends, cancels, records payments or sends reminders; an architecture test asserts that no AI tool has `finance.invoice.finalise`, `finance.payment.record` or send permissions.
- [ ] S25-A03 Incoming e-invoice content is treated as untrusted data (G23); invoices are excluded from RAG by default. Eval set for `finance.offer.draft_text` (≥ 30 synthetic cases incl. injection attempts in briefs) passes the hard gates.

### S — Security & privacy

- [ ] S25-S01 Cross-tenant tests (404) for every new resource: customers, contacts, products, price lists, VAT rates, number ranges, offers, versions, invoices, credit notes, payments, reminders, incoming invoices, exports.
- [ ] S25-S02 Permission tests (403) for every endpoint: sales can draft offers but not finalise invoices, project leads see only billable bookings of their projects, tax-advisor role is read-only, nobody without `finance.invoice.finalise` can finalise.
- [ ] S25-S03 Never trust the client (G12): prices, VAT, totals, numbers and statuses sent by the client are ignored or rejected; the server recomputes all amounts.
- [ ] S25-S04 Contact-person and customer personal fields are tagged `#[PersonalData]` with category and retention; deletion requests respect statutory retention of finalised documents (data is restricted, not deleted, until retention ends — to be reviewed).
- [ ] S25-S05 Audit events (immutable, hash-chained or append-only) for: finalise, send, credit note, cancellation, payment record/delete-correction, number range change, VAT rate change, archive export, incoming invoice approve/reject. No document content in payloads.
- [ ] S25-S06 Incoming invoice import is hardened: XXE and billion-laughs protection, schema validation before processing, ClamAV scan, file size and page limits; tested with malicious samples.

### T — Tests

- [ ] S25-T01 Unit tests: line and total rounding with `brick/money`, VAT breakdown per category, discounts, reverse charge and Kleinunternehmer texts, overdue calculation across time zones.
- [ ] S25-T02 Application tests for every handler: success, validation, permission, not found.
- [ ] S25-T03 API tests for every endpoint: 2xx, 400/422, 401, 403, cross-tenant 404, 409 on stale `version`, idempotent replay and key conflict.
- [ ] S25-T04 Concurrency test: 50 parallel finalisations in one tenant produce 50 consecutive numbers without gaps or duplicates; a forced failure mid-transaction leaves no gap.
- [ ] S25-T05 E-invoice conformance: a golden set of ≥ 20 synthetic invoices (standard, reduced, mixed VAT, credit note, reverse charge, Leitweg-ID) passes the KoSIT validator for XRechnung UBL, CII and ZUGFeRD in CI.
- [ ] S25-T06 Component tests: document editor (keyboard entry of lines), finalise dialog, time-to-invoice wizard five states.
- [ ] S25-T07 E2E `@step-25`: create customer → offer v1 → v2 → accept → convert → finalise with number → PDF + XRechnung downloaded and valid → record partial and full payment → status paid.
- [ ] S25-T08 E2E `@step-25`: approved bookings → time-to-invoice draft → finalise → bookings marked invoiced → credit note cancels the invoice → bookings released; finalised invoice cannot be edited or deleted.

### O — Ops & DevOps

- [ ] S25-O01 Migrations reviewed (`tenant_id`-first indexes, unique number constraint, integer minor-unit columns) and upgrade-tested from the `step-24-done` schema.
- [ ] S25-O02 KoSIT validator and XRechnung configuration pinned and run in a dedicated container/worker; version bump procedure and CI job documented.
- [ ] S25-O03 Workers for PDF/e-invoice generation, archive export and overdue status (daily); chunked, idempotent, visible in the job dashboard; generated documents stored in S3 with object lock or write-once policy where available (to be reviewed).
- [ ] S25-O04 Backup and restore test includes Finance documents and proves hashes still match after restore.
- [ ] S25-O05 Seed: demo tenant "Muster Maschinenbau GmbH" with synthetic customers, products, an offer with 2 versions, finalised invoices, a credit note and open items. API p95 within budget for invoice list and finalisation (excluding async PDF).

### D — Docs

- [ ] S25-D01 Module spec, module map, glossary (Angebot, Rechnung, Gutschrift, Storno, Leitweg-ID, XRechnung, ZUGFeRD, GoBD, Mahnung, number range), OpenAPI and CHANGELOG updated.
- [ ] S25-D02 ADRs: money handling with `brick/money`, gapless numbering strategy, e-invoice library and KoSIT integration.
- [ ] S25-D03 Procedure documentation draft (Verfahrensdokumentation) for Finance and admin guide (de + en): number ranges, VAT, PDF branding, e-invoicing, dunning, archive export — all legal statements marked "(to be reviewed)".
- [ ] S25-D04 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-25`.

- [ ] S25-R01 Invoice numbers are gapless and unique per number range under concurrency; drafts consume no number.
- [ ] S25-R02 A finalised invoice cannot be edited or deleted (API returns 405/409); corrections exist only as credit notes.
- [ ] S25-R03 Another tenant's invoice, customer or payment returns 404; a user without `finance.invoice.finalise` gets 403 on finalise.
- [ ] S25-R04 The golden e-invoice set passes the KoSIT validator for XRechnung (UBL, CII) and ZUGFeRD.
- [ ] S25-R05 Totals and VAT breakdown of the golden set match expected values to the cent; no `float` in Finance domain code.
- [ ] S25-R06 Replaying a request with the same idempotency key returns the original response and creates nothing new.
- [ ] S25-R07 Approved bookings are invoiced at most once; cancelling the invoice releases them.
- [ ] S25-R08 Client-sent prices, totals, numbers or statuses never override server-computed values.
- [ ] S25-R09 The stored PDF hash of a finalised document never changes.
- [ ] S25-R10 Malicious XML imports (XXE, entity expansion) are rejected without side effects.
- [ ] S25-R11 Finalise, credit note and payment actions write an audit event without document content.

## Demo script

1. As bookkeeper, configure number range `RE-2027-` and VAT rates; create customer "Beispiel Stadtwerke" (synthetic, public sector) with a Leitweg-ID.
2. Create an offer with two products from the price list, send v1 as PDF, adjust a quantity, send v2; customer accepts v2.
3. Convert the offer into a draft invoice; add lines via time-to-invoice from approved bookings of project "Wartung Q1".
4. Finalise: the next gapless number is assigned, the PDF and XRechnung are generated and the KoSIT report shows "valid".
5. Try to edit the finalised invoice: not possible; create a partial credit note instead.
6. Record a partial payment, then the rest; status changes to paid. Show an overdue invoice and the proposed reminder in the Inbox; send it manually.
7. Import a synthetic incoming ZUGFeRD invoice; show the readable view and validation report.
8. Run the archive export for the period; show data, documents with hashes and the audit trail in the ZIP.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- The external legal/tax review (P02) is completed, and its findings are applied or recorded as `TODO(decision)`.
- Gapless numbering and immutability are proven under concurrency and failure (S25-T04).
- All generated e-invoices of the golden set are KoSIT-valid.
- No statement in product or docs claims GoBD or tax compliance unless confirmed by the review (G50).

## Open questions

- `TODO(decision)` Retention periods for invoices, offers and contact-person data, and how GDPR erasure interacts with them (to be reviewed).
- `TODO(decision)` Number range reset per year or continuous? Multiple ranges (e.g. per location) in v1?
- `TODO(decision)` Which XRechnung version and ZUGFeRD profile are the default, and how fast do we follow new releases?
- `TODO(decision)` Is Peppol sending in scope for a later step, and which access point provider (EU, DPA)?
- `TODO(decision)` Is S3 object lock (WORM) required for GoBD-oriented archiving, or is hash + audit trail sufficient (to be reviewed)?
- `TODO(decision)` Multi-currency in v1 or EUR only?
- `TODO(decision)` Dunning fees and default reminder texts (to be reviewed).
