# Step 18 — Workplace resources

> **Goal:** Employees find and book desks, rooms, parking and e-charging spots on interactive floor plans, hosts pre-register visitors who check in at a kiosk, and teams lend equipment with a clear handover record — all with fair-use rules and without tracking people.
> **Why now:** Absence and attendance (Step 17) tell us who is in the office, and the VPS infrastructure (Step 13) provides workers for no-show release, S3 for floor-plan images and Mercure for live availability. Resources must exist before shift planning and kiosk mode (Step 19) and before offboarding (Step 20), which returns lent equipment.
> **Prerequisites:** Steps 00–17 ✅ · Master check passed
> **Modules touched:** Resources (new), Organisation (locations), Calendar, Absence (read facade), Files, Notification, Inbox, Dashboard, Audit, Search
> **Ideas included:** I-50 (interactive floor plans), I-51 (parking & e-charging spots), I-52 (visitor management), I-53 (equipment & IT asset lending), I-15 (works council information sheet for Resources)
> **Module spec:** [05-modules/workplace-resources.md](../05-modules/workplace-resources.md) (written at kickoff)

---

## Scope

**In scope**

- **Floor plan editor** (I-50): upload a floor plan image per location/floor, draw and place desks, rooms, parking and charging spots, zones and labels
- **Bookable resources**: desks, meeting rooms, parking spots and e-charging spots (I-51) with **amenities** (monitor, height-adjustable desk, video conferencing, wall box kW) and **accessibility attributes** (step-free access, accessible parking, height-adjustable)
- **Booking rules / fair use**: max advance days, max bookings per week, max duration, restricted resources for teams or roles, priority for accessibility needs
- **Check-in without tracking**: manual check-in button or QR code on the desk, no sensors, no location data
- **Recurring bookings** (daily/weekly with end date) with per-occurrence exceptions
- **No-show release**: unconfirmed bookings are released after a configurable grace period
- **Visitor management** (I-52): pre-registration, host notification, kiosk check-in with safety/NDA acknowledgement, badge printout data, check-out
- **Equipment & asset lending** (I-53): catalogue, lend/return with handover protocol, return reminders, "who has what" per person
- **Aggregated occupancy reports** (per floor/zone/day, never per person)

**Out of scope (deferred)**

- Full kiosk/terminal mode with badge + PIN for employees → [Step 19](./step-19-shifts-kiosk.md) (Step 18 uses a minimal visitor kiosk route only)
- Equipment return in offboarding journeys → [Step 20](./step-20-people-hr.md)
- Charging energy billing and cost allocation → [Step 24](./step-24-expenses-travel.md) / backlog
- Room sync with Microsoft 365 / Google Workspace calendars, door access systems → [Step 26](./step-26-integrations-api-sso.md)
- Occupancy dashboards and automations → [Step 25](./step-25-reporting-automation.md)
- Sensors, Wi-Fi/Bluetooth presence detection, CCTV integration → not planned (G17)

## Deliverables

1. The `Resources` module (backend + `features/resources`) with floor plans, resources, bookings, visitors, assets and occupancy reports.
2. Booking UI (`/resources`) with floor plan and list view, "My bookings", and a visitor/host view (`/visitors`).
3. A floor plan editor for facility admins (`/admin/resources/floor-plans`).
4. A visitor kiosk route (`/kiosk/visitors`) for a registered device at reception.
5. An equipment catalogue and lending desk (`/resources/assets`).
6. The works council information sheet for Resources, generated from the module spec.

---

## Checklist

### P — Product & spec

- [ ] S18-P01 Module spec [workplace-resources.md](../05-modules/workplace-resources.md) written and reviewed (personas employee, facility admin, receptionist, host, visitor, IT asset manager; user stories; acceptance criteria; permissions; data; retention; AI skills; risks).
- [ ] S18-P02 Works council information sheet for Resources generated from the module spec (data categories, purpose, retention, who sees whose bookings, explicit list of things the module **cannot** do: no presence tracking, no per-person occupancy reports, no check-in statistics per employee) and reviewed by the product owner.
- [ ] S18-P03 Fair-use rule catalogue defined with tenant-configurable defaults (advance window, weekly limit, no-show grace period, priority for accessibility needs).
- [ ] S18-P04 Visitor data catalogue approved (name, company, host, visit date, acknowledgement record; optional vehicle plate only for parking) with purpose and shortest retention (default 30 days after visit, to be reviewed); visitor privacy notice text drafted (to be reviewed).
- [ ] S18-P05 Equipment handover protocol content defined (item, serial number, condition, accessories, signature/confirmation, date) and reviewed with an IT admin persona.

### B — Backend

- [ ] S18-B01 `FloorPlan` (location, floor name, image file via Files with ClamAV scan, scale, version) and `PlanElement` (type desk/room/parking/charger/zone/label, polygon or point coordinates relative to the image) with `GET/POST/PATCH /api/v1/resources/floor-plans` under `resources.floor_plan.manage`.
- [ ] S18-B02 `Resource` aggregate (type desk/room/parking/charging_spot/asset-free, name, plan element, capacity, amenities, accessibility attributes, active flag, bookable-by restriction to teams/roles) with `GET /api/v1/resources?type=&location=&floor=&amenity=&accessible=`.
- [ ] S18-B03 Publishing a floor plan version is atomic; existing bookings keep their resource; removing a resource with future bookings requires a confirmed cancellation that notifies the affected people.
- [ ] S18-B04 `Booking` aggregate (resource, booker, start/end in tenant timezone, status booked/checked_in/released/cancelled/no_show, `version`) with `POST /api/v1/resources/bookings`, `POST .../{id}/cancel|check-in` under `resources.booking.create_own`.
- [ ] S18-B05 Double booking is impossible: a database-level exclusion via `(tenant_id, resource_id, slot)` uniqueness or a locked availability check; concurrent requests for the same slot → exactly one 201 and one 409.
- [ ] S18-B06 `BookingPolicy` per tenant/location/resource type enforces fair-use rules (advance window, max per week, max duration, restricted resources); violations return 422 with a machine-readable rule code.
- [ ] S18-B07 Accessibility-reserved resources (e.g. accessible parking) are bookable first by people who opted in to "needs accessible resources" (self-declared, no reason stored) until a configurable release time.
- [ ] S18-B08 Recurring bookings (`RecurrenceRule` daily/weekly, end date ≤ policy max) materialise occurrences; conflicts are reported per occurrence; editing "this / following / all" is supported.
- [ ] S18-B09 Check-in by button or desk QR code (`POST /api/v1/resources/bookings/{id}/check-in` with signed resource code); no location, IP or device data stored on the booking.
- [ ] S18-B10 No-show release worker: bookings not checked in within the grace period are released (`BookingReleased`) and the slot becomes available live via Mercure; rooms with check-in disabled are never released.
- [ ] S18-B11 Absence integration: on `LeaveApproved` (Step 17), bookings of the person in that period are offered for release via an Inbox item (never auto-cancelled without the person, configurable).
- [ ] S18-B12 `Visit` and `Visitor` (pre-registration by host under `resources.visit.create`, expected arrival, host, location, required acknowledgements) with `GET/POST /api/v1/resources/visits`; events `VisitorArrived`, `VisitorCheckedOut`.
- [ ] S18-B13 Kiosk visitor check-in `POST /api/v1/kiosk/visits/check-in` (registered kiosk device token, visit code or name lookup limited to today's expected visitors at that location) records acknowledgement of the current safety instruction/NDA document version and notifies the host.
- [ ] S18-B14 `Asset` catalogue (category, name, serial/inventory number, condition, location, status available/lent/maintenance/retired) and `Loan` (borrower, lent at, due at, returned at, handover protocol out/in) with `POST /api/v1/resources/assets/{id}/lend|return` under `resources.asset.manage`.
- [ ] S18-B15 Return reminders 3 days before and on the due date; overdue loans visible to the asset manager. Read facade `ResourcesFacade::openLoansFor(membershipId)` for Step 20 offboarding.
- [ ] S18-B16 Occupancy reports `GET /api/v1/resources/reports/occupancy?location=&floor=&from=&to=&granularity=day|week` return aggregates per resource type/zone only; no per-person dimension exists in the query model.
- [ ] S18-B17 All lists cursor-paginated with allowlisted filters; availability query for a floor (200 resources × 1 day) uses ≤ 5 queries (query-count assertion).

### F — Frontend & design

- [ ] S18-F01 Floor plan editor: upload image, draw/move/resize elements, snap to grid, keyboard alternative for every pointer action (arrow keys move, form fields for coordinates), undo/redo, draft vs. published version.
- [ ] S18-F02 Booking floor plan view: resources as accessible SVG elements with names and states (available/booked/mine/restricted) indicated by icon + text, not colour only; a synchronised **list view** is always available as an equivalent alternative.
- [ ] S18-F03 Filters for date/time, type, amenities and accessibility attributes, persisted in the URL; "Who sits near me" shows only colleagues who opted in to show their booking name (default: off, "booked").
- [ ] S18-F04 Booking sheet with a single primary action "Buchen", recurrence options, rule violation messages that explain the rule ("max 3 parking days per week"), and live availability updates via Mercure.
- [ ] S18-F05 "My bookings" with check-in, cancel and recurring series management; desk QR check-in page works on a phone at 360 px.
- [ ] S18-F06 Host visitor screen (`/visitors`): pre-register, today's visitors, arrival notifications; reception list for receptionists.
- [ ] S18-F07 Visitor kiosk route: large touch targets (≥ 48 px), language switch de/en, step-by-step check-in with safety acknowledgement, idle reset after 30 s, no access to any other app route.
- [ ] S18-F08 Asset lending desk: catalogue, lend/return dialogs with handover protocol and condition, "My equipment" view for employees.
- [ ] S18-F09 Occupancy report with `Chart` and table fallback, stating calculation and date range.
- [ ] S18-F10 All screens have the five states, de/en translations (`resources.*` namespace) and axe 0 violations; floor plan is screen-reader usable via the list alternative.

### A — AI

- [ ] S18-A01 Skill `resources.booking.suggest` ("Ich brauche morgen einen Raum für 6 Personen mit Videokonferenz") returns a `ProposedActionCard` with matching free resources; nothing is booked without confirmation (G20).
- [ ] S18-A02 Visitor and booking personal data are excluded from RAG indexes; the assistant cannot answer "where does person X sit" unless that person opted in to show their booking. Eval set (≥ 20 synthetic cases incl. injection attempts) passes the hard gates.

### S — Security & privacy

- [ ] S18-S01 Cross-tenant tests (404) for every new resource: floor plans, plan elements, resources, bookings, policies, visits, visitors, assets, loans, kiosk devices.
- [ ] S18-S02 Permission tests (403) for every endpoint: employees cannot edit floor plans, cannot cancel others' bookings, cannot read visitor lists; hosts see only their own visitors; kiosk device tokens can call only kiosk endpoints.
- [ ] S18-S03 Kiosk visitor lookup returns only visitors expected today at that location, requires ≥ 3 characters, is rate-limited and never lists all visitors.
- [ ] S18-S04 Every personal field (booker, visitor data, borrower, acknowledgements) is tagged `#[PersonalData]` with category and retention; visitor data is deleted after the retention period by a nightly job; export and deletion tooling covers them.
- [ ] S18-S05 Audit events for: floor plan publish, policy change, booking cancellation by admin, visitor check-in/check-out, acknowledgement recorded, asset lend/return, report export. No visitor names in log lines.
- [ ] S18-S06 No surveillance (G17): no per-person occupancy or check-in statistics, no automatic presence detection; a review item in the gate report confirms it.

### T — Tests

- [ ] S18-T01 Unit tests: fair-use rules, recurrence expansion across DST, overlap detection, no-show grace period, accessibility priority window.
- [ ] S18-T02 Application tests for every handler: success, validation, permission, not found.
- [ ] S18-T03 API tests for every endpoint: 2xx, 400/422, 401, 403, cross-tenant 404, 409 on stale `version`.
- [ ] S18-T04 Concurrency test: 20 parallel booking requests for the same desk and slot → exactly one succeeds.
- [ ] S18-T05 Component tests: floor plan keyboard operation, booking sheet rule errors, kiosk flow idle reset.
- [ ] S18-T06 E2E `@step-18`: employee filters height-adjustable desks → books on the floor plan → checks in via QR → a second booking without check-in is released after the grace period.
- [ ] S18-T07 E2E `@step-18`: host pre-registers a visitor → visitor checks in at the kiosk with safety acknowledgement → host receives a notification → asset lent and returned with handover protocol.

### O — Ops & DevOps

- [ ] S18-O01 Migrations reviewed (`tenant_id`-first indexes, overlap constraint strategy documented in an ADR) and upgrade-tested from the `step-17-done` schema.
- [ ] S18-O02 Workers: no-show release (every 5 min), return reminders (daily), visitor data retention (nightly); chunked, idempotent, visible in the job dashboard.
- [ ] S18-O03 Floor plan images stored in S3 under a tenant prefix, resized to web variants, max upload size enforced, ClamAV scan required before display.
- [ ] S18-O04 Seed: demo tenant with two floor plans, 40 desks, 5 rooms, 10 parking spots (2 charging, 1 accessible), 15 assets and synthetic visitors.
- [ ] S18-O05 API p95 within budget on staging for the availability query (200 resources) and booking creation; floor plan view LCP within the frontend budget.

### D — Docs

- [ ] S18-D01 Module spec, module map, glossary (desk sharing, fair use, no-show release, handover protocol, visitor acknowledgement), OpenAPI and CHANGELOG updated.
- [ ] S18-D02 Works council information sheet for Resources published in `docs/05-modules/` and linked from the module spec.
- [ ] S18-D03 Admin guide (de + en): floor plan editor, booking policies, visitor kiosk setup, asset catalogue; visitor privacy notice template marked "(to be reviewed)".
- [ ] S18-D04 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-18`.

- [ ] S18-R01 Two concurrent bookings for the same resource and slot never both succeed.
- [ ] S18-R02 Another tenant's booking, visit or asset returns 404; a user without `resources.floor_plan.manage` gets 403 on floor plan changes.
- [ ] S18-R03 Fair-use limits are enforced server-side (422 with rule code) even when the client sends a manipulated request.
- [ ] S18-R04 Unchecked-in bookings are released after the grace period; rooms with check-in disabled are never released.
- [ ] S18-R05 Kiosk device tokens can reach only kiosk endpoints, and the visitor lookup never returns visitors of other days or locations.
- [ ] S18-R06 Visitor personal data older than the retention period is deleted by the nightly job.
- [ ] S18-R07 Occupancy reports contain no per-person dimension.
- [ ] S18-R08 Check-in stores no location, IP or device data on the booking.
- [ ] S18-R09 Every floor plan resource is reachable and bookable through the list view by keyboard only (axe 0 violations).
- [ ] S18-R10 Open loans of a person are returned by the Resources facade used for offboarding.

## Demo script

1. As facility admin, upload the "Werk 1 — 1. OG" floor plan, draw 10 desks and 2 rooms, set amenities and publish.
2. As employee, filter "height-adjustable + 2 monitors" for tomorrow, book desk 1.07 on the plan; repeat via the list view using only the keyboard.
3. Try to book a fourth parking day this week: the rule message explains the fair-use limit.
4. Scan the desk QR code on a phone and check in; show a second booking being released after the grace period and the desk turning available live.
5. As host, pre-register a synthetic visitor for today; on the reception kiosk, the visitor checks in, acknowledges the safety instruction, the host gets a notification.
6. As IT asset manager, lend a laptop with a handover protocol; show it under "My equipment" and the return reminder.
7. Open the occupancy report for the floor: aggregates per zone and day, no names.
8. Open the audit log: floor plan publish, visitor check-in with acknowledgement version and asset loan are listed.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- The works council information sheet is published and matches the implemented data and reports.
- Double booking is impossible under concurrency (proven by S18-T04).
- No feature in Resources tracks presence or reports occupancy per person (confirmed in the gate report).

## Open questions

- `TODO(decision)` Default no-show grace period (15 or 30 minutes) and whether no-show release is on by default.
- `TODO(decision)` Visitor data retention default and whether an ID check field is ever needed (to be reviewed).
- `TODO(decision)` Should colleagues see who booked a desk by default, or only "booked" unless the person opts in? Proposed default: only "booked".
- `TODO(decision)` Is a digital signature on the equipment handover protocol needed, or is an in-app confirmation sufficient (to be reviewed)?
- `TODO(decision)` Should vehicle plates for visitor parking be collected at all?
- `TODO(decision)` Badge printing: which label printer format (if any) to support in v1?
