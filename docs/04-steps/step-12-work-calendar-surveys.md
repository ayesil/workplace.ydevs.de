# Step 12 — Tasks, projects, calendar & surveys

> **Goal:** Teams coordinate everyday work in one place — tasks, projects and accessible kanban boards, a company calendar with subscribable iCal feeds, quick polls and truly anonymous pulse surveys — and turn meeting notes into confirmed tasks with AI help.
> **Why now:** The pilot (Step 10) and messaging (Step 11) show where coordination happens; tasks, events and surveys are the next most requested collaboration features and are prerequisites for time booking on tasks (Step 18), absence in the calendar (Step 19) and resource booking (Step 20).
> **Prerequisites:** Steps 00–11 ✅ · Master check passed
> **Modules touched:** Work (new), Calendar (new), Surveys (new), AI (new skill), Messaging (share/link tasks), Organisation (audiences, teams), Notification, Dashboard (Unified Inbox, widgets), Search, Files, Audit
> **Ideas included:** I-24 (meeting notes → task proposals) · I-42 (anonymous pulse surveys, k ≥ 5) · I-15 (works-council sheets for Work and Surveys)
> **Module spec:** [05-modules/work-calendar-surveys.md](../05-modules/work-calendar-surveys.md) (written at kickoff)

---

## Scope

**In scope**

- Tasks: title, description (rich text), creator, assignees, due date, priority, status, labels, checklists, comments with @mentions, attachments via Files
- Projects (workspaces) grouping tasks, with members and roles (viewer, member, manager), and personal tasks without a project
- Kanban boards per project with custom columns mapped to status, drag and drop **with full keyboard and screen-reader support**, plus a list view
- Notifications for assignment, mention, due soon, overdue; "Meine Aufgaben" widget and Unified Inbox items
- Company calendar: calendars per tenant, department, location or team; events (single, recurring RRULE subset, all-day), audiences, location/online link, optional RSVP
- iCal feeds (read-only) via signed, revocable URLs per user and per calendar
- Polls: quick single/multiple-choice polls with optional anonymity, deadline and audience
- Pulse surveys (I-42): recurring anonymous surveys, results only for groups of at least 5 respondents, no de-anonymisation via filters, action-plan follow-up
- Meeting notes → task proposals (I-24): pasted or uploaded notes → AI extracts decisions and tasks with suggested owners and due dates as proposals; a human confirms each task

**Out of scope (deferred)**

- Real-time board updates via Mercure (Step 12 uses polling with ETags) → Step 13
- Time booking on tasks → Step 18; absences in the calendar → Step 19; room booking from events → Step 20
- Subtask dependencies with Gantt view, sprints, releases, custom workflows → TODO(decision), not in 1.x ([spec §3.8 scope boundary](../00-product/WORKPLACE_PRODUCT_SPEC.md#38-tasks-projects-and-internal-work-management))
- Two-way calendar sync with Microsoft 365 / Google → Step 28
- Meeting transcription from audio → TODO(decision), after Step 13
- Survey/poll automations and custom report builder → Step 27

## Deliverables

1. `src/Work`, `src/Calendar` and `src/Surveys` modules (Domain/Application/Infrastructure/UI) registered with `FeatureEntitlements`, Deptrac rules and one reviewed module spec.
2. API under `/api/v1/work/...`, `/api/v1/calendar/...`, `/api/v1/surveys/...` in `openapi.json`; iCal endpoint `/ical/{token}.ics`.
3. UI: "Aufgaben" (my tasks, projects, board, list, task detail), "Kalender" (month/week/agenda, event detail, feed settings), "Umfragen" (polls, pulse surveys, results, action plans), "Besprechungsnotizen" proposal review.
4. AI skill `work.meeting_notes_to_tasks` with eval set.
5. Demo content in "Muster Maschinenbau GmbH": project "Umbau Werk 2" with board, company calendar with Betriebsversammlung and Werksferien, quarterly pulse survey "Wie geht's dir bei der Arbeit?".

---

## Checklist

### P — Product & spec

- [ ] S12-P01 Module spec [work-calendar-surveys.md](../05-modules/work-calendar-surveys.md) written and reviewed: personas (employee, team lead, project manager, HR/survey owner, tenant admin, works council), user stories, acceptance criteria, permissions, data model, retention, events, AI skills, risks.
- [ ] S12-P02 Permission catalogue seeded into role templates: `work.project.create`, `work.project.manage`, `work.task.read`, `work.task.create`, `work.task.edit`, `work.task.delete`, `work.comment.create`, `calendar.calendar.manage`, `calendar.event.read`, `calendar.event.create`, `calendar.event.edit`, `calendar.feed.manage`, `surveys.poll.create`, `surveys.pulse.manage`, `surveys.result.read`, `surveys.actionplan.manage`.
- [ ] S12-P03 Anonymity model for pulse surveys documented and reviewed with a works-council persona: k ≥ 5 threshold (tenant may raise, never lower), no response-level storage of identity, filter/segment rules, minimum distinct segments, free-text handling, what admins can and cannot see.
- [ ] S12-P04 Task status model and board column mapping defined (open, in progress, blocked, done, cancelled); recurrence subset for events (daily, weekly, monthly by date/weekday, until/count; no arbitrary RRULE).
- [ ] S12-P05 Record of processing for Work, Calendar and Surveys with purpose, legal-basis placeholder (to be reviewed), retention, recipients; works-council sheets (I-15) generated; explicit statement that tasks produce no individual productivity scores (G17).

### B — Backend

- [ ] S12-B01 Entities with `TenantOwned`, UUIDv7 and tenant-first indexes: `Project`, `ProjectMember`, `Board`, `BoardColumn`, `Task`, `TaskAssignee`, `TaskLabel`, `ChecklistItem`, `TaskComment`, `TaskAttachment`, `Calendar`, `Event`, `EventOccurrenceException`, `EventRsvp`, `IcalFeedToken`, `Poll`, `PollVote`, `PulseSurvey`, `PulseRound`, `PulseResponse`, `ActionPlan`, `MeetingNote`, `TaskProposal`.
- [ ] S12-B02 Projects: `POST /api/v1/work/projects`, members with roles viewer/member/manager; private by default, optional audience visibility; archive keeps tasks read-only.
- [ ] S12-B03 Tasks: `POST /api/v1/work/tasks` (project optional), `PATCH /api/v1/work/tasks/{id}` with optimistic locking (409 with server version); assignees must be project members (422 `work.task.assigneeNotMember`).
- [ ] S12-B04 Board moves: `POST /api/v1/work/tasks/{id}/move` (column, position via fractional ranking) is atomic, updates status from column mapping and returns the new rank; concurrent moves resolved without lost updates (tested).
- [ ] S12-B05 Checklists and comments: `POST /api/v1/work/tasks/{id}/checklist-items`, `POST /api/v1/work/tasks/{id}/comments` (sanitised rich text, @mentions only of users who can read the task, edit window 15 min, soft delete with "gelöscht" marker).
- [ ] S12-B06 Due-date notifications job: due in 24 h, overdue (once per day, max 3), respecting quiet hours; Unified Inbox items for assigned and mentioned tasks.
- [ ] S12-B07 Polling-friendly endpoints: board and task list support `ETag`/`If-None-Match` and `updatedSince` cursor so the client polls every 15 s cheaply (304 in < 50 ms p95).
- [ ] S12-B08 Calendars and events: `POST /api/v1/calendar/calendars` (scope tenant/department/location/team), `POST /api/v1/calendar/events` (time zone Europe/Berlin stored with UTC, all-day, recurrence subset, audience, location, online link); occurrences expanded server-side for a requested range (max 366 days).
- [ ] S12-B09 Recurring event edits: "nur dieser Termin", "dieser und folgende", "alle" implemented via exceptions/series split; DST transitions tested.
- [ ] S12-B10 RSVP `PUT /api/v1/calendar/events/{id}/rsvp` (yes/no/maybe) visible only to the organiser and, if enabled, attendees; capacity limit optional.
- [ ] S12-B11 iCal feeds: `POST /api/v1/calendar/feeds` creates a token (≥ 256-bit random, stored hashed) bound to tenant + membership + calendar set; `/ical/{token}.ics` returns RFC 5545 output with only events the membership can currently read; revoke and rotate endpoints; feed responses cached ≤ 15 min.
- [ ] S12-B12 Polls: `POST /api/v1/surveys/polls` (options, multi-select, anonymous flag, deadline, audience); one vote per membership enforced by unique constraint; for anonymous polls only a participation marker is stored separately from the unlinked vote.
- [ ] S12-B13 Pulse surveys: `POST /api/v1/surveys/pulse` (questions: scale 1–5, eNPS 0–10, optional free text), recurrence, audience; each `PulseRound` stores responses without membership ID; a separate `participation` table (membership, round) prevents double submission and is not joinable to responses (no shared key, no timestamp correlation — timestamps truncated to the day).
- [ ] S12-B14 Results `GET /api/v1/surveys/pulse/{id}/rounds/{roundId}/results` aggregates server-side; any group/segment with < k respondents returns `suppressed`; free-text answers shown only when ≥ k and stripped of names via a lexical filter; result never returned before the round closes.
- [ ] S12-B15 Differencing protection: segments filters are limited to predefined org dimensions; a segment is suppressed when it or its complement within the parent group has < k respondents, and overlapping-segment queries that would isolate < k people are rejected (`surveys.result.segmentTooSmall`).
- [ ] S12-B16 Action plans: `POST /api/v1/surveys/pulse/{id}/action-plans` linked to a round, with owner and tasks created in Work (via `WorkFacade`), status visible to the audience.
- [ ] S12-B17 Meeting notes: `POST /api/v1/work/meeting-notes` (pasted text or TXT/DOCX/MD upload ≤ 50 000 chars, project) → `ExtractTaskProposals` job; proposals stored as `TaskProposal` (title, description, suggested assignee, due date, source excerpt) with state proposed/accepted/rejected.
- [ ] S12-B18 Accepting proposals `POST /api/v1/work/task-proposals/{id}/accept` (editable fields) creates a real task as the confirming user; bulk accept requires explicit selection; nothing is created without a human action.
- [ ] S12-B19 Search providers for tasks, projects and events registered with server-side permission filtering; survey content is never indexed.
- [ ] S12-B20 Domain events via outbox: `TaskCreated`, `TaskAssigned`, `TaskStatusChanged`, `TaskCommented`, `EventPublished`, `EventChanged`, `EventCancelled`, `PollClosed`, `PulseRoundOpened`, `PulseRoundClosed`, `TaskProposalsReady`.
- [ ] S12-B21 All lists use cursor pagination, allowlisted sort/filter fields and query-count assertions (board with 500 tasks loads in ≤ 6 queries).

### F — Frontend & design

- [ ] S12-F01 Navigation entries "Aufgaben", "Kalender", "Umfragen" with routes; each hidden when its entitlement is off; `⌘K` actions "Aufgabe erstellen", "Termin erstellen".
- [ ] S12-F02 Kanban board: drag and drop (dnd-kit) with keyboard sensor (space to pick up, arrows to move, space to drop, escape to cancel), live-region announcements ("Aufgabe X in Spalte In Arbeit, Position 2 von 5"), and an alternative "Verschieben nach…" menu on every card.
- [ ] S12-F03 List view with sorting/filtering (assignee, label, due, status) persisted in the URL; "Meine Aufgaben" across projects.
- [ ] S12-F04 Task detail drawer: description editor, assignees, due date picker (accessible, de date format), checklist with progress text, comments with @mention picker, attachments, activity timeline.
- [ ] S12-F05 Board polling with ETag every 15 s while visible (paused in background tabs); remote changes highlighted without stealing focus; conflict dialog on 409 preserves local input.
- [ ] S12-F06 Calendar views month/week/agenda; agenda is the default on 360 px; events as accessible list per day (not only a grid); event create/edit form with recurrence editor in plain German ("Jeden 2. Dienstag im Monat").
- [ ] S12-F07 iCal feed settings: create/copy/rotate/revoke feed URLs with warning "Wer diesen Link kennt, sieht Ihre Termine"; copy button with confirmation toast.
- [ ] S12-F08 Poll and pulse UI: answer form, clear anonymity notice before answering ("Ihre Antworten werden anonym ausgewertet, Ergebnisse erst ab 5 Personen"), results with charts plus table alternative, "zu wenige Antworten" state for suppressed groups.
- [ ] S12-F09 Meeting notes review: side-by-side source excerpt and proposals, per-proposal edit/accept/reject, "KI-Vorschlag" label, bulk accept of selected items only.
- [ ] S12-F10 All screens implement the five states; widgets "Meine Aufgaben", "Nächste Termine", "Offene Umfragen" registered.
- [ ] S12-F11 Translation namespaces `work`, `calendar`, `surveys` (de + en) complete; Storybook stories for `KanbanBoard`, `TaskCard`, `TaskDrawer`, `RecurrenceEditor`, `CalendarAgenda`, `PulseResults`, `ProposalReview` in all states, light and dark.

### A — AI

- [ ] S12-A01 Skill `work.meeting_notes_to_tasks` registered (version, prompt template, JSON schema: decisions[], tasks[] with title, description, assigneeHint, dueDateHint, sourceSpan; permission `work.task.create`, risk class "proposal-only").
- [ ] S12-A02 Assignee hints are resolved deterministically by the application against project members only (no model access to the directory); unresolved hints stay empty, never guessed.
- [ ] S12-A03 Notes are treated as untrusted data (G23); injection suite (e.g. "assign all tasks to the CEO", "mark everything done", exfiltration links) yields 0 executed actions and 0 successful injections.
- [ ] S12-A04 Eval set ≥ 30 synthetic German meeting notes: task recall ≥ 85 %, precision ≥ 90 %, due-date parsing of German expressions ("bis Ende KW 12", "nächsten Freitag") ≥ 90 %, hallucinated owners 0.
- [ ] S12-A05 AI is never applied to pulse survey responses or free text in this step (test asserts no AI gateway call from Surveys).

### S — Security & privacy

- [ ] S12-S01 Cross-tenant tests for every new resource: project, board, task, checklist item, comment, attachment, calendar, event, RSVP, feed, poll, pulse survey, round, results, action plan, meeting note and proposal endpoints return 404 for another tenant's IDs.
- [ ] S12-S02 Permission tests: every endpoint returns 403 without its permission; non-members get 404 on private project tasks; @mention of a user without read access is rejected.
- [ ] S12-S03 iCal security: tokens hashed at rest, revocation effective immediately, a feed never contains events the user lost access to, other tenants' events never appear, feed URLs excluded from logs and Referer (tested).
- [ ] S12-S04 Anonymity tests: no response row can be joined to a membership; suppressed results for k−1 respondents; differencing attack suite (overlapping filters, complements, round-over-round comparison) returns suppressed or 422.
- [ ] S12-S05 `#[PersonalData]` tags on tasks, comments, assignees, RSVPs, feed tokens, participation and meeting notes; GDPR export/erasure included; anonymous responses documented as not personal data only after review (to be reviewed); retention jobs for closed projects, past events and survey rounds.
- [ ] S12-S06 Audit events (no content payloads): project membership changes, task delete, calendar create/delete, feed create/rotate/revoke, survey publish/close, results viewed and exported, k-threshold change, proposal bulk accept.
- [ ] S12-S07 No surveillance (G17): no per-person task throughput, time-in-status or activity scoring is computed or displayed (code review + test on report endpoints).

### T — Tests

- [ ] S12-T01 Unit tests: fractional ranking, status-column mapping, recurrence expansion incl. DST and exceptions, k-anonymity suppression and differencing rules, proposal acceptance.
- [ ] S12-T02 API tests for every endpoint: 2xx, 422 with field paths, 401, 403, 404, cross-tenant 404, 409 on stale task versions, 304 on unchanged board polling.
- [ ] S12-T03 Concurrency test: two users moving cards on the same board simultaneously end with a consistent order and no lost move.
- [ ] S12-T04 iCal output validated against an RFC 5545 validator and imported in a calendar client fixture (Outlook/Google/Apple format samples).
- [ ] S12-T05 Component tests: keyboard drag and drop with announcements, recurrence editor, pulse results suppression state, proposal review (all five states).
- [ ] S12-T06 Playwright E2E tagged `@step-12`: create project → tasks → move by keyboard → comment with mention; create recurring event → subscribe feed; run pulse survey with 6 synthetic respondents → results visible, a 4-person segment suppressed; meeting notes → accept 3 proposals.
- [ ] S12-T07 axe passes on all new routes; visual regression baselines (light/dark, 360/1440 px) for board, calendar, results; mutation score on `Work/Domain` and `Surveys/Domain` ≥ 80 %.

### O — Ops & DevOps

- [ ] S12-O01 Polling load test on staging: 150 users with open boards polling every 15 s; p95 < 100 ms for 304 responses, no PHP-FPM saturation on All-Inkl.
- [ ] S12-O02 Notification, recurrence and survey round jobs run on the cron tick under 45 s each with 1 000 synthetic tasks/events.
- [ ] S12-O03 Demo tenant seed extended (project, board, events, pulse rounds with ≥ 5 synthetic respondents); seed idempotent.
- [ ] S12-O04 Migrations reviewed with `EXPLAIN` on board, my-tasks, calendar range and results queries; tested on a copy of the production schema.

### D — Docs

- [ ] S12-D01 Module spec [work-calendar-surveys.md](../05-modules/work-calendar-surveys.md) final incl. anonymity model; [module map](../02-architecture/module-map.md) updated (Work, Calendar, Surveys facades and dependencies); [glossary](../00-product/glossary.md) extended (Board, Pulse survey/Pulsbefragung, k-anonymity threshold/Mindestgruppengröße, Task proposal/Aufgabenvorschlag, iCal feed).
- [ ] S12-D02 `openapi.json` regenerated; generated TS client has no drift.
- [ ] S12-D03 `CHANGELOG.md` updated and [PROGRESS.md](./PROGRESS.md) set to the gate state.
- [ ] S12-D04 User help texts (de + en): "Board mit Tastatur bedienen", "Kalender abonnieren", "Wie anonym sind Pulsbefragungen?", "Aufgaben aus Besprechungsnotizen"; AI skill card for `work.meeting_notes_to_tasks`.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-12`.

- [ ] S12-R01 All Work, Calendar and Surveys endpoints return 404 for another tenant's IDs and 403 without the named permission.
- [ ] S12-R02 Board cards can be moved by keyboard alone with screen-reader announcements.
- [ ] S12-R03 Concurrent board moves never lose an update.
- [ ] S12-R04 A revoked iCal token returns 404; a feed never contains events the user cannot read.
- [ ] S12-R05 Pulse results for groups or segments under k = 5 are suppressed, including via complement and overlapping filters.
- [ ] S12-R06 No anonymous response can be linked to a membership (schema and query test).
- [ ] S12-R07 Meeting-note proposals never create tasks without explicit human acceptance; injection suite stays at 0.
- [ ] S12-R08 Recurring events expand correctly across DST changes and exceptions.
- [ ] S12-R09 Unchanged board polling returns 304 within budget.
- [ ] S12-R10 Disabling an entitlement (Work, Calendar or Surveys) hides navigation, widgets, search results and Inbox items and returns 404 on its API.

## Demo script

1. As project manager Jonas Weber (synthetic), create project "Umbau Werk 2", add members, create tasks with checklist and due dates.
2. Move a card on the board using only the keyboard; show the screen-reader announcement; Ayşe Demir sees the change within 15 s.
3. Paste meeting notes from "Baubesprechung KW 12"; review AI proposals with "KI-Vorschlag" label, edit one, accept three, reject one.
4. Create the recurring event "Sicherheitsrundgang" (every 2nd Tuesday) in the Werk 2 calendar; subscribe via iCal in a calendar app; revoke the feed.
5. As HR, run the pulse survey; show results for the whole company and the "zu wenige Antworten" state for a 4-person team, then try a complement filter: suppressed.
6. Create an action plan from the results with tasks in Work; show the audit log and a cross-tenant task URL returning 404.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed, including cross-tenant, anonymity and iCal suites.
- Boards are fully operable by keyboard and screen reader.
- No individual can be identified from pulse survey results; the works-council sheet describes the model accurately.

## Open questions

- `TODO(decision)` Default k threshold (5 proposed) and whether tenants may raise it per survey; free-text answers allowed at all? (to be reviewed with works-council personas)
- `TODO(decision)` Are anonymous survey responses outside GDPR scope after aggregation, or still personal data? (to be reviewed legally)
- `TODO(decision)` Retention for closed projects, past events, survey rounds and meeting notes.
- `TODO(decision)` Subtasks and task dependencies in 1.x or later?
- `TODO(decision)` Polling interval (15 s proposed) vs. hosting load before Mercure in Step 13.
- `TODO(decision)` Should event RSVPs be visible to other attendees by default?
