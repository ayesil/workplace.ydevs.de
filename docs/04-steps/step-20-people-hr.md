# Step 20 — People & HR core

> **Goal:** HR teams keep restricted employee records, contracts and position history, employee documents, onboarding and offboarding journeys and the qualification matrix in one place. Access is minimal and every access is traceable, and nothing in the module can be used to score or monitor people.
> **Why now:** Steps 16–19 made working time, absence, resources and shifts reliable, and Step 08 introduced qualifications. HR is the next step because it builds on all of them: onboarding assigns courses, books desks and creates tasks, and offboarding returns equipment and revokes access. HR data is the most sensitive data so far. The VPS infrastructure (Step 13) gives us ClamAV, S3 and workers for it.
> **Prerequisites:** Steps 00–19 ✅ · Master check passed
> **Modules touched:** People (new), Organisation, Identity, Files, Learning, Resources, Work, Absence (read facade), Surveys, Notification, Audit, Dashboard, Search
> **Ideas included:** I-36 (onboarding journeys), I-37 (offboarding with access checklist), I-11 (qualification matrix, completion), I-53 (equipment link to offboarding), I-15 (works council information sheet)
> **Module spec:** [05-modules/people-hr.md](../05-modules/people-hr.md) (written at kickoff)

---

## Scope

**In scope**

- A restricted **employee record** (`EmployeeRecord`, Personalakte) that is stored separately from the general profile and directory (Organisation, Step 04)
- **Field-level permissions** through field groups (basic, contact-private, contract, documents, emergency contact)
- **Employment contracts** and **position history** (job title, department, manager, location, working-time model) with effective dates
- **Employee documents** with HR-only access, categories, versions and retention per category
- **Onboarding journeys** (I-36): templates with phases (before day 1, week 1, month 1, month 3) and tasks for HR, IT, the manager and a buddy
- **Offboarding journeys** (I-37): access revocation checklist, equipment return (Resources, Step 18), certificate preparation task, optional anonymous exit survey (Surveys, Step 12)
- **Qualification matrix** (I-11 completion): requirements per position or role, team matrix, gaps, expiry reminders and links to training
- **HR reports** that show only aggregates with k ≥ 5
- Probation and review reminders as **dates only** (no assessment content)
- The works council information sheet and a retention schedule based on German HR practice (to be reviewed)

**Out of scope (deferred)**

- Payroll calculation, salary and compensation data → not planned (rejected idea; exports for payroll preparation → [Step 26](./step-26-integrations-api-sso.md), I-64)
- Performance reviews, performance scoring, objectives, 9-box grids, risk or loyalty scoring → not planned (golden rules G17, G20)
- Disciplinary records (Abmahnungen) workflow → backlog, after legal review (`TODO(decision)`)
- Recruitment and the hand-over from candidate to employee → [Step 21](./step-21-careers.md)
- No-code automations on HR events → [Step 25](./step-25-reporting-automation.md)
- SCIM and HR-system sync → [Step 26](./step-26-integrations-api-sso.md)
- Employee self-service for changing bank or tax data → backlog (not stored in v1)

## Deliverables

1. The `People` module (backend + `features/people`) with employee records, contracts, positions, documents, journeys, the qualification matrix and HR reports.
2. An HR workspace (`/people`) for HR roles and a "My HR file" view for every employee (`/me/hr`).
3. Journey templates for onboarding and offboarding, including a seeded demo template for "Muster Maschinenbau GmbH".
4. The works council information sheet for People, generated from the module spec.
5. A retention schedule per HR document category (to be reviewed), executed by scheduled jobs.

---

## Checklist

### P — Product & spec

- [ ] S20-P01 Module spec [people-hr.md](../05-modules/people-hr.md) written and reviewed (personas HR manager, manager, employee, IT admin, buddy; user stories; acceptance criteria; field groups; permissions; data; retention; AI skills; risks).
- [ ] S20-P02 Works council information sheet for People generated from the module spec (data categories, purpose, who can access which field group, retention, explicit list of things the module **cannot** do) and reviewed by the product owner.
- [ ] S20-P03 Legal review completed (external): legal basis per data category, retention schedule per document category, separation of the employee record, employee access to their own file (to be reviewed). The results are recorded in the module spec.
- [ ] S20-P04 The record of processing for People lists the categories, purpose, legal basis (placeholder until P03), retention and recipients for every `#[PersonalData]` field.
- [ ] S20-P05 Field catalogue approved. Every field has a documented purpose (G15). Salary, bank details, tax ID, religion, health data and diagnosis fields are explicitly **not** in the catalogue.
- [ ] S20-P06 Field groups and the default role templates (`HR Manager`, `HR Assistant`, `Manager`, `IT Administrator`, `Employee`) are defined in a matrix: field group × role × read/write.
- [ ] S20-P07 Seeded onboarding and offboarding journey templates reviewed for German SMB practice (day 1 safety briefing, equipment handover, IT accounts).

### B — Backend

- [ ] S20-B01 `EmployeeRecord` aggregate (1:1 to `Membership`, own table, own permissions). The Organisation profile facade exposes **no** HR fields. A Deptrac rule forbids Organisation from reading People tables.
- [ ] S20-B02 Field-group permissions `people.record.read_basic`, `people.record.read_private_contact`, `people.record.read_emergency_contact`, `people.record.update` and a voter that filters the response DTO per field group (hidden fields are absent, not `null`).
- [ ] S20-B03 `EmploymentContract` (type: unlimited, fixed-term, mini-job, working student, apprentice, intern; start, end, probation end date, notice-period reference, weekly hours reference) with effective dating. Overlapping active contracts are rejected with 422.
- [ ] S20-B04 `PositionAssignment` history (job title, department, manager, location, working-time model) with `valid_from`/`valid_to`. A change creates a new row; history is never overwritten. It emits `PositionChanged`, and Organisation updates the directory from that event.
- [ ] S20-B05 Contract and position history endpoints: `GET/POST /api/v1/people/employees/{id}/contracts`, `GET/POST /api/v1/people/employees/{id}/positions`, with `version` + optimistic locking (409).
- [ ] S20-B06 `EmployeeDocument` with categories (`contract`, `certificate`, `training_proof`, `correspondence`, `other`), versions, upload through Files (ClamAV scan required before the file can be downloaded), and per-category retention. Downloads use short-lived signed URLs only.
- [ ] S20-B07 Document permissions `people.document.read`, `people.document.manage` and `people.document.read_own` (employee sees the categories the tenant marks as "visible to employee"). Each read writes an audit event `people.document.viewed`.
- [ ] S20-B08 `JourneyTemplate` (type onboarding/offboarding, phases, tasks with assignee role HR/IT/manager/buddy/employee, relative due date such as "start −5 days"). It is versioned; running journeys keep their template version.
- [ ] S20-B09 `OnboardingProcess` started by HR for an employee with a start date. Tasks are materialised with absolute due dates in the tenant timezone. Events: `OnboardingStarted`, `JourneyTaskCompleted`, `OnboardingCompleted`.
- [ ] S20-B10 Onboarding task types call other modules through facades only, and only after a human starts the journey: assign course (Learning), propose a day-1 desk booking (Resources), create an IT task (Work), add to an announcement audience (Communication).
- [ ] S20-B11 `OffboardingProcess` with the last working day. The checklist is built from facades: active memberships and roles (Identity/Organisation), lent equipment (Resources, I-53), open tasks and assigned tickets (Work, ServiceDesk), and upcoming shifts and bookings (Shifts, Resources).
- [ ] S20-B12 Access revocation is a confirmed task: HR or IT confirms "Revoke access on {date}" → a scheduled command deactivates the membership at the end of the last working day in the tenant timezone, ends sessions immediately and emits `AccessRevoked`. Nothing is revoked without a confirmed task.
- [ ] S20-B13 Qualification matrix: `QualificationRequirement` per position or role (from Learning qualification types, Step 08), `GET /api/v1/people/qualification-matrix?team=&department=` returns status per person × qualification (valid / expiring ≤ 90 days / expired / missing). Expiry reminders at 90/30/7 days go to the employee, the manager and HR.
- [ ] S20-B14 Probation end and review dates create reminder inbox items for HR and the manager only. They store no assessment, rating or free-text judgement field.
- [ ] S20-B15 HR reports `GET /api/v1/people/reports/{headcount|turnover|tenure|onboarding-completion|qualification-coverage}` return aggregates only. Cells with fewer than 5 people are suppressed, including complementary suppression so totals cannot reveal a suppressed cell.
- [ ] S20-B16 Retention jobs per document category and for records of former employees (configurable periods, defaults marked "to be reviewed"). Hard delete includes file versions, search entries and derived data, and writes a retention log entry.
- [ ] S20-B17 The employee can request an export of their own HR file (`GET /api/v1/me/hr/export`, JSON + PDF). It is connected to the GDPR tooling from Step 10.
- [ ] S20-B18 Every list endpoint uses cursor pagination and allowlisted sort/filter fields. Query-count assertions exist for the employee list, the matrix and the journey board.

### F — Frontend & design

- [ ] S20-F01 HR workspace `/people`: employee list (DataTable with department, location, status and journey filters, persisted in the URL) and employee detail tabs: Overview, Contracts, Positions, Documents, Journeys, Qualifications.
- [ ] S20-F02 Field groups the user may not read are not rendered. A `PermissionNotice` explains "Some fields are visible only to HR" without listing the field names.
- [ ] S20-F03 Contract and position history shown as a `Timeline` with effective dates, "current" badge and a diff for each change. Future-dated changes are clearly marked as scheduled.
- [ ] S20-F04 Document area with `FileDrop`, category selector, scan-status badge (pending/clean/blocked), version list and a confirmation dialog that names the document before deletion.
- [ ] S20-F05 Journey template editor: phases as columns, tasks with assignee role and relative due date, drag & drop with keyboard alternative, preview "as of start date 01.03.".
- [ ] S20-F06 Journey board for running processes (per phase, overdue highlighting with icon + text) and a personal "My onboarding" view for the new hire and buddy on mobile (360 px).
- [ ] S20-F07 Offboarding checklist screen: grouped by access, equipment, open work and documents, with each line's status and a single primary action "Offboarding abschließen" that is enabled only when all mandatory items are done or explicitly skipped with a reason.
- [ ] S20-F08 Qualification matrix: accessible grid (row and column headers, status by icon + text, not colour only), filters by team/location/qualification, a table export, and virtualisation above 100 rows.
- [ ] S20-F09 "My HR file" (`/me/hr`) shows the employee's own visible data, documents released to them, their journeys and qualifications, plus "Why do we store this?" explanations from the field catalogue.
- [ ] S20-F10 HR report screens use `Chart` with a table fallback, show "fewer than 5 — hidden" cells explicitly, and state the calculation, date range and included data.
- [ ] S20-F11 All screens have the five states and de/en translations (`people.*` namespace). Copy is reviewed for neutral, respectful HR wording.

### A — AI

- [ ] S20-A01 HR records, contracts and employee documents are **excluded** from all RAG indexes. A test proves that the assistant returns "not found" for HR content, even for HR users, in this step.
- [ ] S20-A02 Skill `people.journey_template.draft`: HR describes a role ("Lagerist in Werk 2") and receives a proposed journey template (phases and tasks). It never receives personal data and shows a `ProposedActionCard`; nothing is saved without confirmation.
- [ ] S20-A03 No AI skill reads, writes or evaluates employee records, documents, probation dates or reports. The AI Act classification ("employment — no AI decisions") is documented in the module spec.
- [ ] S20-A04 Eval set for `people.journey_template.draft` (≥ 30 synthetic cases) including injection attempts in the role description. The hard gates pass.

### S — Security & privacy

- [ ] S20-S01 Cross-tenant tests (404) for every new resource: records, contracts, positions, documents, journey templates, processes, tasks, requirements and reports.
- [ ] S20-S02 Permission tests (403) for each endpoint and for each field group: a manager does not see private contact data, IT sees only access-related offboarding tasks, an employee sees only their own file.
- [ ] S20-S03 A manager sees HR data only for their direct and indirect reports and only the field groups granted to the `Manager` role. Tested with a reorganisation (manager change) to prove access moves with the position history.
- [ ] S20-S04 Every People field is tagged `#[PersonalData]` with category and retention. Export and deletion tooling covers them, and the works council sheet is regenerated from the registry.
- [ ] S20-S05 Audit events for: record view (sensitive field groups), record update (changed field names only, no values), contract/position change, document upload/view/download/delete, journey start/complete, access revocation, report export. No values or document content in the payload.
- [ ] S20-S06 Employee documents are stored under a tenant-prefixed path with a separate storage prefix for HR; signed URLs expire in ≤ 5 minutes and are bound to user and tenant.
- [ ] S20-S07 HR data never appears in logs, error tracking, notifications, emails or push payloads ("A document was added to your HR file" without the name).
- [ ] S20-S08 Global search returns HR items only to holders of `people.record.read_basic`, and only basic fields are indexed. Tested with a restricted user and 20 sample queries.
- [ ] S20-S09 There is no feature that ranks, scores or compares individual employees. A review item in the gate report confirms that reports and matrix views offer no "sort by person score".

### T — Tests

- [ ] S20-T01 Unit tests: contract overlap rules, position effective dating, relative due-date calculation across DST and year end, matrix status calculation (valid/expiring/expired/missing), k ≥ 5 suppression incl. complementary suppression.
- [ ] S20-T02 Application tests for every handler: success, validation, permission, not found.
- [ ] S20-T03 API tests for every endpoint: 2xx, 400/422, 401, 403, cross-tenant 404, 409 on stale `version`.
- [ ] S20-T04 Integration test: access revocation runs at the end of the last working day in the tenant timezone, ends all sessions, and is idempotent when run twice.
- [ ] S20-T05 Integration test: retention job deletes expired documents including file versions and search entries, and keeps documents under legal hold flag (if set).
- [ ] S20-T06 Component tests for the field-group rendering, the matrix grid (keyboard navigation) and the offboarding checklist (five states).
- [ ] S20-T07 E2E `@step-20`: HR creates an employee record → starts onboarding → the new hire sees "My onboarding" on mobile → tasks completed → HR starts offboarding → equipment returned → access revoked on the last day.
- [ ] S20-T08 E2E `@step-20`: a manager opens a report's record and sees only permitted field groups; an employee opens `/me/hr` and downloads a released document.
- [ ] S20-T09 axe: 0 violations on all `/people` and `/me/hr` routes; visual baselines in light and dark mode.

### O — Ops & DevOps

- [ ] S20-O01 Migrations for all People tables reviewed (`tenant_id`-first indexes, unique `(tenant_id, membership_id)` on `employee_record`) and upgrade-tested from the `step-19-done` schema.
- [ ] S20-O02 Scheduler entries: access revocation (every 15 min), qualification reminders (daily), journey due-date reminders (daily), retention (nightly). All are chunked, idempotent and visible in the job dashboard.
- [ ] S20-O03 Seed: the demo tenant has 25 synthetic employees with contracts, positions, a running onboarding and a running offboarding, without real personal data.
- [ ] S20-O04 API p95 within budget on staging for the employee list, employee detail and qualification matrix (100 employees × 20 qualifications).

### D — Docs

- [ ] S20-D01 Module spec, module map, glossary (Personalakte, field group, journey, position history), OpenAPI and CHANGELOG updated.
- [ ] S20-D02 Works council information sheet for People published in `docs/05-modules/` and linked from the module spec.
- [ ] S20-D03 Retention schedule per HR document category documented and marked "(to be reviewed)" until the legal review in P03 confirms it.
- [ ] S20-D04 Admin guide: setting up field groups, journey templates and qualification requirements (de + en).
- [ ] S20-D05 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-20`.

- [ ] S20-R01 The Organisation profile and directory API never return HR field groups (contract, private contact, emergency contact) for any role.
- [ ] S20-R02 A user without `people.record.read_basic` gets 403 on `/api/v1/people/employees/{id}`; another tenant's employee returns 404.
- [ ] S20-R03 Field-group filtering: a `Manager` response for a direct report never contains private contact or emergency contact fields.
- [ ] S20-R04 Position and contract history is append-only: an update creates a new effective-dated row and the previous row is unchanged.
- [ ] S20-R05 Employee documents are downloadable only through a signed URL that expires and is bound to user and tenant; a direct storage path returns 404.
- [ ] S20-R06 HR reports never return a cell with fewer than 5 people, and the totals do not allow a suppressed cell to be derived.
- [ ] S20-R07 Offboarding access revocation deactivates the membership and ends all sessions at the scheduled time, and never runs without a confirmed task.
- [ ] S20-R08 The AI assistant returns "not found" for HR record and HR document content.
- [ ] S20-R09 Viewing or downloading an employee document writes an audit event without document content.
- [ ] S20-R10 The qualification matrix shows expiring and expired qualifications correctly, and the 90/30/7-day reminders are sent once each.

## Demo script

1. As HR, create the employee record for a synthetic new hire "Jana Beispiel" (Lager, Werk 2), add a fixed-term contract and a position.
2. Start onboarding from the "Lager — gewerblich" template; show the generated tasks with absolute dates, the proposed day-1 desk and the assigned safety briefing course.
3. Switch to Jana on a phone (360 px): "My onboarding" shows week-1 tasks; complete one.
4. As her manager, open her record: private contact and emergency contact are not visible; the permission notice explains why.
5. Open the qualification matrix for Werk 2: forklift licence expiring in 25 days for one person; show the reminder in the inbox.
6. Start offboarding for another synthetic employee: show lent laptop (Resources), open tasks, active roles; confirm access revocation for the last day; run the scheduler in the demo → membership deactivated, sessions ended.
7. Open the headcount report by department: a department with 3 people is shown as "fewer than 5 — hidden".
8. Open the audit log: document view, contract change and access revocation are listed without content.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- The external legal review (P03) is completed, and its findings are applied or recorded as `TODO(decision)`.
- The works council information sheet is published and matches the implemented field groups.
- No feature in People can rank, score or monitor individual employees (confirmed in the gate report).

## Open questions

- `TODO(decision)` Default retention periods per HR document category and for records of former employees (to be reviewed in the external legal review).
- `TODO(decision)` Should employees see their complete file by default, or only categories the tenant releases (to be reviewed)?
- `TODO(decision)` Is an emergency contact field offered at all, and if so, only behind a tenant opt-in with a documented need?
- `TODO(decision)` Disciplinary records (Abmahnungen): out of scope for v1, or a restricted document category with its own retention (to be reviewed)?
- `TODO(decision)` Should the onboarding hand-over from Careers (Step 21) create the employee record automatically after human confirmation, or only prefill a draft?
