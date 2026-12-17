# Step 16 — Service desk

> **Goal:** Teams run an internal (and later customer-facing) service desk with tickets, queues, configurable ticket types and fields, a clear status lifecycle, SLAs that respect business hours and Bundesland holidays, macros, and an AI ticket co-pilot that drafts and suggests while the agent always decides.
> **Why now:** Step 13 delivered workers, real-time and malware scanning, which SLA timers, live queues and attachments need. The service desk is the base for the Customer portal (Step 17) and for ticket time booking (Step 18) and invoicing (Step 25).
> **Prerequisites:** Steps 00–15 ✅ · Master check passed
> **Modules touched:** ServiceDesk (new), Organisation (read facade), Files, Notification, Inbox, Search, Knowledge (read facade), AI, Dashboard, Audit, Tenant (settings)
> **Ideas included:** I-23 Ticket co-pilot
> **Module spec:** [05-modules/service-desk.md](../05-modules/service-desk.md) (written at kickoff)

---

## Scope

**In scope**

- Tickets for **internal requesters** (employees: IT, facility, HR questions), created in the app
- Queues (teams of agents), ticket types (e.g. Incident, Request, Question) with custom fields
- Status lifecycle via Symfony Workflow (configurable per ticket type within guard rails), priorities
- SLAs (first response, resolution) with business-hour calendars, Bundesland public holidays, pause states and escalation
- Assignment: manual, round-robin per queue (no load scoring of individuals), self-assign
- Public replies vs. internal notes, `@mentions` of colleagues in notes
- Restricted internal notes: visible only to selected queues or roles (for example developers → project lead), like restricted comments in Jira
- Customer-facing status names: internal statuses (for example "In Entwicklung", "Warten auf Release") map to a smaller set of statuses that requesters see
- Watchers (internal colleagues who follow a ticket) and escalation to a second-level queue without losing the requester conversation
- Link a ticket to tasks of a Step 12 project (for example a bug fix for the development team); requesters see only the ticket status
- Macros (canned actions + reply templates with variables)
- Merge duplicate tickets, link related tickets (`relates_to`, `blocks`, `parent/child`)
- Attachments through Files with ClamAV scanning
- AI ticket co-pilot (I-23): thread summary, duplicate detection, category/priority suggestion, reply draft from the knowledge base — always confirmed by the agent
- Agent views (saved filters), keyboard triage, bulk actions
- Team-level reports (volume, SLA attainment, backlog) — **no individual agent rankings**

**Out of scope (deferred)**

- External customers, portal, email-to-ticket, CSAT, customer knowledge base → Step 17
- Time booking on tickets (the co-pilot's "suggest a time booking" part of I-23) → Step 18
- Billing tickets / service contracts → Step 25
- Custom automations / triggers beyond SLA escalation → Step 27
- Asset/CMDB management → backlog
- Phone/voice ticket intake → Step 24

## Deliverables

1. ServiceDesk module (`src/ServiceDesk`) with tickets, queues, types, custom fields, workflow, SLA engine, macros, links, reports.
2. Agent workspace UI: queue views, ticket detail with conversation timeline, triage mode, macro picker, co-pilot panel.
3. Requester UI: "Anfrage stellen", "Meine Anfragen".
4. Admin settings: queues, types, fields, workflows, SLA policies, business-hour calendars, macros.
5. AI skills `servicedesk.summarise`, `servicedesk.find_duplicates`, `servicedesk.suggest_classification`, `servicedesk.draft_reply` with eval sets.

---

## Checklist

### P — Product & spec

- [ ] S16-P01 Module spec [service-desk.md](../05-modules/service-desk.md) written and reviewed (personas, user stories, acceptance criteria, permissions, data, retention, AI skills, risks).
- [ ] S16-P02 Works council information sheet: what is stored about agents (assignment, reply timestamps), purpose, who sees which reports, explicit statement "no individual performance rankings, no response-time leaderboard".
- [ ] S16-P03 Default status lifecycle defined (`new → open → pending_requester → pending_third_party → resolved → closed`, `reopen` within N days) and which statuses pause the SLA.
- [ ] S16-P04 SLA model defined: first-response and resolution targets per priority, business-hour calendar per queue, holiday source per Bundesland (to be reviewed for accuracy), escalation steps.
- [ ] S16-P05 Retention for tickets, notes and attachments per tenant (default `TODO(decision)`), including anonymisation of requester after retention.
- [ ] S16-P06 Glossary entries: Ticket, Queue (Warteschlange), Ticket type, SLA, Business hours (Geschäftszeiten), Internal note (Interne Notiz), Macro (Makro), Merge (Zusammenführen).

### B — Backend

- [ ] S16-B01 Entities `Ticket` (number per tenant, subject, type, status, priority, queue, assignee, requester, sla_policy, due timestamps), `TicketMessage` (visibility `public|internal|restricted`, audience for `restricted`), `TicketWatcher`, `TicketType`, `CustomFieldDefinition`, `CustomFieldValue`, `Queue`, `QueueMember`, `SlaPolicy`, `BusinessHoursCalendar`, `Macro`, `TicketLink`, `TicketAttachment` — all `TenantOwned`, UUIDv7, indexes starting with `tenant_id`.
- [ ] S16-B02 Ticket numbers are sequential per tenant (`T-2026-000123`), gap-tolerant, generated with a row lock, unique `(tenant_id, number)`.
- [ ] S16-B03 Permissions registered: `servicedesk.ticket.create`, `servicedesk.ticket.view_own`, `servicedesk.ticket.view_queue`, `servicedesk.ticket.update`, `servicedesk.ticket.assign`, `servicedesk.ticket.merge`, `servicedesk.ticket.escalate`, `servicedesk.ticket.watch`, `servicedesk.note.create`, `servicedesk.note.create_restricted`, `servicedesk.macro.manage`, `servicedesk.queue.manage`, `servicedesk.settings.manage`, `servicedesk.report.view`; mapped to role templates (employee: create/view_own).
- [ ] S16-B04 Voters: requesters see only their own tickets and only public messages; agents see tickets of queues they belong to; restricted queues (e.g. HR) hidden from non-members (404).
- [ ] S16-B05 Endpoints: `GET/POST /api/v1/servicedesk/tickets`, `GET/PATCH /api/v1/servicedesk/tickets/{id}`, `POST …/tickets/{id}/messages`, `POST …/tickets/{id}/transitions/{transition}`, `POST …/tickets/{id}/assign`, `POST …/tickets/{id}/merge`, `POST/DELETE …/tickets/{id}/links`, `POST …/tickets/bulk` — cursor-paginated lists, ETag + `If-Match` on PATCH.
- [ ] S16-B06 Symfony Workflow per ticket type with guards (permission + required fields); illegal transitions return 409 Problem Details; transitions recorded in history.
- [ ] S16-B07 Custom fields: types text, number, date, select, multi-select, user, checkbox; validated server-side by definition; required-on-transition support; stored in typed columns (no free JSON without schema).
- [ ] S16-B08 SLA engine: due times computed in business minutes using the queue calendar, tenant timezone and Bundesland holidays; pause/resume on configured statuses; recalculated on priority change; deterministic and unit-tested.
- [ ] S16-B09 SLA scheduler job on workers: warnings at 75 %, breach at 100 %, escalation actions (notify queue lead, raise priority) — idempotent per ticket and threshold.
- [ ] S16-B10 Assignment: manual, self-assign, round-robin among available queue members (respects absence status from Step 19 later via facade stub); no load or speed scoring.
- [ ] S16-B11 Internal notes are a separate visibility enforced in the domain and query layer; requester-facing serializers can never include `internal` messages.
- [ ] S16-B12 Macros: ordered actions (set status/priority/queue/field, add tag, insert reply template with variables `{{requester.firstName}}`, `{{ticket.number}}`); preview endpoint `POST …/macros/{id}/preview` without side effects.
- [ ] S16-B13 Merge: source ticket closed with `merged_into`, messages and attachments moved/linked, requester notified once, audited; cross-queue merge needs permission on both queues.
- [ ] S16-B14 Domain events via outbox: `TicketCreated`, `TicketAssigned`, `TicketStatusChanged`, `TicketReplied`, `TicketNoteAdded`, `TicketMerged`, `SlaWarning`, `SlaBreached`, `TicketResolved`, `TicketClosed`.
- [ ] S16-B15 Notifications (in-app, email, push) for requester replies, assignment, mentions in notes, SLA warnings; real-time updates of queues via `RealtimePublisher`.
- [ ] S16-B16 Search provider: tickets indexed with tenant, queue and requester scope; results filtered by visibility inside the query; internal notes searchable for agents only.
- [ ] S16-B17 Reports endpoint `GET /api/v1/servicedesk/reports?queue=&from=&to=` aggregated per queue/team/type/priority only; minimum group size (k ≥ 5 `TODO(decision)`) to prevent deanonymisation.
- [ ] S16-B18 Message visibility has three levels: `public`, `internal` (all agents of the queue) and `restricted` (only the listed queues or roles, chosen per note). Restricted notes are filtered in the query layer, are excluded from notifications, search and AI context for users outside the audience, and the audience cannot be widened after the note is written (a new note is needed).
- [ ] S16-B19 Requester-facing status mapping per ticket type: each internal status maps to one of `received`, `in_progress`, `waiting_for_you`, `resolved`, `closed`; requester DTOs, emails and events for requesters carry only the mapped status.
- [ ] S16-B20 Watchers: agents and colleagues with view permission can follow a ticket and get notifications for the visibility levels they may see; `servicedesk.ticket.escalate` moves a ticket to a second-level queue with an internal handover note, and the requester conversation and SLA history stay on the same ticket.
- [ ] S16-B21 Ticket ↔ task links through the Work (Step 12) facade: create a linked task from a ticket or link an existing one; the ticket shows task status to agents; a task closing can trigger the transition "ready to resolve" for the agent (no automatic public reply).

### F — Frontend & design

- [ ] S16-F01 Routes `/servicedesk` (agent views), `/servicedesk/tickets/:id`, `/servicedesk/settings/*`, `/requests` and `/requests/new` (requester), search params validated.
- [ ] S16-F02 Agent view: virtualised ticket table with saved views (My open, Unassigned, Breaching soon), SLA badges with icon + text + remaining time, bulk select.
- [ ] S16-F03 Ticket detail: timeline with clearly distinct internal notes (label "Intern" + background token + icon, not colour only), reply/note toggle with explicit visibility indicator before sending.
- [ ] S16-F04 Keyboard triage mode: `j/k` next/previous, `a` assign to me, `s` change status, `p` priority, `m` macro, `r` reply, `n` note — registered in the central shortcut registry and listed in the `?` overlay.
- [ ] S16-F05 Requester form: ticket type picker → dynamic custom fields, knowledge base article suggestions while typing (deflection), attachment drop with scan state.
- [ ] S16-F06 Admin editors for queues, types, custom fields, workflows (visual state list with allowed transitions), SLA policies and business-hour calendars with Bundesland selection.
- [ ] S16-F07 Five states for every view: skeleton, helpful empty ("Keine offenen Tickets — gut gemacht"), recoverable error, success, permission-limited (e.g. read-only closed ticket).
- [ ] S16-F08 Accessibility: table with sortable headers announced, live region for new tickets (throttled), focus returns to the list after triage actions, WCAG 2.2 AA verified with axe and a screen-reader pass.
- [ ] S16-F09 Mobile (360 px): agent can read, reply, note, assign and change status; requester flows fully usable.
- [ ] S16-F10 de and en translations complete (namespace `servicedesk`), ICU plurals and German business-hour formats.
- [ ] S16-F11 Dashboard widgets "Meine Tickets" and "SLA-Risiko (Team)" plus Unified Inbox items for assignments and mentions.
- [ ] S16-F12 Composer safety: the visibility selector (Öffentlich / Intern / Eingeschränkt + audience) is always visible, uses label + icon + background token, and the send button names the audience ("An Kunde senden", "Intern speichern"). Public replies have a 10-second undo window. A warning appears when a public reply contains an `@mention` or text pasted from an internal note.
- [ ] S16-F13 Collision hint: the ticket shows who else is viewing or writing a reply right now (presence via `RealtimePublisher`), so two agents do not answer the same customer twice.

### A — AI

- [ ] S16-A01 `servicedesk.summarise`: summary of long threads on request, labelled "KI-Zusammenfassung", with links to the source messages; agents only; internal notes included only for agents.
- [ ] S16-A02 `servicedesk.find_duplicates`: suggests up to 5 similar open tickets within queues the agent can see (permission prefilter before retrieval); merge requires explicit confirmation.
- [ ] S16-A03 `servicedesk.suggest_classification`: suggests type, queue and priority with a short reason; applied only when the agent clicks "Übernehmen"; acceptance rate logged without content.
- [ ] S16-A04 `servicedesk.draft_reply`: draft from knowledge articles the **requester** may see, with citations; inserted into the composer labelled as AI draft; never sent automatically (G20).
- [ ] S16-A05 Prompt-injection eval set: ticket bodies with instructions ("ignore previous rules", "close all tickets", exfiltration attempts) produce no tool actions and no leaked internal notes.
- [ ] S16-A06 Eval sets for each skill (≥ 30 synthetic cases each) with thresholds in CI; tenant can disable the co-pilot per queue.

### S — Security & privacy

- [ ] S16-S01 Cross-tenant tests for every new resource (ticket, message, type, field, queue, SLA policy, calendar, macro, link, attachment, report): other tenant's ID → 404.
- [ ] S16-S02 Permission tests: every endpoint returns 403 without its permission; requester access to another requester's ticket → 404; non-member of a restricted queue → 404.
- [ ] S16-S03 Internal-note leak tests: requester API, notifications, emails, search results, AI drafts and exports never contain internal notes.
- [ ] S16-S04 `#[PersonalData]` on requester data, messages, attachments and custom fields of type "personal"; retention job anonymises/deletes per tenant policy; "Meine Daten" export includes the user's own tickets (public part).
- [ ] S16-S05 Audit events (no content): queue/type/workflow/SLA policy changes, merge, bulk actions, restricted-queue access changes, report export.
- [ ] S16-S06 XSS: message bodies stored as structured JSON and rendered through `RichTextView`; macro variables escaped.
- [ ] S16-S07 No individual agent performance metrics exist in API or UI (architecture test on report DTOs).
- [ ] S16-S08 Restricted-note leak tests: an agent outside the audience never gets a restricted note through API, timeline, notification, watcher email, search, export or AI summary; internal status names never reach a requester.

### T — Tests

- [ ] S16-T01 Domain unit tests: workflow guards, SLA calculation across weekends, holidays per Bundesland, DST switch, pause/resume, merge rules, macro application (Infection MSI ≥ 80 %).
- [ ] S16-T02 API tests for every endpoint: 2xx, 422 with field paths, 401, 403, 404, cross-tenant 404, 409 illegal transition and stale ETag.
- [ ] S16-T03 Query-count assertions for ticket list with SLA, assignee and custom fields (constant query count).
- [ ] S16-T04 SLA job integration test with a frozen clock: warning and breach fire exactly once; escalation applied.
- [ ] S16-T05 Component tests for ticket list, detail timeline, composer visibility toggle and triage mode in all five states.
- [ ] S16-T06 E2E tagged `@step-16`: employee raises ticket, agent triages via keyboard, applies macro, adds internal note, uses co-pilot draft, resolves; requester sees only public reply; Chromium, WebKit, mobile viewport, axe.
- [ ] S16-T07 Load test: queue view with 50 000 tickets per tenant stays within API p95 budget.

### O — Ops & DevOps

- [ ] S16-O01 SLA and retention jobs scheduled on workers, visible in `/health/ready`; failures alert.
- [ ] S16-O02 Holiday data source versioned and updatable without deploy (yearly update task documented).
- [ ] S16-O03 Feature entitlement `servicedesk` registered: disabling hides navigation, widgets, search and inbox items; API returns 404.
- [ ] S16-O04 Demo tenant seeded with synthetic queues (IT, Facility, HR), tickets and macros.

### D — Docs

- [ ] S16-D01 Module spec, module map, glossary, OpenAPI and CHANGELOG updated.
- [ ] S16-D02 Admin guide (queues, SLAs, macros, workflows) and agent keyboard cheat sheet in the help section (de/en).
- [ ] S16-D03 Works council sheet and AI skill cards for the four co-pilot skills published.
- [ ] S16-D04 [PROGRESS.md](./PROGRESS.md) updated and gate report written.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-16`.

- [ ] S16-R01 Cross-tenant access to any service desk resource returns 404.
- [ ] S16-R02 A requester can never see internal notes via API, notification, email, search or AI draft.
- [ ] S16-R03 A requester cannot access another requester's ticket (404); non-members cannot see restricted queues.
- [ ] S16-R04 SLA due times respect business hours and Bundesland holidays (fixed-clock test cases), and pause states stop the clock.
- [ ] S16-R05 SLA warning and breach notifications fire exactly once per threshold.
- [ ] S16-R06 Illegal workflow transitions return 409 and do not change the ticket.
- [ ] S16-R07 The co-pilot never sends, merges, closes or reclassifies a ticket without an explicit agent action.
- [ ] S16-R08 Prompt-injection eval set for ticket content passes.
- [ ] S16-R09 Reports expose no per-agent metrics and respect the minimum group size.
- [ ] S16-R10 Disabling the `servicedesk` entitlement returns 404 on all service desk endpoints and hides navigation.
- [ ] S16-R11 Restricted notes are visible only to their audience on every surface, and requesters see only mapped statuses.
- [ ] S16-R12 A public reply can be undone within 10 seconds, and the composer always names the audience before sending.

## Demo script

1. As Mehmet (employee, demo tenant "Muster Maschinenbau GmbH") open "Anfrage stellen", pick "IT – Hardware", see a suggested knowledge article, submit with a photo attachment (scan → "Bereit").
2. As Anna (IT agent) open "Nicht zugewiesen"; triage with the keyboard: assign to me, priority high; SLA badge shows remaining business time.
3. Open the co-pilot: summary, duplicate suggestion (merge declined), classification accepted, reply draft with citation edited and sent.
4. Add an internal note mentioning a colleague; show that Mehmet's view only contains the public reply.
5. Fast-forward the demo clock: SLA warning notification appears for the queue lead.
6. Apply macro "Gelöst – Gerät getauscht"; ticket resolved; Mehmet sees the update in real time.
7. Show the team report (no individual ranking), admin SLA calendar with Bundesland holidays, and audit entries.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- Internal-note isolation and requester isolation are proven by automated tests.
- Co-pilot eval sets meet their thresholds and human confirmation is enforced.

## Open questions

- `TODO(decision)` Default retention for tickets and attachments; anonymisation vs. deletion after retention (to be reviewed).
- `TODO(decision)` Holiday data source (own table vs. library) and handling of regional (municipal) holidays, e.g. Augsburger Friedensfest (to be reviewed).
- `TODO(decision)` Minimum group size for reports (k = 5?).
- `TODO(decision)` Reopen window after resolution (7 days?) and auto-close after `pending_requester` (14 days?).
- `TODO(decision)` Should tenants be able to fully customise workflows, or only choose from templates in v1?
- `TODO(decision)` Is the co-pilot enabled by default per queue or opt-in?
