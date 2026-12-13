# Step 18 — Time tracking

> **Goal:** Employees record working time (Arbeitszeit) and book time to projects and tickets in seconds — also offline on their phone — while a configurable rule engine flags working-time rule violations, corrections stay auditable, and a reusable approval engine handles approvals without any surveillance.
> **Why now:** Tasks/projects (Step 12) and tickets (Step 16) now exist as booking targets, and workers from Step 13 run rule checks and sync. The approval engine (I-34) built here is reused by Absence (Step 19), Expenses (Step 26) and Finance offers (Step 25).
> **Prerequisites:** Steps 00–17 ✅ · Master check passed
> **Modules touched:** TimeTracking (new), Approval engine (new shared component, `src/Approval` or Platform), Organisation (read facade: contracts/working-time models, managers), Work (project/task facade), ServiceDesk (ticket facade + `TicketClosed` listener), Notification, Inbox, Dashboard, Audit, Tenant (settings)
> **Ideas included:** I-05 Offline-capable PWA (clock-in part), I-34 Approval engine, I-23 (remaining part: "suggest a time booking" after ticket work)
> **Module spec:** [05-modules/time-tracking.md](../05-modules/time-tracking.md) (written at kickoff)

---

## Scope

**In scope**

- Clock in / clock out, breaks (manual and automatic deduction rules), multiple segments per day, manual entries where allowed
- Working-time models per employee (target hours, weekly days, flexitime account) from Organisation
- Configurable working-time rule engine (ArbZG-oriented rules: daily maximum, rest periods, break requirements, Sunday/holiday work flags) — **rules and defaults to be reviewed**
- Corrections with reason, before/after values and full audit trail; approval when required
- Booking time to projects/tasks (Work) and tickets (ServiceDesk), billable flag
- Timesheets (week/month), submission and approval
- Generic approval engine (I-34): single, sequential, parallel, delegation, out-of-office substitution — built here for reuse
- Offline PWA clock-in (I-05) with background sync and documented conflict rules
- Exports (CSV/XLSX, DATEV-compatible format `TODO(decision)`), payroll-ready monthly summary
- Works council information sheet and explicit no-surveillance guarantees

**Out of scope (deferred)**

- Leave, sickness and holidays as absences → Step 19
- Shift plans and kiosk/terminal clock-in (shared devices, badges) → Step 21
- Payroll calculation and salary data → Step 22 / external payroll
- Invoicing booked time → Step 25
- Geofencing / GPS-based clock-in → not planned (G17)
- Automatic time capture from app activity → not planned (G17)

## Deliverables

1. TimeTracking module (`src/TimeTracking`): time entries, breaks, working-time accounts, rule engine, corrections, bookings, timesheets, exports.
2. Approval engine (`src/Approval`): approval definitions, instances, steps, delegations, substitutions; public facade + events for other modules.
3. Clock widget (header + dashboard + PWA home-screen shortcut) with offline queue and sync.
4. Timesheet, booking and approval UIs; manager team overview (approval-focused, no live tracking).
5. Works council information sheet and employee privacy notice "Was wird über meine Arbeitszeit gespeichert?".

---

## Checklist

### P — Product & spec

- [ ] S18-P01 Module spec [time-tracking.md](../05-modules/time-tracking.md) written and reviewed (personas, user stories, acceptance criteria, permissions, data, retention, AI skills, risks).
- [ ] S18-P02 Works council information sheet: data stored (time segments, breaks, bookings, corrections), purposes (legal recording duty, payroll, project billing), who sees what (employee, manager for approvals, HR, payroll export), retention, explicit statement "no live location, no activity tracking, no individual productivity scores, managers do not see real-time clock status unless the tenant enables a team presence view with works council agreement".
- [ ] S18-P03 Rule catalogue drafted with legal references as configurable rules (max daily hours, average over reference period, 11 h rest period, break after 6 h/9 h, Sunday/holiday flags, youth protection variants) — all marked (to be reviewed) by a labour-law expert; the product claims "supports", never "guarantees compliance".
- [ ] S18-P04 Correction policy: who may correct what, within which period, when approval is required, and the evidence kept (before/after, reason, actor).
- [ ] S18-P05 Approval engine spec: definitions (single, sequential, parallel any/all), delegation, out-of-office substitution, escalation timeout, reuse contract for Steps 19, 25, 26.
- [ ] S18-P06 Offline conflict rules defined (see S18-B15) and reviewed with the product owner.
- [ ] S18-P07 Retention for time records defined per tenant (`TODO(decision)` default, e.g. statutory minimum period to be reviewed) and for bookings used in invoicing.
- [ ] S18-P08 Glossary entries: Working time (Arbeitszeit), Time entry (Zeiteintrag), Break (Pause), Booking (Buchung), Timesheet (Stundenzettel), Flexitime account (Gleitzeitkonto), Correction (Korrektur), Approval (Genehmigung), Substitute (Vertretung).

### B — Backend

- [ ] S18-B01 Entities `TimeEntry` (user, started_at, ended_at, source `web|pwa|offline|manual|correction`, timezone, client_entry_id), `Break`, `WorkingTimeAccount`, `TimeBooking` (target type `project|task|ticket`, target id, minutes, billable, note), `Timesheet` (period, status), `TimeCorrection`, `RuleViolation` — all `TenantOwned`, UUIDv7, indexes starting with `tenant_id`.
- [ ] S18-B02 Approval entities `ApprovalDefinition`, `ApprovalInstance`, `ApprovalStep`, `ApprovalDecision`, `ApprovalDelegation`, `Substitution` — generic subject reference (`subject_type`, `subject_id`), no dependency on TimeTracking (Deptrac).
- [ ] S18-B03 Permissions: `timetracking.entry.record_own`, `timetracking.entry.edit_own`, `timetracking.entry.view_team`, `timetracking.entry.correct_team`, `timetracking.booking.create`, `timetracking.timesheet.approve`, `timetracking.rules.manage`, `timetracking.export.run`, `timetracking.settings.manage`, `approval.definition.manage`, `approval.request.decide`, `approval.delegation.manage`.
- [ ] S18-B04 Voters: employees see only their own entries; managers see entries of their direct reports only for approval purposes; HR/payroll via explicit permission; all others 404.
- [ ] S18-B05 Endpoints: `POST /api/v1/timetracking/clock/in`, `POST …/clock/out`, `POST …/clock/break/start|end`, `GET /api/v1/timetracking/entries?from=&to=`, `POST/PATCH/DELETE …/entries/{id}`, `GET/POST …/bookings`, `GET …/timesheets/{period}`, `POST …/timesheets/{period}/submit`.
- [ ] S18-B06 Clock state machine enforced in the domain: no double clock-in, break only while clocked in, clock-out closes open break; server time authoritative, client time stored only for offline entries.
- [ ] S18-B07 Rule engine: rules as configurable, versioned strategy objects per tenant/working-time model; evaluated on entry change and daily by worker; produce `RuleViolation` (severity `info|warning|violation`) — never block saving the true worked time.
- [ ] S18-B08 Correction endpoint `POST /api/v1/timetracking/entries/{id}/corrections` stores before/after/reason; original never overwritten (append-only history); triggers approval if policy requires.
- [ ] S18-B09 Bookings validated against target permissions via Work/ServiceDesk facades; sum of bookings per day may not exceed recorded working time unless the tenant allows it; billable flag defaults from project/queue.
- [ ] S18-B10 `TicketClosed` listener creates an Inbox suggestion "Zeit buchen?" for agents who worked on the ticket (no automatic booking).
- [ ] S18-B11 Approval engine API: `POST /api/v1/approvals` (internal facade only), `GET /api/v1/approvals/pending`, `POST /api/v1/approvals/{id}/decide` (approve/reject + comment), `PUT /api/v1/approvals/delegations`, `PUT /api/v1/approvals/substitutions`.
- [ ] S18-B12 Approval modes implemented and unit-tested: single, sequential (ordered steps), parallel `all`/`any`, delegation (explicit, time-boxed), out-of-office substitution (automatic routing to substitute), escalation after timeout; self-approval forbidden.
- [ ] S18-B13 Approval events via outbox: `ApprovalRequested`, `ApprovalStepDecided`, `ApprovalCompleted`, `ApprovalRejected`, `ApprovalDelegated`; subject modules react through listeners only.
- [ ] S18-B14 Offline sync endpoint `POST /api/v1/timetracking/sync` accepting a batch of client events with `client_entry_id` (idempotent), device clock offset and sequence numbers.
- [ ] S18-B15 Conflict rules implemented: duplicate events ignored; overlapping segments → server keeps both and creates a `conflict` flag for the employee to resolve; events older than N days (`TODO(decision)`) require correction approval; locked (approved) periods reject sync with a clear reason.
- [ ] S18-B16 Timesheet locking: approved periods are read-only; changes only via correction + new approval.
- [ ] S18-B17 Exports: `POST /api/v1/timetracking/exports` (async job) CSV/XLSX per period/team; DATEV-compatible layout `TODO(decision)`; download via signed URL; formulas escaped (CSV injection protection).
- [ ] S18-B18 Domain events: `ClockedIn`, `ClockedOut`, `TimeEntryCorrected`, `RuleViolationDetected`, `TimeBooked`, `TimesheetSubmitted`, `TimesheetApproved`.

### F — Frontend & design

- [ ] S18-F01 Routes `/time` (my day/week), `/time/timesheets/:period`, `/time/bookings`, `/time/team` (approvals), `/approvals`, `/time/settings/*`.
- [ ] S18-F02 Clock widget in header and dashboard: one primary action ("Einstempeln" / "Ausstempeln"), break toggle, running duration; works with keyboard and `⌘K` ("Einstempeln").
- [ ] S18-F03 PWA offline clock-in: service worker queues events in IndexedDB, UI shows "Offline gespeichert – wird synchronisiert" with icon + text, sync on reconnect, conflict resolution dialog.
- [ ] S18-F04 Week view with segments, breaks, bookings and rule hints (`warning`/`violation` shown with icon + text + explanation, not colour only); quick booking from recent projects/tickets.
- [ ] S18-F05 Correction dialog with required reason, before/after preview and approval notice.
- [ ] S18-F06 Approval inbox (generic, reusable component) with filters, bulk approve, delegation/substitution settings; items also appear in the Unified Inbox.
- [ ] S18-F07 Five states for every view: skeleton, helpful empty ("Noch keine Zeiten diese Woche"), recoverable error, success, permission-limited (locked timesheet read-only).
- [ ] S18-F08 Accessibility WCAG 2.2 AA (axe + screen-reader pass): time inputs accessible, durations announced in words, focus management in dialogs.
- [ ] S18-F09 Mobile (360 px): clock in/out and booking in ≤ 2 taps from the home-screen shortcut; 44×44 px targets.
- [ ] S18-F10 de and en translations complete (namespaces `timetracking`, `approval`), German duration formats ("7 Std. 30 Min."), ICU plurals.

### A — AI

- [ ] S18-A01 Booking suggestion (I-23 remainder): after ticket/task work, AI may suggest target and duration from the user's own recent activity in Workplace (tickets replied to, tasks moved) — shown as suggestion, booked only on confirmation; no data from other users.
- [ ] S18-A02 No AI evaluates, scores or ranks employees' working time; AI never approves, rejects or corrects time records (G20) — enforced by AI tool allowlist test.
- [ ] S18-A03 Time records are excluded from RAG indexes (permission test).

### S — Security & privacy

- [ ] S18-S01 Cross-tenant tests for every new resource (entry, break, booking, timesheet, correction, violation, account, approval definition/instance/decision, delegation, export): other tenant's ID → 404.
- [ ] S18-S02 Permission tests: every endpoint returns 403 without its permission; a manager cannot see entries of non-reports (404); self-approval is rejected.
- [ ] S18-S03 `#[PersonalData]` on all time data with retention; "Meine Daten" export includes own time records; deletion respects statutory retention (to be reviewed) and anonymises after it.
- [ ] S18-S04 Audit events (no content beyond IDs/fields changed): corrections, approvals/rejections, delegations, substitutions, rule configuration changes, exports, timesheet unlocks.
- [ ] S18-S05 No-surveillance tests: no endpoint exposes live clock status of others unless the tenant team-presence flag is on; no IP/location/device fingerprint is stored with entries (schema architecture test).
- [ ] S18-S06 Offline queue in IndexedDB holds only the minimum (timestamps, type, client IDs) and is cleared on logout.

### T — Tests

- [ ] S18-T01 Domain unit tests: clock state machine, break deduction, each rule (boundary cases, night shifts across midnight, DST switch), correction history, approval modes incl. delegation/substitution/escalation (Infection MSI ≥ 80 %).
- [ ] S18-T02 API tests for every endpoint: 2xx, 422 with field paths, 401, 403, 404, cross-tenant 404, 409 on locked period and double clock-in.
- [ ] S18-T03 Offline sync tests: duplicate batches idempotent, overlapping segments flagged, locked periods rejected, out-of-order delivery handled.
- [ ] S18-T04 Approval engine contract tests usable by Steps 19/25/26 (generic subject fixture).
- [ ] S18-T05 Component tests for clock widget, week view, correction dialog and approval inbox in all five states.
- [ ] S18-T06 E2E tagged `@step-18`: clock in on mobile offline → reconnect → sync; book to ticket; submit timesheet; manager approves via substitute; correction with approval; export; Chromium, WebKit, mobile viewport, axe.
- [ ] S18-T07 Performance: month view for 200 employees (manager/HR export) within API p95 budget; rule evaluation job for 1 000 employees < 2 min.

### O — Ops & DevOps

- [ ] S18-O01 Daily rule evaluation, escalation and export jobs on workers, visible in `/health/ready`; failures alert.
- [ ] S18-O02 Service worker versioning and update prompt; offline queue survives app update (migration test).
- [ ] S18-O03 Feature entitlement `timetracking` registered: disabled → navigation, widgets and APIs 404; approval engine stays available to other modules.
- [ ] S18-O04 Demo tenant seeded with synthetic working-time models, entries, bookings and approvals.

### D — Docs

- [ ] S18-D01 Module spec, module map (new Approval component + dependencies), glossary, OpenAPI and CHANGELOG updated.
- [ ] S18-D02 ADR "Generic approval engine" written (placement, subject contract, reuse rules).
- [ ] S18-D03 Works council sheet, employee privacy notice and admin guide for rules (with "to be reviewed" legal disclaimer) published (de/en).
- [ ] S18-D04 [PROGRESS.md](./PROGRESS.md) updated and gate report written.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-18`.

- [ ] S18-R01 Cross-tenant access to any time tracking or approval resource returns 404.
- [ ] S18-R02 Employees see only their own entries; managers only their reports' entries for approval; others get 404.
- [ ] S18-R03 Corrections never overwrite the original; history shows before/after, reason and actor.
- [ ] S18-R04 Offline clock events sync idempotently; overlaps are flagged, not silently merged.
- [ ] S18-R05 Approved periods are locked; sync and edits are rejected with 409.
- [ ] S18-R06 Rule engine fixed-clock cases (max hours, rest period, breaks) produce the expected violations.
- [ ] S18-R07 Approval modes (single, sequential, parallel, delegation, substitution) complete correctly; self-approval is rejected.
- [ ] S18-R08 No API exposes location, IP or live clock status of other employees (unless the tenant flag is enabled).
- [ ] S18-R09 AI never books, approves or corrects time without explicit user confirmation.
- [ ] S18-R10 CSV exports escape formula characters.

## Demo script

1. As Mehmet (demo tenant "Muster Maschinenbau GmbH") on a 360 px phone, set airplane mode, tap the home-screen shortcut and clock in → "Offline gespeichert"; reconnect → synced.
2. Start and end a break; clock out after 10 h 30 min → rule hint "Tägliche Höchstarbeitszeit überschritten (zu prüfen)" with explanation.
3. Book 2 h to ticket `T-2026-000123` from the "Zeit buchen?" suggestion; confirm the AI-suggested duration.
4. Correct yesterday's clock-out with a reason → approval requested; show the before/after history.
5. Submit the week's timesheet; manager Anna is out of office → substitute approves; timesheet becomes locked.
6. HR runs the monthly export; show escaped CSV and audit entries.
7. Show the works council sheet and the employee privacy notice.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- The approval engine has a documented, tested contract ready for reuse in Steps 19, 25 and 26.
- Rule catalogue and defaults reviewed or clearly marked "to be reviewed" in product and docs.

## Open questions

- `TODO(decision)` Default rule set and parameters per working-time model (to be reviewed by a labour-law expert).
- `TODO(decision)` Retention period for working-time records (statutory duty, to be reviewed).
- `TODO(decision)` DATEV-compatible export format or generic CSV only in v1?
- `TODO(decision)` Maximum age of offline events before correction approval is required.
- `TODO(decision)` Optional team presence view ("wer ist eingestempelt") — offer at all, and only with works council agreement?
- `TODO(decision)` Placement of the approval engine: own module `src/Approval` vs. Platform kernel component.
