# Step 27 — Reporting & automation

> **Goal:** Tenant admins and managers build reports and KPI dashboards over their own data, schedule and export them safely, automate routine work with no-code automations, and collect structured requests through custom forms with approvals.
> **Why now:** All core business modules (Steps 05–26) now publish read facades and domain events. Reporting and automation can only be built on top of stable facades and events, and they multiply the value of every earlier module. This step ends phase H, so rollback is tested at the gate.
> **Prerequisites:** Steps 00–26 ✅ · Master check passed
> **Modules touched:** Reporting (new), Automation (new), read facades of all modules, Approval engine, Notification, Inbox, Dashboard, Files, AI, Audit, Search
> **Ideas included:** I-32 (no-code automations), I-33 (forms builder), I-34 (approval engine, reused)
> **Module spec:** [05-modules/reporting-automation.md](../05-modules/reporting-automation.md) (written at kickoff)

---

## Scope

**In scope**

- **Report builder** over registered read facades (data sources): choose source, columns, filters, grouping, aggregates, sorting; save, share by permission
- **KPI dashboards**: tiles and charts from saved reports, placed in the dashboard framework (Step 04)
- **Scheduled email reports**: daily/weekly/monthly, recipients re-checked for permission at send time
- **Exports** CSV and XLSX with permission checks and audit
- **Privacy thresholds**: aggregates over people are shown only for groups with k ≥ 5; smaller groups are suppressed
- **Accessible charts** with a data-table fallback and text summary
- **No-code automations** (I-32): trigger → condition → action, templates, sandboxed execution, rate limits, loop detection, dry run, run history
- **Forms builder** (I-33): custom request forms with field types, validation, routing and approvals through the approval engine

**Out of scope (deferred)**

- Outbound webhooks and third-party actions in automations (Zapier/Make/n8n) → [Step 28](./step-28-integrations-api-sso.md)
- Public reporting API → [Step 28](./step-28-integrations-api-sso.md)
- Automation and report templates in a cross-tenant gallery → [Step 29](./step-29-saas-enterprise.md) (I-61)
- Custom code (scripts) in automations → not planned
- SQL access or BI connectors for tenants → backlog (`TODO(decision)`)
- Reports on individual productivity or per-person rankings → never (G17)

## Deliverables

1. The `Reporting` module with a data-source registry, report builder, dashboards, schedules and exports.
2. The `Automation` module with triggers, conditions, actions, templates, a sandboxed runner, dry run and run history.
3. The forms builder inside `Automation` with submissions routed to approvals and the Unified Inbox.
4. Screens `/reports`, `/reports/{id}`, `/dashboards/{id}`, `/automations`, `/automations/{id}/runs`, `/forms`, `/forms/{id}/submit`.
5. ADRs "Read facades as the only reporting data source" and "Automation sandbox and loop detection".

---

## Checklist

### P — Product & spec

- [ ] S27-P01 Module spec [reporting-automation.md](../05-modules/reporting-automation.md) written and reviewed (personas tenant admin, manager, HR, finance, form submitter; user stories; data-source catalogue; trigger/action catalogue; permissions; data; retention; AI skills; risks).
- [ ] S27-P02 Data-source catalogue agreed: each source names its module facade, fields, required permission, personal-data classification and whether person-level rows are allowed.
- [ ] S27-P03 Works council information sheet for Reporting & Automation generated and reviewed: no performance or behaviour monitoring, k ≥ 5 rule, which HR data can be reported and by whom.
- [ ] S27-P04 Legal review completed (external): co-determination for reports and automations touching employee data (§87(1) no. 6 BetrVG), privacy thresholds, export of personal data (to be reviewed).
- [ ] S27-P05 Starter templates agreed: at least 10 automations (for example "new employee in department X → assign onboarding course, book desk for day 1, create IT ticket") and 5 forms ("Werkzeug bestellen", "IT-Zugang beantragen", …), marked "Vorlage".

### B — Backend

- [ ] S27-B01 `DataSource` registry: modules register read facades with typed field metadata and a permission; Reporting never queries other modules' tables directly (Deptrac rule).
- [ ] S27-B02 `Report` (name, data source, columns, filters, grouping, aggregates, sort, visibility `private|shared`, shared with roles/teams) and a query compiler that translates the definition into facade calls with tenant scope and row-level permission filters.
- [ ] S27-B03 Privacy guard: any aggregate whose group contains fewer than 5 distinct people returns `suppressed` instead of a value; differencing attacks via overlapping filters are mitigated (minimum group size also applied to complements, to be reviewed).
- [ ] S27-B04 `Dashboard` and `DashboardTile` (report, chart type `bar|line|pie|number|table`, size, position) with sharing; tiles reuse the report query with caching (TTL ≤ 5 min, tenant- and permission-keyed).
- [ ] S27-B05 `ReportSchedule` (cron-like frequency, timezone Europe/Berlin default, recipients, format) executed by the worker; recipients are permission-checked at send time and removed if they lost access.
- [ ] S27-B06 Exports `POST /api/v1/reports/{id}/exports` (CSV, XLSX) as asynchronous jobs with a row limit, formula-injection escaping (`=`, `+`, `-`, `@`), a signed download link valid for 24 h and an audit event.
- [ ] S27-B07 `Automation` (trigger, conditions tree, ordered actions, status `draft|active|paused`, owner, run-as identity) with a validated JSON definition schema and versioning; activating requires `automation.automation.activate`.
- [ ] S27-B08 Trigger catalogue from domain events (for example `EmployeeStarted`, `TicketCreated`, `ExpenseClaimApproved`, `FormSubmitted`) and schedules; whistleblowing and other excluded events are never exposed.
- [ ] S27-B09 Action catalogue through module application services only (assign course, create task, create ticket, book desk, send notification, start approval); each action checks the run-as identity's permissions at execution time.
- [ ] S27-B10 Sandboxed runner: no arbitrary code, no network calls, expression language with an allowlist of functions, per-run timeout, per-automation and per-tenant rate limits (for example 100 runs/min, configurable).
- [ ] S27-B11 Loop detection: each run carries a causation chain; a chain depth > 5 or the same automation firing on its own output stops the run, pauses the automation and notifies the owner.
- [ ] S27-B12 Dry run `POST /api/v1/automations/{id}/dry-run` evaluates conditions against a sample event and returns the planned actions without side effects.
- [ ] S27-B13 `AutomationRun` history (trigger event ID, status `succeeded|failed|skipped|stopped`, per-action result, duration), retained for 90 days (configurable), with retry of failed runs.
- [ ] S27-B14 `Form` (fields: text, number, date, select, checkbox, file, person, location; validation; conditional visibility; audience), `FormSubmission` with routing rules and an optional approval flow (I-34); submissions emit `FormSubmitted`.
- [ ] S27-B15 Endpoints under `/api/v1/reports`, `/api/v1/dashboards`, `/api/v1/automations`, `/api/v1/forms` with pagination and DTOs; permissions `reporting.report.create`, `reporting.report.read`, `reporting.export.create`, `reporting.schedule.manage`, `automation.automation.manage`, `automation.automation.activate`, `automation.form.manage`, `automation.form.submit`.

### F — Frontend & design

- [ ] S27-F01 Report builder: step-by-step panel (source → columns → filters → grouping → visual) with a live preview limited to 100 rows; field labels in de/en from facade metadata.
- [ ] S27-F02 Charts from the design system (tokens only) with a visible "Show as table" toggle, a generated text summary, patterns or labels in addition to colour, and full keyboard navigation of data points.
- [ ] S27-F03 Suppressed values show "< 5" with an explanatory tooltip and help link, never an empty cell.
- [ ] S27-F04 Dashboard editor: add/resize/reorder tiles by keyboard and pointer, share dialog with roles/teams.
- [ ] S27-F05 Automation editor: trigger → conditions → actions as a vertical flow (not a free canvas), template picker, plain-language summary ("Wenn … dann …"), dry-run panel and run history with filters.
- [ ] S27-F06 Forms builder: field palette, drag and keyboard reordering, conditional logic, preview on mobile width, publish to an audience; submitter view at `/forms/{id}/submit` usable at 360 px.
- [ ] S27-F07 All screens have five states and complete de/en translations (`reporting.*`, `automation.*`); exports and schedules show progress and the result in notifications.

### A — AI

- [ ] S27-A01 Skill `automation.draft`: the user describes an automation in natural language; the AI returns a draft definition validated against the schema, shown in the editor as "KI-Entwurf"; it is never activated automatically (G20).
- [ ] S27-A02 Skill `reporting.report.draft`: drafts a report definition from a question, only using data sources the user can access (permission before prompt, G21).
- [ ] S27-A03 Prompt-injection tests: event payloads and form answers used as automation input cannot change automation definitions or trigger additional actions.

### S — Security & privacy

- [ ] S27-S01 Cross-tenant tests (404) for reports, dashboards, schedules, exports, automations, runs, forms and submissions.
- [ ] S27-S02 Permission tests (403): a shared report never reveals rows the viewer cannot see in the source module; automations cannot perform actions their run-as identity is not allowed to do.
- [ ] S27-S03 k ≥ 5 privacy threshold enforced server-side for every aggregate over people, including exports, schedules and dashboard tiles.
- [ ] S27-S04 Audit events for report sharing, exports (who, which report, row count), schedule changes, automation activation/pause/edit, failed loop detection and form publication.
- [ ] S27-S05 Report definitions, automation runs, form submissions and exports tagged `#[PersonalData]` where applicable, with retention; export files are deleted after 24 h.
- [ ] S27-S06 Data sources classified as HR, health or salary require dedicated permissions and are never available in shared dashboards for non-HR roles.

### T — Tests

- [ ] S27-T01 Unit tests: query compiler, privacy guard incl. complement attacks, expression evaluator, loop detection, rate limiter, form validation and conditional logic.
- [ ] S27-T02 API/functional tests for every endpoint: 2xx, 400/422, 401, 403, cross-tenant 404, 429 on automation rate limits.
- [ ] S27-T03 E2E `@step-27`: build a report "open tickets per queue" → add to a dashboard → schedule weekly email → export XLSX → audit entry visible.
- [ ] S27-T04 E2E `@step-27`: create an automation from the "new employee" template → dry run → activate → create an employee → onboarding course assigned, desk booked, IT ticket created; the run appears in history.
- [ ] S27-T05 E2E `@step-27`: publish the form "Werkzeug bestellen" → employee submits → approver approves in the Inbox → submitter notified.
- [ ] S27-T06 axe: 0 violations on all Reporting and Automation routes; chart table fallback verified with a screen reader.
- [ ] S27-T07 Performance: report preview over 100,000 rows ≤ 2 s p95; dashboard with 8 tiles ≤ 1.5 s p95 with cache warm.

### O — Ops & DevOps

- [ ] S27-O01 Separate worker queues for exports, schedules and automations with concurrency limits, dead-letter queues and alerts on failure rate.
- [ ] S27-O02 Kill switch per tenant and globally to pause all automations, documented in the runbook.
- [ ] S27-O03 Migrations reviewed and upgrade-tested from `step-26-done`.
- [ ] S27-O04 Phase H end: rollback to the previous release tested on staging.

### D — Docs

- [ ] S27-D01 Module spec, [module map](../02-architecture/module-map.md), glossary (data source, KPI, privacy threshold, automation, trigger, dry run, form), OpenAPI and CHANGELOG updated.
- [ ] S27-D02 ADRs "Read facades as the only reporting data source" and "Automation sandbox and loop detection" accepted.
- [ ] S27-D03 Developer guide "Registering a data source / trigger / action" for module authors.
- [ ] S27-D04 Tenant admin guide (de + en) and works council information sheet published; legal parts marked "(to be reviewed)".
- [ ] S27-D05 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-27`.

- [ ] S27-R01 Aggregates over fewer than 5 people are suppressed in UI, API, exports and scheduled reports.
- [ ] S27-R02 A shared report never shows rows the viewer cannot access in the source module.
- [ ] S27-R03 Exports require `reporting.export.create`, escape formula injection and write an audit event.
- [ ] S27-R04 Scheduled reports are not sent to recipients who lost permission.
- [ ] S27-R05 Every chart has a working table fallback and text summary.
- [ ] S27-R06 Automation loops are stopped at the configured depth and the automation is paused.
- [ ] S27-R07 Dry run produces no side effects.
- [ ] S27-R08 Automation actions are permission-checked against the run-as identity at execution time.
- [ ] S27-R09 Automation rate limits apply per automation and per tenant.
- [ ] S27-R10 Form submissions with an approval flow reach the approver's Inbox and notify the submitter of the decision.
- [ ] S27-R11 Excluded events (whistleblowing) never appear as triggers.

## Demo script

1. Build the report "Offene Tickets je Queue" and show the live preview; switch the chart to the table view and read the summary with a screen reader.
2. Build "Krankheitstage je Team" over a team of 3; show the value suppressed as "< 5".
3. Add both reports to a dashboard, schedule a weekly email and export XLSX; show the audit entry.
4. Describe an automation in natural language; review the AI draft; pick the "Neuer Mitarbeiter" template instead; dry run it.
5. Activate it and create a synthetic employee; show the course assignment, desk booking and IT ticket, then the run history.
6. Create an automation that triggers itself; show loop detection pausing it and the owner notification.
7. Publish the form "Werkzeug bestellen", submit it as an employee and approve it in the Inbox.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed, including the phase-end rollback test.
- External legal review (P04) completed and the works council information sheet is published.
- No report, export or schedule can bypass the k ≥ 5 threshold or source-module permissions, confirmed in the gate report.

## Open questions

- `TODO(decision)` Is k = 5 the right default, and may tenants raise (never lower) it (to be reviewed)?
- `TODO(decision)` Should automations run as the owner or as a dedicated service identity per tenant?
- `TODO(decision)` Default automation rate limits and run-history retention per plan?
- `TODO(decision)` Do we offer a read-only BI connector (for example for Power BI) later, and under which privacy controls?
- `TODO(decision)` Which data sources are person-level allowed for managers (to be reviewed with the works council)?
