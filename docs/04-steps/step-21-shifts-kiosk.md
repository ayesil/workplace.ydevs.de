# Step 21 — Shift planning & kiosk mode

> **Goal:** Planners build fair, rule-checked shift rotas from templates and publish them, employees see their shifts, swap them and pick up open shifts, and frontline staff without a desk use a shared kiosk with badge + PIN to clock in, read today's announcements and acknowledge safety instructions.
> **Why now:** Shifts depend on working-time rules and clock-in from Time tracking (Step 18), absences from Step 19 and qualifications from Learning (Step 08). The visitor kiosk in Step 20 proved the device-registration pattern; Step 21 extends it into a full employee terminal. Step 22 (People & HR) then builds on complete working-time, absence, resource and shift data.
> **Prerequisites:** Steps 00–20 ✅ · Master check passed
> **Modules touched:** Shifts (new), TimeTracking (clock-in, ArbZG rules), Absence (read facade), Learning (qualifications, Unterweisungen), Communication (announcements), Identity (kiosk sessions, badges), Organisation, Notification, Inbox, Dashboard, Audit
> **Ideas included:** I-02 (kiosk / terminal mode), I-15 (works council information sheet for Shifts & kiosk)
> **Module spec:** [05-modules/shifts-kiosk.md](../05-modules/shifts-kiosk.md) (written at kickoff)

---

## Scope

**In scope**

- **Shift templates** (Früh/Spät/Nacht, start, end, breaks, location, required qualifications, headcount)
- **Rota planning** per team/location and week with drag & drop, copy week and pattern repetition
- **Rule checks**: rest period between shifts, maximum daily working time, breaks, required qualifications, absences, availability — based on Step 18 ArbZG rules (to be reviewed)
- **Publishing** with notification and change tracking after publication
- **Shift swaps** (peer-to-peer with planner approval) and **open shifts** that qualified employees can claim
- **Availability** and preferences entered by employees (unavailable / preferred), not mandatory
- **Integration**: absences block planning, published shifts create planned working time; clock-in compares against the plan
- **Kiosk/terminal mode** (I-02): registered devices, badge login via QR or NFC + PIN, auto-logout after 30 s, large-touch UI
- On the kiosk: clock in/out, own shift plan, **daily announcements** and **Unterweisung acknowledgement**

**Out of scope (deferred)**

- Automatic AI rota generation / optimisation solver → backlog (AI may only suggest, see A section)
- Shift allowances, surcharges (Zuschläge) and payroll export → [Step 28](./step-28-integrations-api-sso.md)
- HR employee record and contract-based working-time models → [Step 22](./step-22-people-hr.md)
- Hardware time clocks from third-party vendors, door access → [Step 28](./step-28-integrations-api-sso.md)
- Staffing analytics dashboards → [Step 27](./step-27-reporting-automation.md)
- Biometric login (fingerprint, face) → not planned (special-category data, G15)

## Deliverables

1. The `Shifts` module (backend + `features/shifts`) with templates, rotas, rule engine, swaps, open shifts and availability.
2. Planner workspace (`/shifts/plan`) and employee views "My shifts" (`/shifts`) and "Open shifts".
3. Kiosk mode (`/kiosk`) with device registration, badge + PIN login and the kiosk home (clock, shifts, announcements, acknowledgements).
4. Badge management for admins (issue, print QR, register NFC UID, revoke).
5. The works council information sheet for Shifts & kiosk, generated from the module spec.

---

## Checklist

### P — Product & spec

- [ ] S21-P01 Module spec [shifts-kiosk.md](../05-modules/shifts-kiosk.md) written and reviewed (personas shift planner, team lead, frontline employee, kiosk admin, works council; user stories; acceptance criteria; permissions; data; retention; AI skills; risks).
- [ ] S21-P02 Works council information sheet for Shifts & kiosk generated from the module spec (data categories, purpose, publication deadlines, swap rules, kiosk data, retention, explicit list of things the module **cannot** do: no camera, no biometric data, no location, no performance ranking) and reviewed by the product owner.
- [ ] S21-P03 Rule catalogue documented with configurable defaults: rest period (11 h), max daily hours, break rules, minimum notice before publishing changes, night work (to be reviewed). Each rule has severity `block` or `warn`.
- [ ] S21-P04 Kiosk security concept reviewed: device registration, badge + PIN as two factors, PIN policy, lockout, 30 s auto-logout, what is shown on a shared screen.
- [ ] S21-P05 Co-determination note: publishing and changing rotas may require works council agreement; the product supports an optional "works council approval" step before publishing (to be reviewed).

### B — Backend

- [ ] S21-B01 `ShiftTemplate` (name, start/end time, crosses midnight, breaks, location, required qualification types, default headcount, colour token) with `GET/POST/PATCH /api/v1/shifts/templates` under `shifts.template.manage`.
- [ ] S21-B02 `Rota` per team/location and period (status draft/in_review/published, `version`) and `Shift` (template, date, start/end in tenant timezone, assignee or open, required qualifications) with `GET/POST/PATCH /api/v1/shifts/rotas` and `/api/v1/shifts/rotas/{id}/shifts` under `shifts.rota.plan`.
- [ ] S21-B03 Rule engine `ShiftRuleChecker` (pure domain service) validates rest period, max daily hours, breaks, qualification validity on the shift date (Learning facade), absence (Absence facade), availability and double assignment; returns violations with rule code and severity.
- [ ] S21-B04 `POST /api/v1/shifts/rotas/{id}/validate` returns all violations; publishing with any `block` violation returns 422; `warn` violations require an explicit acknowledgement stored with the publication.
- [ ] S21-B05 `POST /api/v1/shifts/rotas/{id}/publish` creates an immutable `RotaPublication` snapshot, emits `RotaPublished`, notifies affected employees; later changes emit `ShiftChangedAfterPublication` and notify the assignee.
- [ ] S21-B06 Copy week and repeat pattern (`POST /api/v1/shifts/rotas/{id}/copy`) run the rule engine on the result and never skip absences.
- [ ] S21-B07 `Availability` (date/time range, type unavailable/preferred, optional recurring weekly) set by the employee only via `/api/v1/me/shifts/availability`; planners see it but cannot edit it.
- [ ] S21-B08 `ShiftSwapRequest` (offering shift, target employee or "anyone qualified", status, `version`): the counterpart accepts, the planner approves via the Step 18 approval engine; the rule engine runs for both people before approval.
- [ ] S21-B09 Open shifts: `POST /api/v1/shifts/{id}/claim` by qualified, available employees; first valid claim wins (concurrency-safe), or planner-approval mode per tenant.
- [ ] S21-B10 Integration: `LeaveApproved` (Step 19) flags conflicting published shifts for the planner; published shifts create planned working time in TimeTracking; clock-in deviations from the plan are shown to the planner without any score.
- [ ] S21-B11 `KioskDevice` registration: an admin creates a one-time code, the device exchanges it for a long-lived device credential bound to tenant and location (`shifts.kiosk.manage`); devices can be revoked instantly.
- [ ] S21-B12 `Badge` (type QR/NFC, opaque random identifier, assigned membership, status active/revoked) and per-user kiosk PIN (Argon2id hashed, 4–6 digits per policy); `POST /api/v1/kiosk/sessions` requires device credential + badge + PIN.
- [ ] S21-B13 Kiosk sessions are short-lived (≤ 60 s token, server-side idle expiry 30 s), scoped to the permission set `kiosk.*` only (clock, own shifts, announcements, acknowledgements); 5 failed PIN attempts lock the badge for 15 min.
- [ ] S21-B14 Kiosk endpoints: `POST /api/v1/kiosk/clock-in|clock-out` (via TimeTracking facade, idempotency key), `GET /api/v1/kiosk/me/shifts`, `GET /api/v1/kiosk/announcements/today`, `POST /api/v1/kiosk/acknowledgements`.
- [ ] S21-B15 Unterweisung acknowledgement on the kiosk records the Learning assignment, document version, timestamp and device ID, and emits `InstructionAcknowledged` (Step 08 completion logic reused).
- [ ] S21-B16 All lists cursor-paginated with allowlisted filters; rota week view for 50 people × 7 days loads with ≤ 10 queries (query-count assertion).

### F — Frontend & design

- [ ] S21-F01 Planner view (`/shifts/plan`): week grid people × days, drag & drop of templates with a keyboard alternative (select cell → choose template), open-shift row, headcount per shift and day.
- [ ] S21-F02 Inline rule violations on cells with icon + text and a violations panel grouped by severity; absences and unavailability shown in the grid; nothing relies on colour only.
- [ ] S21-F03 Publish dialog: summary of changes since last publication, `warn` acknowledgements, single primary action "Veröffentlichen".
- [ ] S21-F04 "My shifts" (`/shifts`) on mobile (360 px): list and week view, swap request, availability editor, open shifts with "Übernehmen".
- [ ] S21-F05 Swap flow: choose shift → choose colleague or "anyone qualified" → status tracking; Inbox items for counterpart and planner.
- [ ] S21-F06 Kiosk UI: full-screen, touch targets ≥ 64 px, high-contrast theme, numeric PIN pad with screen-reader labels, visible 30 s countdown before auto-logout, no browser chrome navigation.
- [ ] S21-F07 Kiosk home: one primary action (clock in or clock out depending on state), today's and next shifts, today's announcements, open Unterweisungen with "Gelesen und verstanden"; confirmation screens readable at 2 m.
- [ ] S21-F08 Admin screens for kiosk devices and badges: register device, revoke, issue badge, print QR badge sheet, register NFC UID via Web NFC where supported (with manual entry fallback).
- [ ] S21-F09 All screens have the five states, de/en translations (`shifts.*`, `kiosk.*` namespaces), axe 0 violations, and the kiosk works offline-tolerant (clear error and retry, no silent loss of clock events).

### A — AI

- [ ] S21-A01 Skill `shifts.rota.suggest_fill` proposes assignees for open shifts that satisfy all `block` rules, shown as a `ProposedActionCard`; nothing is assigned or published without the planner's confirmation (G20). It never uses performance, sickness history or any score.
- [ ] S21-A02 No AI on the kiosk. Eval set for `shifts.rota.suggest_fill` (≥ 30 synthetic cases incl. rest-period traps and injection attempts in shift notes) passes the hard gates; 0 suggestions violate a `block` rule.

### S — Security & privacy

- [ ] S21-S01 Cross-tenant tests (404) for every new resource: templates, rotas, shifts, publications, availability, swaps, kiosk devices, badges, kiosk sessions.
- [ ] S21-S02 Permission tests (403) for every endpoint: employees cannot plan or publish, planners cannot edit availability or PINs, kiosk sessions cannot call any non-kiosk endpoint, a revoked device or badge is rejected immediately.
- [ ] S21-S03 Badge identifiers are opaque random values (no personal data encoded); PINs are hashed and never logged or returned; brute-force lockout and rate limiting per device and badge tested.
- [ ] S21-S04 Kiosk screens show only the logged-in person's data and today's announcements; the idle screen shows no names; a session ends after 30 s idle and after every completed action.
- [ ] S21-S05 Every personal field (assignments, availability, swaps, badge assignment, kiosk session log) is tagged `#[PersonalData]` with category and retention; export and deletion tooling covers them.
- [ ] S21-S06 Audit events for: rota publish and post-publication changes, warn-acknowledgement, swap approve/reject, device register/revoke, badge issue/revoke, PIN reset, kiosk lockout, acknowledgement on kiosk. No PINs or badge secrets in payloads.

### T — Tests

- [ ] S21-T01 Unit tests: rule engine (rest period across midnight, DST change night shifts, qualification expiring on shift date, absence overlap, double assignment).
- [ ] S21-T02 Application tests for every handler: success, validation, permission, not found.
- [ ] S21-T03 API tests for every endpoint: 2xx, 400/422, 401, 403, cross-tenant 404, 409 on stale `version`; idempotent kiosk clock-in (same key twice → one event).
- [ ] S21-T04 Concurrency test: 10 parallel claims for one open shift → exactly one assignment.
- [ ] S21-T05 Component tests: planner grid keyboard operation, PIN pad, auto-logout countdown, five states.
- [ ] S21-T06 E2E `@step-21`: planner builds a week from templates → a rest-period violation blocks publishing → fix → publish → employee sees shifts on mobile → swap approved by planner.
- [ ] S21-T07 E2E `@step-21`: on a registered kiosk, badge + PIN login → clock in → acknowledge an Unterweisung → auto-logout after 30 s; revoked badge is rejected.

### O — Ops & DevOps

- [ ] S21-O01 Migrations reviewed (`tenant_id`-first indexes, unique `(tenant_id, badge_identifier_hash)`) and upgrade-tested from the `step-20-done` schema.
- [ ] S21-O02 Kiosk deployment guide tested on a reference Android tablet and iPad in kiosk/guided-access mode; CSP and service worker for `/kiosk` reviewed.
- [ ] S21-O03 Scheduler entries: shift reminders (daily), availability retention (nightly), expired kiosk session cleanup; chunked, idempotent, visible in the job dashboard.
- [ ] S21-O04 Seed: demo tenant with templates Früh/Spät/Nacht, a published rota for 20 synthetic employees, open shifts, one registered demo kiosk and QR badges.
- [ ] S21-O05 API p95 within budget on staging for rota week view, validation and kiosk login (kiosk login p95 ≤ 500 ms).

### D — Docs

- [ ] S21-D01 Module spec, module map, glossary (Schichtplan, Ruhezeit, open shift, swap, kiosk device, badge), OpenAPI and CHANGELOG updated.
- [ ] S21-D02 Works council information sheet for Shifts & kiosk published in `docs/05-modules/` and linked from the module spec.
- [ ] S21-D03 Admin guide (de + en): templates, rule configuration (defaults marked "(to be reviewed)"), kiosk device setup, badge printing, PIN reset.
- [ ] S21-D04 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-21`.

- [ ] S21-R01 A rota with a `block` rule violation (e.g. rest period < configured hours) cannot be published (422).
- [ ] S21-R02 Another tenant's rota, shift, device or badge returns 404; a user without `shifts.rota.plan` gets 403 on planning endpoints.
- [ ] S21-R03 A kiosk session can call only `kiosk.*` endpoints and expires after 30 s idle.
- [ ] S21-R04 Kiosk login requires a registered device, an active badge and the correct PIN; 5 wrong PINs lock the badge.
- [ ] S21-R05 A revoked device or badge is rejected on the next request.
- [ ] S21-R06 Kiosk clock-in with the same idempotency key creates exactly one time event.
- [ ] S21-R07 Approved leave flags conflicting published shifts for the planner.
- [ ] S21-R08 Only one employee can claim an open shift under concurrency.
- [ ] S21-R09 Unterweisung acknowledgement on the kiosk is recorded with document version and appears as completed in Learning.
- [ ] S21-R10 PINs and badge secrets never appear in logs, audit payloads or API responses.

## Demo script

1. As planner, create templates Früh (06–14), Spät (14–22), Nacht (22–06) for Werk 1 with "Staplerschein" required for one slot.
2. Build next week by drag & drop and via keyboard; assign Spät then Früh the next day → the rest-period violation blocks publishing; fix it and publish.
3. On a phone, employee "Ali Beispiel" (synthetic) sees his shifts, enters availability and requests a swap; the colleague accepts and the planner approves.
4. Mark an open shift; two qualified employees try to claim it — one wins, the other sees "already taken".
5. Approve leave for an assigned employee (Step 19): the conflicting shift is flagged in the planner grid.
6. On the registered demo kiosk, scan a QR badge, enter the PIN, clock in, read today's announcement, acknowledge the "Staplerunterweisung"; wait 30 s → auto-logout.
7. Revoke the badge as admin; the next login attempt is rejected.
8. Open the audit log: publication, swap approval, badge revocation and kiosk acknowledgement are listed without secrets.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- The works council information sheet is published and matches the implemented rules and kiosk data.
- The kiosk security concept (P04) is implemented and verified on the reference devices.
- No feature ranks or scores employees, and no biometric data is processed (confirmed in the gate report).

## Open questions

- `TODO(decision)` Default rule set and severities (rest period, max hours, night work) — which are `block` vs. `warn` by default (to be reviewed)?
- `TODO(decision)` Is the optional works council approval step before publishing on by default?
- `TODO(decision)` Minimum notice period for changing published shifts and how it is communicated (to be reviewed).
- `TODO(decision)` PIN length policy (4 vs. 6 digits) and whether PIN-less badge login is allowed for low-risk actions (proposed: no).
- `TODO(decision)` NFC support: Web NFC only (Android Chrome) or a native kiosk wrapper later?
- `TODO(decision)` Open-shift claiming: first-come-first-served or planner approval as default?
