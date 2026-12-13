# Step 24 — Voice: whistleblowing, ideas, kudos

> **Goal:** Employees can raise concerns safely and anonymously through an internal reporting channel, submit improvement ideas that are evaluated transparently, and thank colleagues publicly without anyone being ranked.
> **Why now:** Companies in Germany with 50 or more employees must run an internal reporting channel (HinSchG; scope to be reviewed). This is a strong reason to buy for our target customers. It needs the VPS infrastructure (Step 13: encryption key storage, ClamAV, separate log handling) and the mature permission model from People (Step 22). Ideas and kudos complete the "voice of the employee" area. This step ends phase G, so rollback is tested at the gate.
> **Prerequisites:** Steps 00–23 ✅ · Master check passed
> **Modules touched:** Voice (new), Organisation, Files, Notification, Audit, Identity (role restrictions), Dashboard, Search, Communication (kudos on the feed)
> **Ideas included:** I-12 (whistleblower channel, HinSchG), I-41 (ideas management), I-40 (kudos / recognition wall), I-15 (works council information sheet)
> **Module spec:** [05-modules/voice.md](../05-modules/voice.md) (written at kickoff)

---

## Scope

**In scope**

- **Whistleblowing channel** (I-12): anonymous or named reports through a separate, server-rendered route, a secure mailbox with a case code and password, encrypted report content at rest, no IP or user-agent logging on that route, a separate case-handler role, deadline tracking (acknowledgement and feedback, to be reviewed), case documentation and audit
- Recording of reports received by phone or in person by a case handler
- **Ideas management** (I-41): submit ideas (optionally anonymous towards evaluators), evaluation workflow, optional reward, status transparency
- **Kudos** (I-40): public thanks with company-value tags, a recognition wall and reactions. No points, no leaderboards, no per-person counts for managers.

**Out of scope (deferred)**

- External ombudsperson as a separate tenant user type with a dedicated login → backlog (`TODO(decision)`)
- Reporting to external authorities (external channels) → information page only, no integration
- Reward payouts through payroll → not planned (export only, [Step 28](./step-28-integrations-api-sso.md))
- Ideas and kudos reports beyond the basics in this step → [Step 27](./step-27-reporting-automation.md)
- Any AI processing of whistleblowing reports → not planned

## Deliverables

1. The `Voice` module with three sub-areas: `Whistleblowing`, `Ideas` and `Kudos`.
2. A public, server-rendered reporting channel at `/hinweis/{tenantSlug}` with a secure mailbox (`/hinweis/{tenantSlug}/postfach`).
3. A restricted case-handling workspace (`/voice/cases`) for case handlers only.
4. The ideas board (`/voice/ideas`) and the kudos wall (`/voice/kudos`) plus a kudos widget for the dashboard.
5. ADR "Encryption of whistleblowing content at rest" and the works council information sheet for Voice.

---

## Checklist

### P — Product & spec

- [ ] S24-P01 Module spec [voice.md](../05-modules/voice.md) written and reviewed (personas reporter, case handler, idea submitter, idea evaluator, employee; user stories; case and idea state machines; permissions; data; retention; risks).
- [ ] S24-P02 Works council information sheet for Voice generated (ideas, kudos and the reporting channel) and reviewed.
- [ ] S24-P03 Legal review completed (external): HinSchG scope and obligations, acknowledgement and feedback deadlines, documentation and retention period, confidentiality of identity, anonymous reporting, permitted case handlers, ideas reward rules (to be reviewed). Results are recorded in the module spec.
- [ ] S24-P04 Threat model for the reporting channel written: de-anonymisation through IP, user agent, timing, notification metadata, file metadata, writing style and access logs. Each threat has a control or an accepted residual risk.
- [ ] S24-P05 Ideas evaluation workflow agreed with the product owner (`submitted → in_review → accepted | rejected | parked → implemented`), including who may evaluate and how rewards are recorded.
- [ ] S24-P06 Kudos guidelines agreed: no points, no leaderboards, no per-person counts in management views, only k ≥ 5 aggregates per value tag.

### B — Backend

- [ ] S24-B01 `WhistleblowingReport` aggregate (case code, category, encrypted subject and body, optional encrypted reporter contact, `anonymous` flag, status `received → acknowledged → in_progress → feedback_given → closed`, due dates). The state machine is an explicit transition table with tests.
- [ ] S24-B02 Public report route `POST /hinweis/{tenantSlug}` (Twig + progressive enhancement): the request ignores any session cookie, creates no session, and generates a random case code (high entropy, not derived from time or ID) plus a reporter-chosen password (hashed with argon2id).
- [ ] S24-B03 No IP and no user agent are stored or logged for `/hinweis/*`: a dedicated Monolog channel drops request metadata, the reverse proxy excludes the path from access logs, rate limiting uses an in-memory sliding window without persisting IP values, and error tracking is disabled for the route.
- [ ] S24-B04 Secure mailbox: the reporter signs in with case code + password (rate-limited, progressive delay, generic error) and can read handler messages, reply and add attachments. The mailbox session is short-lived and separate from the main app session.
- [ ] S24-B05 Encryption at rest for report subject, body, messages, reporter contact and attachments: envelope encryption with a per-tenant data key (libsodium `secretbox`/XChaCha20-Poly1305), with the key-encryption key in the secret store (not the database). Key rotation command with re-wrap tested.
- [ ] S24-B06 Attachments: ClamAV scan, EXIF and document metadata stripping (images, PDF, Office) before storage, size limit, encrypted storage, decrypted only in memory for authorised handlers.
- [ ] S24-B07 Case-handler role: permission `voice.case.handle` is **not** part of any default role (not even Tenant Owner). Granting it requires `voice.case_handler.assign`, is audited and shows a confirmation that names the person. Tenant admins without the permission get 404 on all case endpoints.
- [ ] S24-B08 Deadline tracking: acknowledgement due date (7 days after receipt) and feedback due date (3 months after acknowledgement), both configurable and marked "(to be reviewed)". Reminders go to case handlers 2 days before and on the due date; overdue cases are flagged.
- [ ] S24-B09 Case documentation: internal notes (encrypted), measures taken, outcome category, closure reason. Recording of phone or in-person reports by a handler with the same structure and a flag for the intake channel.
- [ ] S24-B10 Notifications to handlers contain no content, category or reporter data ("A new report is waiting") and are batched with a random delay window to reduce timing correlation.
- [ ] S24-B11 Retention: closed cases are hard-deleted after a configurable period (default 3 years after closure, to be reviewed), including messages, attachments and keys. A legal-hold flag set by a handler blocks deletion and is audited.
- [ ] S24-B12 `Idea` aggregate (title, problem, proposal, expected benefit, category, location, attachments, optional "hide my name from evaluators"), evaluation workflow with evaluator assignment, comments, decision with reason, and `implemented` status with date.
- [ ] S24-B13 Idea reward: optional reward record (type `money|voucher|other`, amount via `brick/money`, decision date, approver) through the approval engine (I-34). No payout; exportable for payroll preparation later.
- [ ] S24-B14 Ideas status transparency: the submitter sees every status change and the reason; a public ideas board (tenant setting) shows accepted and implemented ideas with the submitter's name only if they opted in.
- [ ] S24-B15 `Kudos` (sender, one or more recipients, message, company-value tags, visibility `public|recipients_only`), reactions, a recipient "hide from wall" option, and reporting of inappropriate kudos to moderators (`voice.kudos.moderate`).
- [ ] S24-B16 The kudos API offers no endpoint that returns counts per person to anyone except the person themselves ("My kudos"). Value-tag aggregates are available only for groups ≥ 5.
- [ ] S24-B17 Events: `ReportReceived` (no content), `ReportAcknowledged`, `ReportClosed`, `IdeaSubmitted`, `IdeaStatusChanged`, `KudosGiven`. Whistleblowing events are not exposed to other modules, search, automations or webhooks.

### F — Frontend & design

- [ ] S24-F01 Reporting channel pages (Twig): calm, trustworthy design, plain-language explanation of anonymity, what happens next and deadlines, works without JavaScript, no third-party assets, and B1-level German copy.
- [ ] S24-F02 After submission, a clear screen shows the case code and the reminder to keep it safe ("We cannot restore it"), with copy and print buttons. The code is never sent by email unless the reporter enters an address.
- [ ] S24-F03 In-app link to the reporting channel shows a notice that the channel opens without the user's login and recommends a private window or another device.
- [ ] S24-F04 Case workspace: case list with due-date badges (icon + text), case detail with encrypted-content reveal on demand, message thread with the reporter, notes, status actions and a deadline timeline.
- [ ] S24-F05 Ideas board: submit form with a draft auto-save, list with status filters, idea detail with the status timeline and evaluator comments, evaluator queue in the Unified Inbox.
- [ ] S24-F06 Kudos wall and composer with value tags (chips), recipients via `AudiencePicker` (people only), reactions, and a subtle confirmation animation that respects reduced motion. No counters next to people.
- [ ] S24-F07 Dashboard widget "Recent kudos" and "My ideas" status; all screens have five states and complete de/en translations (`voice.*`).

### A — AI

- [ ] S24-A01 Whistleblowing content is never sent to any AI provider, never indexed for RAG or search, and no AI skill can access the `Voice/Whistleblowing` facade. A Deptrac rule and a test enforce this.
- [ ] S24-A02 Skill `voice.idea.similar`: when an idea is submitted, suggests possibly similar existing ideas (permission-filtered, titles only) as a hint; it never merges, rejects or evaluates ideas.
- [ ] S24-A03 Kudos composer uses the existing writing assistant (I-28) only on user request, labelled as AI. No AI generates kudos automatically.

### S — Security & privacy

- [ ] S24-S01 Cross-tenant tests (404) for reports, mailbox access, messages, attachments, ideas, rewards and kudos. A case code from tenant A never opens a mailbox in tenant B.
- [ ] S24-S02 Permission tests (403/404): users without `voice.case.handle`, including Tenant Owner and platform operators, cannot list or read cases; break-glass access does not include decrypted whistleblowing content.
- [ ] S24-S03 Log inspection test: submitting a report and using the mailbox produces no log line, audit field or error-tracking event that contains an IP address, user agent, case code or content.
- [ ] S24-S04 Audit events for case access (who opened which case when), status changes, handler assignment, legal hold, key rotation and deletion. The audit stores case IDs only, never content or reporter data.
- [ ] S24-S05 Database dump test: report content, messages and attachments are unreadable without the key-encryption key.
- [ ] S24-S06 Every Voice field is tagged `#[PersonalData]` with retention. Ideas and kudos are covered by export and deletion; anonymous reports are excluded from user export because they are not linked to an account.
- [ ] S24-S07 Brute-force protection on mailbox login verified (rate limit + progressive delay + generic errors); case codes have ≥ 80 bits of entropy.
- [ ] S24-S08 No kudos or idea view ranks people; reviewed in the gate report.

### T — Tests

- [ ] S24-T01 Unit tests: report and idea state machines, deadline calculation (incl. weekends, DST and month ends), case code generator entropy, encryption round trip and key rotation.
- [ ] S24-T02 API/functional tests: 2xx, 400/422, 401, 403/404, cross-tenant 404, 429 on mailbox login, for every endpoint.
- [ ] S24-T03 E2E `@step-24`: an anonymous reporter submits a report with an attachment (no JavaScript) → receives a case code → a case handler acknowledges → the reporter reads the reply in the mailbox → the handler gives feedback and closes the case.
- [ ] S24-T04 E2E `@step-24`: an employee submits an idea → an evaluator accepts it → a reward is approved → the submitter sees the status timeline.
- [ ] S24-T05 E2E `@step-24`: an employee gives kudos with value tags → it appears on the wall → the recipient hides it → it disappears from the wall.
- [ ] S24-T06 axe: 0 violations on the reporting channel, mailbox, case workspace, ideas and kudos routes.

### O — Ops & DevOps

- [ ] S24-O01 Reverse-proxy configuration excludes `/hinweis/*` from access logs, verified on staging by inspecting log files after a test report.
- [ ] S24-O02 The key-encryption key is stored in the secret store, included in the documented backup and recovery procedure, and a restore test decrypts a test report on a scratch environment.
- [ ] S24-O03 Migrations reviewed and upgrade-tested from `step-23-done`; scheduler entries for deadline reminders and retention.
- [ ] S24-O04 Phase G end: rollback to the previous release tested on staging.

### D — Docs

- [ ] S24-D01 Module spec, module map, glossary (Hinweisgebersystem, case code, case handler, Vorschlagswesen, Anerkennung), OpenAPI and CHANGELOG updated.
- [ ] S24-D02 ADR "Encryption of whistleblowing content at rest" accepted.
- [ ] S24-D03 Works council information sheet for Voice published; tenant admin guide for setting up case handlers and deadlines (de + en), marked "(to be reviewed)" where legal.
- [ ] S24-D04 Reporter-facing information text template (how the channel works, anonymity, deadlines, external reporting options) marked "(to be reviewed)".
- [ ] S24-D05 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-24`.

- [ ] S24-R01 Submitting a report and using the mailbox writes no IP address, user agent or case code to logs, audit or error tracking.
- [ ] S24-R02 The report route ignores the main app session: a logged-in user's report has no link to their account.
- [ ] S24-R03 Report content, messages and attachments are stored encrypted; a raw database read returns ciphertext only.
- [ ] S24-R04 Only users with `voice.case.handle` can list or read cases; Tenant Owner without it gets 404.
- [ ] S24-R05 Acknowledgement and feedback due dates are calculated and reminders are sent; overdue cases are flagged.
- [ ] S24-R06 Whistleblowing data never reaches AI, search, automations or webhooks.
- [ ] S24-R07 Closed cases are hard-deleted after the retention period unless a legal hold is set.
- [ ] S24-R08 No API returns kudos counts per person to anyone other than that person.
- [ ] S24-R09 An idea's submitter sees every status change with the reason.

## Demo script

1. Open `/hinweis/muster-maschinenbau` in a private window without JavaScript; submit an anonymous report with a photo; note the case code.
2. Show the staging access log and app log: no entry with IP or user agent for the report.
3. As a case handler, see "A new report is waiting" (no content); open the case, acknowledge it, send a question.
4. As the reporter, sign in to the mailbox with case code + password, read the question, reply.
5. As Tenant Owner without the case-handler permission, try to open the case list → not found.
6. Show the deadline timeline (acknowledgement and feedback dates) and the audit entry "case opened by …".
7. Submit an idea "Gabelstapler-Ladestation näher an Halle 3"; the similar-ideas hint appears; accept it as evaluator; approve a reward; show the submitter's timeline.
8. Give kudos to two colleagues with the value "Zusammenarbeit"; show the wall without counters; hide one as recipient.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed, including the phase-end rollback test.
- External legal review (P03) completed; the threat model (P04) has no open high risks.
- The encryption ADR is accepted and the key backup/restore was proven.
- No IP or user-agent data for the reporting channel exists anywhere (logs, audit, error tracking), confirmed in the gate report.

## Open questions

- `TODO(decision)` Confirm acknowledgement (7 days) and feedback (3 months) deadlines and the documentation retention period (to be reviewed).
- `TODO(decision)` Should external ombudspersons (lawyers) be supported as case handlers without a regular employee account?
- `TODO(decision)` Should named (non-anonymous) reports be allowed through the logged-in app, or only through the separate channel?
- `TODO(decision)` Ideas reward: only recorded, or also a configurable reward formula (to be reviewed with the works council)?
- `TODO(decision)` Is the public ideas board on by default or opt-in per tenant?
