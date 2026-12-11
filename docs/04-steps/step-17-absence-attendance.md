# Step 17 — Absence & attendance

> **Goal:** Employees request leave in a few taps, managers approve it through the approval engine, everyone sees a privacy-respecting team calendar with Bundesland holidays, and people can set a simple attendance status (office/remote/away) without any tracking.
> **Why now:** Step 16 delivered the approval engine and working-time models, which leave requests and entitlement calculations reuse. Absence must exist before workplace resources (Step 18) and shift planning (Step 19), because desk bookings and rotas must respect who is away.
> **Prerequisites:** Steps 00–16 ✅ · Master check passed
> **Modules touched:** Absence (new), TimeTracking (approval engine, working-time models), Organisation, Calendar, Notification, Inbox, Dashboard, Audit, Search
> **Ideas included:** I-15 (works council information sheet for Absence)
> **Module spec:** [05-modules/absence.md](../05-modules/absence.md) (written at kickoff)

---

## Scope

**In scope**

- Configurable **leave types** (Urlaub, Sonderurlaub, unpaid leave, Bildungsurlaub, overtime compensation, sickness, child sick day) with tenant-defined attributes
- **Entitlements and accrual** per employee and year, pro-rata for part-time and mid-year starts, based on working-time models from Step 16
- **Carry-over rules** configurable per tenant (cut-off date, maximum days, expiry) with defaults marked "(to be reviewed)"
- **Half days** (morning/afternoon) and working-day calculation that excludes weekends and public holidays
- **Public holidays per Bundesland**, plus tenant-defined company holidays (for example 24.12./31.12. half days)
- **Leave requests and approvals** through the Step 16 approval engine, including cancellation and changes of approved leave
- **Substitutes** (Vertretung) named on a request and shown to colleagues
- **Team calendar** showing "absent" without the reason for anyone who is not entitled to see it
- **Sickness flag** without diagnosis, certificate date (AU) only as a yes/no date field — minimal special-category data
- **Attendance status** office / remote / away / not set, set manually by the person — no location, no automatic tracking
- **iCal feed** (personal and team, privacy-filtered) and a privacy-first data model with retention

**Out of scope (deferred)**

- Booking desks and rooms based on attendance → [Step 18](./step-18-workplace-resources.md)
- Shift rota conflicts with absences → [Step 19](./step-19-shifts-kiosk.md)
- HR employee record and HR documents (incl. scanned AU certificates) → [Step 20](./step-20-people-hr.md)
- Electronic AU retrieval from health insurers (eAU) and payroll export → [Step 26](./step-26-integrations-api-sso.md)
- Absence analytics dashboards and no-code automations → [Step 25](./step-25-reporting-automation.md)
- Diagnosis, illness reason or health data of any kind → not planned (G15)
- Automatic presence detection (Wi-Fi, GPS, calendar status scraping) → not planned (G17)

## Deliverables

1. The `Absence` module (backend + `features/absence`) with leave types, entitlements, requests, holidays, sickness flags, attendance status and iCal feeds.
2. Employee views: "My absences" (`/absence`) with balance, request form and history; manager view for approvals and the team calendar (`/absence/team`).
3. Admin settings for leave types, accrual and carry-over rules, Bundesland per location and company holidays.
4. A public-holiday dataset for all 16 Bundesländer with yearly update procedure.
5. The works council information sheet for Absence, generated from the module spec.

---

## Checklist

### P — Product & spec

- [ ] S17-P01 Module spec [absence.md](../05-modules/absence.md) written and reviewed (personas employee, manager, HR, substitute, admin; user stories; acceptance criteria; permissions; data; retention; AI skills; risks).
- [ ] S17-P02 Works council information sheet for Absence generated from the module spec (data categories, purpose, who sees reasons vs. "absent", retention, explicit list of things the module **cannot** do: no diagnosis, no location tracking, no absence ranking) and reviewed by the product owner.
- [ ] S17-P03 Leave rules catalogue documented: statutory minimum leave, pro-rata rules, carry-over to 31.03. and expiry, half days, overlap with sickness (to be reviewed). Every default is configurable and marked "(to be reviewed)".
- [ ] S17-P04 Sickness data minimisation decision written down: stored fields are start, end, "certificate received yes/no + date"; no diagnosis, no doctor, no free text. Legal basis placeholder "(to be reviewed)".
- [ ] S17-P05 Visibility matrix approved: who sees the absence **reason** (HR, direct manager) vs. only "absent" (team, substitutes, directory).

### B — Backend

- [ ] S17-B01 `LeaveType` entity (name de/en, category, paid yes/no, counts against entitlement yes/no, requires approval yes/no, allows half days, colour token, visibility of reason) with tenant-scoped CRUD `GET/POST/PATCH /api/v1/absence/leave-types` under `absence.leave_type.manage`.
- [ ] S17-B02 `Entitlement` per employee, leave type and year with sources (base, pro-rata, carry-over, manual adjustment with mandatory reason). Balances are derived from a ledger (`EntitlementLedgerEntry`), never stored as a mutable counter.
- [ ] S17-B03 Accrual service computes pro-rata entitlement from the Step 16 working-time model (days per week, start/end date mid-year). Manual adjustments emit `EntitlementAdjusted`.
- [ ] S17-B04 `CarryOverPolicy` per tenant (cut-off date, max days, expiry date, manual vs. automatic) executed by a yearly idempotent job that writes ledger entries and emits `LeaveCarriedOver` / `CarriedOverLeaveExpired`.
- [ ] S17-B05 `PublicHoliday` dataset per Bundesland and year; `Location` gets a Bundesland; `CompanyHoliday` (full/half day) per tenant and optional location. `GET /api/v1/absence/holidays?year=&location=`.
- [ ] S17-B06 Working-day calculator: excludes weekends per working-time model, public holidays of the employee's location and company holidays; supports half days (AM/PM). Pure domain service, no I/O.
- [ ] S17-B07 `LeaveRequest` aggregate (type, start, end, half-day flags, computed working days, substitute, comment visible to approver only, status draft/pending/approved/rejected/cancelled/withdrawn) with `version` + optimistic locking (409).
- [ ] S17-B08 Endpoints `GET/POST /api/v1/absence/requests`, `POST /api/v1/absence/requests/{id}/submit|cancel|withdraw`, under `absence.request.create_own`, `absence.request.read_own`, `absence.request.read_team`. Overlapping own requests are rejected with 422.
- [ ] S17-B09 Approval through the Step 16 approval engine (`ApprovalSubject` = leave request), approver = direct manager with fallback/deputy chain; `POST /api/v1/absence/requests/{id}/approve|reject` under `absence.request.approve`. Self-approval is impossible.
- [ ] S17-B10 Cancellation of approved leave requires a new approval when it starts in the future and restores the ledger; past approved leave can only be corrected by HR with a reason (`absence.request.correct`).
- [ ] S17-B11 Events `LeaveRequested`, `LeaveApproved`, `LeaveRejected`, `LeaveCancelled`; Calendar subscribes to show approved leave; TimeTracking subscribes to mark absent days as non-working.
- [ ] S17-B12 `SicknessRecord` (start, expected end, actual end, certificate received + date) created by the employee or HR (`absence.sickness.report_own`, `absence.sickness.manage`). No reason/diagnosis field exists in the schema; an architecture test asserts that.
- [ ] S17-B13 Sickness during approved leave: HR can convert overlapping leave days back to the balance with a ledger entry (configurable, "(to be reviewed)").
- [ ] S17-B14 `Substitute` on a request: the substitute is notified and can see the date range only; a substitute must be an active member of the same tenant.
- [ ] S17-B15 Team calendar endpoint `GET /api/v1/absence/calendar?team=&from=&to=` returns per person and day `absent|half_absent|holiday|status` and the reason **only** when the viewer holds `absence.reason.read` for that person. Max range 93 days.
- [ ] S17-B16 `AttendanceStatus` (office/remote/away/not set, date, optional location) set only by the person via `PUT /api/v1/me/attendance/{date}`; history retained for 30 days by default, then deleted.
- [ ] S17-B17 iCal feeds `GET /ical/absence/{token}.ics` (personal, team) with a revocable per-user random token, privacy-filtered (team feed shows "Abwesend" only) and no PII in the URL.
- [ ] S17-B18 All lists cursor-paginated with allowlisted filters; query-count assertions for requests list and team calendar.

### F — Frontend & design

- [ ] S17-F01 "My absences" (`/absence`): balance card per leave type (available, planned, taken, carried over, expiring date), request history and a single primary action "Abwesenheit beantragen".
- [ ] S17-F02 Request form in a `Sheet`: date range picker with holidays and weekends marked, half-day toggles, live calculation of working days and remaining balance, substitute picker, validation messages inline.
- [ ] S17-F03 Manager approval queue in the Inbox and `/absence/team/approvals`: shows team overlap for the requested period before deciding; approve/reject with optional comment, keyboard accessible.
- [ ] S17-F04 Team calendar (`/absence/team`): month and week views, accessible grid (row/column headers, status by icon + text, not colour only), filters by team/location persisted in the URL, virtualised above 50 people.
- [ ] S17-F05 Attendance status selector in the app shell and profile (office/remote/away) with one tap; the directory shows the status of today with "set by the person" hint.
- [ ] S17-F06 Admin settings: leave types, carry-over policy, Bundesland per location, company holidays, with previews ("Effect for 2027").
- [ ] S17-F07 iCal subscription dialog with copy button, explanation of what is shared, and "Reset link" action.
- [ ] S17-F08 All screens have the five states (loading skeleton, helpful empty, recoverable error, success, permission-limited "reason hidden"), work at 360 px, and use de/en keys (`absence.*` namespace).
- [ ] S17-F09 Dates formatted per locale (de-DE `dd.MM.yyyy`), weeks start Monday, and screen readers announce half-day and holiday markers.

### A — AI

- [ ] S17-A01 Sickness records and absence reasons are **excluded** from all RAG indexes; a test proves the assistant cannot reveal who is sick or why someone is absent.
- [ ] S17-A02 Skill `absence.request.draft` ("Ich möchte vom 3. bis 7. August frei") returns a `ProposedActionCard` with dates, working days and balance; nothing is submitted without the user's confirmation (G20).
- [ ] S17-A03 "Mein Tag" briefing may mention the user's own upcoming leave and today's absent team members as "absent" only. Eval set (≥ 20 synthetic cases, incl. injection attempts asking for sickness reasons) passes the hard gates.

### S — Security & privacy

- [ ] S17-S01 Cross-tenant tests (404) for every new resource: leave types, entitlements, ledger entries, requests, sickness records, company holidays, attendance status, iCal tokens.
- [ ] S17-S02 Permission tests (403) for every endpoint: an employee cannot read another person's requests, a manager sees only direct/indirect reports, a substitute sees only date ranges, nobody approves their own request.
- [ ] S17-S03 Absence reason and sickness data are never returned to viewers without `absence.reason.read`; the team calendar, directory, iCal team feed, notifications and search show "absent" only.
- [ ] S17-S04 Every Absence field is tagged `#[PersonalData]` with category and retention (sickness = special-category handling, shortest documented retention "(to be reviewed)"); export and deletion tooling covers them.
- [ ] S17-S05 Audit events for: request submit/approve/reject/cancel/correct, entitlement adjustment, carry-over policy change, sickness record create/update/view by HR, iCal token reset. No comments or reasons in payloads.
- [ ] S17-S06 No surveillance (G17): attendance status is set only by the person, no automatic detection, no history beyond retention, no "most absent" lists or per-person absence ranking anywhere.

### T — Tests

- [ ] S17-T01 Unit tests: working-day calculator (Bundesländer differences e.g. Fronleichnam, Reformationstag, Buß- und Bettag in Sachsen, half days, year boundary, leap year), pro-rata accrual, carry-over and expiry.
- [ ] S17-T02 Application tests for every handler: success, validation, permission, not found.
- [ ] S17-T03 API tests for every endpoint: 2xx, 400/422, 401, 403, cross-tenant 404, 409 on stale `version`.
- [ ] S17-T04 Integration test: carry-over job is idempotent (run twice → same ledger) and expiry happens exactly once at the configured date in the tenant timezone.
- [ ] S17-T05 Component tests: request form calculation, team calendar keyboard navigation, approval queue five states.
- [ ] S17-T06 E2E `@step-17`: employee requests 2.5 days with a substitute → manager sees overlap and approves → balance updates → leave appears in team calendar as "absent" and in the iCal feed.
- [ ] S17-T07 E2E `@step-17`: employee reports sickness → colleague sees "absent" only → HR sees the sickness flag and certificate date; axe 0 violations on all `/absence` routes, visual baselines light/dark.

### O — Ops & DevOps

- [ ] S17-O01 Migrations reviewed (`tenant_id`-first indexes, unique `(tenant_id, membership_id, leave_type_id, year)` on entitlement) and upgrade-tested from the `step-16-done` schema.
- [ ] S17-O02 Public-holiday dataset versioned in the repo for the current and next 2 years, with a yearly maintenance task and a check that fails CI when the next year is missing by 1 October.
- [ ] S17-O03 Scheduler entries: carry-over/expiry (daily check), attendance-status retention (nightly), approval reminders (daily); chunked, idempotent, visible in the job dashboard.
- [ ] S17-O04 Seed: the demo tenant has synthetic leave types, balances, approved/pending requests and two locations in different Bundesländer.
- [ ] S17-O05 API p95 within budget on staging for the team calendar (100 people × 31 days) and the request list.

### D — Docs

- [ ] S17-D01 Module spec, module map, glossary (Urlaubsanspruch, Resturlaub, Vertretung, AU, Bundesland holiday, attendance status), OpenAPI and CHANGELOG updated.
- [ ] S17-D02 Works council information sheet for Absence published in `docs/05-modules/` and linked from the module spec.
- [ ] S17-D03 Admin guide (de + en): configuring leave types, accrual, carry-over and company holidays, with all legal defaults marked "(to be reviewed)".
- [ ] S17-D04 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-17`.

- [ ] S17-R01 A user without `absence.request.read_team` gets 403 on another person's requests; another tenant's request returns 404.
- [ ] S17-R02 The team calendar, directory and team iCal feed never contain an absence reason or sickness flag for a viewer without `absence.reason.read`.
- [ ] S17-R03 The schema contains no diagnosis or illness-reason column (architecture test).
- [ ] S17-R04 The working-day calculation for a fixed set of requests across all 16 Bundesländer matches the golden file.
- [ ] S17-R05 Balances are always the sum of ledger entries; approving then cancelling a request restores the original balance.
- [ ] S17-R06 Nobody can approve their own leave request, regardless of role.
- [ ] S17-R07 The carry-over job run twice produces the same ledger state.
- [ ] S17-R08 Attendance status can only be set by the person themselves, and entries older than the retention period are deleted.
- [ ] S17-R09 The AI assistant answers "I don't know" to questions about who is sick or why someone is absent.
- [ ] S17-R10 A reset iCal token invalidates the old feed URL (404).

## Demo script

1. As admin, set Werk 1 to Bayern and Büro Hamburg to Hamburg; show that Fronleichnam is a holiday only for Werk 1 and Reformationstag (31.10.) only for Hamburg.
2. As employee "Max Muster" (synthetic), open "My absences": 30 days entitlement, 3 days carried over expiring 31.03.
3. Request 03.08.–05.08. plus a half day on 06.08. with a substitute; the form shows 3.5 working days and the new balance.
4. As manager, open the Inbox: see team overlap for the period, approve.
5. Show the team calendar: Max is "Abwesend"; as HR the reason "Urlaub" is visible.
6. As another employee, report sickness from today; a colleague sees only "Abwesend", HR sees the flag and certificate date.
7. Set attendance status "remote" from the app shell; the directory shows it.
8. Subscribe to the personal iCal feed in a calendar app; reset the link and show the old one stops working.
9. Open the audit log: approval, sickness record view by HR and token reset are listed without content.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- The works council information sheet is published and matches the implemented visibility matrix.
- No diagnosis or health data is stored, and no attendance data is collected automatically (confirmed in the gate report).
- All legal defaults (carry-over, sickness during leave, retention) are configurable and marked "(to be reviewed)".

## Open questions

- `TODO(decision)` Default carry-over policy: statutory cut-off 31.03. with automatic expiry, or manual HR confirmation (to be reviewed)?
- `TODO(decision)` Retention periods for leave requests and sickness records (to be reviewed).
- `TODO(decision)` Should the team see the leave **type** (e.g. "Urlaub") or always only "absent"? Default proposed: only "absent".
- `TODO(decision)` Does the employer need to remind employees about expiring leave (Hinweispflicht) through the product, and with what wording (to be reviewed)?
- `TODO(decision)` Default retention for attendance status history: 30 days or same day only?
- `TODO(decision)` Is Bildungsurlaub per Bundesland modelled as a separate leave type with its own entitlement in v1?
