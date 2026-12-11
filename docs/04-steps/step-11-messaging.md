# Step 11 — Messaging & channels

> **Goal:** Employees can talk to each other in direct messages, group chats and public/private channels with threads, mentions, reactions and attachments. The experience is calm, fast and private, and it runs on shared hosting through smart polling.
> **Why now:** The pilot (Step 10) proved the core workplace. Messaging is the most frequent daily interaction and the first collaboration feature users ask for. It builds on Notifications, Files and the Directory (Step 04) and prepares the real-time port that Step 13 swaps to Mercure.
> **Prerequisites:** Steps 00–10 ✅ · Master check passed
> **Modules touched:** Messaging (new), Notification, Files, Search, Organisation (read facade), Dashboard, Audit, Tenant (settings)
> **Ideas included:** — (the I-03 auto-translation toggle is reused for messages only if the tenant enables it; see open questions)
> **Module spec:** [05-modules/messaging.md](../05-modules/messaging.md) (written at kickoff)

---

## Scope

**In scope**

- Direct messages (1:1), group chats (up to a configurable maximum, default 50) and channels (public and private)
- Threads (one level of replies), `@mentions` (person, `@channel`, `@here` with limits), emoji reactions
- Editing and deleting messages under a tenant-configurable policy, with "edited" / "deleted" markers
- Attachments through the Files module (internal users only, allowlist + `NullScanner` until Step 13)
- Read state per member, unread counts and an "unread since" divider
- Per-tenant retention policy for messages and attachments, executed by scheduled jobs
- Search inside conversations the user is a member of (MySQL FULLTEXT)
- Live updates through the `RealtimePublisher` port and the client `useLiveChannel` hook (smart polling on shared hosting)
- Minimal, privacy-respecting presence (opt-in "available / busy / away" set by the user; **no** "last seen" tracking by default)
- Report message → moderation queue for tenant admins under a documented policy
- Notifications, per-conversation mute, Do-Not-Disturb, lock-screen-safe push text
- Mobile-first chat UX (360 px), keyboard shortcuts and screen-reader support

**Out of scope (deferred)**

- Mercure real-time (server push) → Step 13 (only the adapter changes)
- Attachment malware scanning with ClamAV → Step 13
- Audio/video calls, screen sharing and voice messages → backlog (not planned)
- Message-based automations ("when a message in #x contains…") → Step 25
- External guests / customers in channels → not planned (customers use the portal in Step 15)
- Microsoft Teams / Slack bridges → Step 26
- AI summaries of channels → backlog (needs a separate privacy review; see open questions)

## Deliverables

1. Messaging module (`src/Messaging`) with conversations, memberships, messages, threads, reactions, read markers and moderation reports.
2. Chat UI: conversation list, conversation view, thread drawer, channel browser, composer with mentions and attachments.
3. `useLiveChannel` client hook + `PollingRealtimePublisher` adapter with ETag, visibility awareness and backoff.
4. Tenant settings page for messaging policy (edit/delete windows, retention, channel creation rights, moderation contacts).
5. Works council information sheet and user-facing "Who can read my messages?" privacy notice.

---

## Checklist

### P — Product & spec

- [ ] S11-P01 Module spec [messaging.md](../05-modules/messaging.md) written and reviewed (personas, user stories, acceptance criteria, permissions, data, retention, AI skills, risks).
- [ ] S11-P02 Works council information sheet generated from the spec (data stored, purpose, who can access what, retention, explicit statement "no reading of private messages by managers, no activity scoring").
- [ ] S11-P03 Access policy documented: who may read which conversation (members only; tenant admins see message content **only** through a reported message, never by browsing). Reviewed by the product owner.
- [ ] S11-P04 Edit/delete policy defined with tenant-configurable defaults (edit window default 24 h, author delete anytime, admin removal only via moderation) and what evidence is kept (`TODO(decision)` legal retention of deleted content).
- [ ] S11-P05 Retention options defined per tenant (e.g. 90 days, 1 year, 3 years, unlimited) separately for DMs/groups and channels, with the default `TODO(decision)`.
- [ ] S11-P06 Presence model defined: user-set status only, auto-"away" only from the user's own client inactivity (no server-side last-seen), and an off switch per tenant.
- [ ] S11-P07 Glossary entries added: Conversation (Unterhaltung), Channel (Kanal), Thread, Mention (Erwähnung), Reaction (Reaktion), Mute (Stummschalten).

### B — Backend

- [ ] S11-B01 Entities `Conversation` (type `direct|group|channel`, visibility `public|private`, name, topic, archived_at), `ConversationMember` (role `owner|admin|member`, muted_until, last_read_message_id, notification_level), `Message`, `MessageReaction`, `MessageAttachment`, `MessageReport` — all `TenantOwned`, UUIDv7, indexes starting with `tenant_id`.
- [ ] S11-B02 Direct conversations are unique per pair of members `(tenant_id, member_hash)`; opening a DM twice returns the existing conversation (idempotent).
- [ ] S11-B03 Permissions registered: `messaging.message.send`, `messaging.conversation.create_group`, `messaging.channel.create`, `messaging.channel.manage`, `messaging.channel.browse`, `messaging.message.moderate`, `messaging.settings.manage`; mapped to role templates (employee gets send/create_group/browse).
- [ ] S11-B04 Voters enforce membership on every read and write: non-members get 404 for private conversations; public channels are readable via browse but writing requires joining.
- [ ] S11-B05 Endpoints: `GET/POST /api/v1/messaging/conversations`, `GET /api/v1/messaging/conversations/{id}`, `POST /api/v1/messaging/conversations/{id}/members`, `DELETE …/members/{userId}`, `POST …/join`, `POST …/leave`, `POST …/archive`.
- [ ] S11-B06 Message endpoints: `GET /api/v1/messaging/conversations/{id}/messages?cursor=&limit=&around=`, `POST …/messages` (with `client_message_id` for idempotent retries), `PATCH /api/v1/messaging/messages/{id}`, `DELETE /api/v1/messaging/messages/{id}`.
- [ ] S11-B07 Threads: `parent_message_id` (one level only), `reply_count` and `last_reply_at` maintained on the parent; `GET /api/v1/messaging/messages/{id}/replies` paginated.
- [ ] S11-B08 Mentions parsed server-side from a structured body (Tiptap JSON, sanitised); mentions of non-members are rejected with a 422 offering "add to conversation"; `@channel`/`@here` restricted to channel admins in channels with > 20 members.
- [ ] S11-B09 Reactions: `PUT/DELETE /api/v1/messaging/messages/{id}/reactions/{emoji}`; emoji validated against an allowlist; one reaction per user per emoji; aggregated counts returned without N+1.
- [ ] S11-B10 Edit/delete rules enforced in the domain: author only, within the tenant edit window; delete replaces the body with a tombstone ("Nachricht gelöscht"), removes attachments from storage and keeps only metadata required by the policy.
- [ ] S11-B11 Attachments: upload through the Files facade, linked to the message; download authorised by conversation membership; size and MIME allowlist from tenant settings; `NullScanner` logs the risk.
- [ ] S11-B12 Read state: `POST /api/v1/messaging/conversations/{id}/read` (monotonic `last_read_message_id`, never moves backwards); unread and mention counts computed per member with one query for the whole conversation list.
- [ ] S11-B13 Live update endpoint `GET /api/v1/messaging/updates?since=<cursor>` returning a compact change feed (new/edited/deleted messages, reactions, read counts) with ETag/`304 Not Modified`, served by `PollingRealtimePublisher` behind the `RealtimePublisher` port.
- [ ] S11-B14 Domain events via outbox: `MessagePosted`, `MessageEdited`, `MessageDeleted`, `MemberAdded`, `MemberRemoved`, `ChannelCreated`, `ChannelArchived`, `MessageReported`.
- [ ] S11-B15 Notification listener: mentions and DMs notify (in-app, email digest, PWA push); muted conversations and DND suppress everything except direct mentions if the user chose so; push text is generic by default ("Neue Nachricht von Anna") without message content.
- [ ] S11-B16 Search provider: messages indexed in MySQL FULLTEXT with `tenant_id` and `conversation_id`; query filtered by the user's current memberships **inside** the SQL; deleted and retention-expired messages removed from the index.
- [ ] S11-B17 Retention job (Scheduler, chunked < 45 s): hard-deletes messages, reactions and attachments older than the tenant policy; logs counts per tenant (no content); idempotent.
- [ ] S11-B18 Moderation: `POST /api/v1/messaging/messages/{id}/report` (reason category + optional note); admins with `messaging.message.moderate` see the reported message and ±5 context messages only; actions `dismiss`, `hide_message`, `warn_author` (manual note); every view and action audited.
- [ ] S11-B19 Presence: `PUT /api/v1/messaging/presence` (status + optional expiry) stored per user; no timestamps of activity are persisted; tenant switch `messaging.presence.enabled`.
- [ ] S11-B20 Deactivated users: memberships kept for history, displayed as "ehemalige/r Mitarbeiter/in" after anonymisation; they are excluded from pickers and mentions.
- [ ] S11-B21 Rate limits on message send (e.g. 30/min per user) and report (10/h per user) with Problem Details 429.

### F — Frontend & design

- [ ] S11-F01 Messaging routes `/messages`, `/messages/:conversationId`, `/messages/:conversationId/thread/:messageId`, `/messages/channels` (browser), with search params validated by TanStack Router.
- [ ] S11-F02 Conversation list with sections (Unread, Channels, Direct messages), unread badges (icon + number, not colour only), muted indicator and virtualisation beyond 100 rows.
- [ ] S11-F03 Conversation view: virtualised message list, day separators, "Neue Nachrichten" divider, grouped consecutive messages, jump-to-latest button, stable scroll position when older messages load (zero layout shift).
- [ ] S11-F04 Composer based on `RichTextEditor` + `MentionInput`: Enter sends / Shift+Enter newline (configurable), draft persisted per conversation in session storage, paste/drag files into `FileDrop`, upload progress and cancel.
- [ ] S11-F05 Optimistic send with pending/failed states and "Erneut senden"; retries reuse `client_message_id` so no duplicates appear.
- [ ] S11-F06 Thread drawer (right context panel on desktop, full-screen sheet on mobile) with reply count and "Auch im Kanal posten" option.
- [ ] S11-F07 Message actions menu (react, reply in thread, edit, delete, copy link, report) reachable by keyboard and long-press on touch; delete uses `ConfirmDialog` naming the message.
- [ ] S11-F08 `useLiveChannel(topic)` hook: polls `/updates` with ETag, 3 s when the conversation is focused, 15–30 s in background tabs, pauses when hidden, exponential backoff on errors, and resumes on focus; updates TanStack Query caches without refetching the whole list.
- [ ] S11-F09 Channel browser and creation dialog (name, topic, public/private, initial members via `AudiencePicker` for people only); channel settings (rename, topic, members, archive).
- [ ] S11-F10 Mute options (1 h, 8 h, 1 week, until unmuted), notification level per conversation (all / mentions / nothing) and DND in the user menu.
- [ ] S11-F11 Presence UI: small status dot with text tooltip/label, user-set status only; hidden entirely when the tenant disables presence.
- [ ] S11-F12 In-conversation search with highlighted results and jump-to-message (`around=` loading).
- [ ] S11-F13 Five states for every view: skeleton list/messages, helpful empty states ("Starten Sie eine Unterhaltung"), recoverable errors, success, and permission-limited (e.g. read-only archived channel).
- [ ] S11-F14 Accessibility: message list is a `log` region with polite announcements for incoming messages (throttled), focus management between list, composer and thread, shortcuts (`⌘K` → "Nachricht an…", `Alt+↑/↓` next unread) registered in the central registry.
- [ ] S11-F15 Mobile UX at 360 px: list → conversation → thread navigation with back gestures, composer above the on-screen keyboard, 44×44 px touch targets, no horizontal scroll with long German words or URLs.
- [ ] S11-F16 Privacy notice inside every conversation header popover: "Wer kann diese Nachrichten lesen?" (members, retention period, moderation only on report).
- [ ] S11-F17 de and en translations complete (namespace `messaging`), ICU plurals for counts ("3 neue Nachrichten").
- [ ] S11-F18 Dashboard widget "Ungelesene Nachrichten" and Unified Inbox items for mentions.

### A — AI

- [ ] S11-A01 No AI reads or summarises conversations in this step; messages are **excluded** from RAG indexes and from "Mein Tag" content (only an unread count may appear). Verified by an eval/permission test.
- [ ] S11-A02 The writing assistant (I-28) is available in the composer on explicit user action only; the draft is labelled with the AI badge until the user edits/sends; nothing is sent automatically.
- [ ] S11-A03 If message auto-translation is enabled by the tenant (`TODO(decision)`), translations are on-demand per message, labelled "KI-übersetzt" with the original one tap away, and not stored beyond the cache retention.

### S — Security & privacy

- [ ] S11-S01 Cross-tenant tests for every new resource (conversation, member, message, reaction, attachment, report, presence): other tenant's ID → 404.
- [ ] S11-S02 Membership tests: a non-member of a private conversation gets 404 on read, messages, replies, attachments, search hits and updates feed; a removed member loses access immediately.
- [ ] S11-S03 Permission tests: every endpoint returns 403 without its permission (e.g. channel creation without `messaging.channel.create`).
- [ ] S11-S04 Admin non-access test: a tenant admin without membership cannot read a private conversation through any endpoint; moderation context is limited to reported message ±5.
- [ ] S11-S05 `#[PersonalData]` tags on message bodies, attachments, presence and reports with retention; export ("Meine Daten") includes messages the user authored; deletion/anonymisation replaces author with a placeholder.
- [ ] S11-S06 Audit events (no content payload): channel created/archived, member added/removed by admin, moderation report viewed, moderation action, retention policy changed, retention run summary.
- [ ] S11-S07 XSS tests: message bodies are stored as structured JSON, rendered only through `RichTextView` (DOMPurify); link previews disabled or server-fetched with SSRF protection (`TODO(decision)`).
- [ ] S11-S08 Logs and error tracking never contain message bodies, file names or mention text (log sampling test).
- [ ] S11-S09 Push and email notifications contain no message content by default; tenant can opt in to previews only for non-lock-screen channels.

### T — Tests

- [ ] S11-T01 Domain unit tests: edit window, delete tombstone, monotonic read marker, thread depth limit, DM uniqueness, mention rules (Infection MSI ≥ 80 %).
- [ ] S11-T02 API tests for every endpoint: 2xx, 422 with field paths, 401, 403, 404, cross-tenant 404, 409 on concurrent channel settings edits, 429 rate limit.
- [ ] S11-T03 Query-count assertions: conversation list with unread counts and message page with reactions use a constant number of queries.
- [ ] S11-T04 Realtime contract tests: `/updates` returns 304 with unchanged ETag; a posted message appears in the next poll for members only.
- [ ] S11-T05 Retention job integration test on MySQL: expired messages, reactions, attachments and index rows are removed; non-expired survive; second run is a no-op.
- [ ] S11-T06 Component tests (Vitest/Storybook) for message item, composer, thread drawer and conversation list in all five states, plus keyboard interaction.
- [ ] S11-T07 E2E tagged `@step-11`: two users exchange DMs, create a private channel, reply in a thread, mention, react, edit, delete, attach a file, mute; run on Chromium, WebKit and mobile viewport with axe.
- [ ] S11-T08 Load test (k6 on staging): 50 concurrent users polling and posting for 10 min stays within API p95 budgets and keeps cron queue lag p95 < 2 min.

### O — Ops & DevOps

- [ ] S11-O01 Polling load verified on All-Inkl staging (requests/min, PHP worker usage); results recorded and compared with the ADR-0002 migration trigger "messaging needs real-time".
- [ ] S11-O02 `messaging.updates` endpoint excluded from verbose access logging and cached headers set correctly (`Cache-Control: private, no-store` + ETag).
- [ ] S11-O03 Retention and index-cleanup jobs scheduled and visible in `/health/ready` job status; failures alert.
- [ ] S11-O04 Feature entitlement `messaging` registered: disabling hides navigation, widgets, search results and inbox items, and the API returns 404.

### D — Docs

- [ ] S11-D01 Module spec, module map, glossary, OpenAPI and CHANGELOG updated.
- [ ] S11-D02 Works council sheet and end-user privacy notice ("Wer kann meine Nachrichten lesen?") published in the help section.
- [ ] S11-D03 Architecture overview documents the `RealtimePublisher` polling contract that Step 13 must keep compatible.
- [ ] S11-D04 [PROGRESS.md](./PROGRESS.md) updated and gate report written.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-11`.

- [ ] S11-R01 A non-member (including a tenant admin) can never read a private conversation, its messages, attachments or search hits (API test).
- [ ] S11-R02 Cross-tenant access to any messaging resource returns 404.
- [ ] S11-R03 A message posted by user A appears for member B via `useLiveChannel` within the polling interval (or push after Step 13) and the unread count increments.
- [ ] S11-R04 Retrying a send with the same `client_message_id` never creates a duplicate.
- [ ] S11-R05 Edits outside the tenant edit window are rejected; deleted messages show a tombstone and their attachments are no longer downloadable.
- [ ] S11-R06 The retention job deletes expired messages and their search index entries.
- [ ] S11-R07 Notifications and push payloads never contain message content by default; muted conversations do not notify.
- [ ] S11-R08 Messages never appear in AI assistant answers or RAG sources.
- [ ] S11-R09 No "last seen" timestamp is exposed by any API response.
- [ ] S11-R10 Disabling the `messaging` entitlement returns 404 on all messaging endpoints and hides navigation.

## Demo script

1. Sign in as Anna (employee, demo tenant "Muster Maschinenbau GmbH") on desktop and as Mehmet on a 360 px phone viewport.
2. Anna opens a DM with Mehmet via `⌘K` → "Nachricht an Mehmet", sends a message with an attachment; it appears on Mehmet's phone within seconds and the unread badge updates.
3. Mehmet replies in a thread and reacts; Anna edits her message (shows "bearbeitet"), then deletes another (tombstone).
4. Anna creates the private channel `#werk-2-instandhaltung`, adds three people, uses `@Mehmet`; Mehmet mutes the channel for 1 h and the mention still notifies only if chosen.
5. Search for "Ersatzteil" — only conversations Anna is a member of are returned.
6. Mehmet reports a message; the tenant admin sees only the reported message with context and dismisses it; show the audit entries (no content).
7. Show the tenant messaging settings (retention, edit window, presence off) and the works council sheet.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- Polling load on staging is within budgets, or the Step 13 trigger is formally raised in PROGRESS.md.
- Membership-based privacy is proven by automated tests, including the tenant-admin non-access test.

## Open questions

- `TODO(decision)` Default message retention for DMs/groups vs. channels, and whether deleted message content must be retained for legal evidence (to be reviewed).
- `TODO(decision)` Default edit window (24 h?) and whether admins may delete messages outside moderation.
- `TODO(decision)` Link previews: none, or server-side fetch with SSRF protection?
- `TODO(decision)` Should tenants be able to enable on-demand AI translation of messages (I-03 extension)?
- `TODO(decision)` Maximum group chat size and whether `@here` is allowed at all.
- `TODO(decision)` Should AI channel summaries ever be offered (requires separate works council and privacy review)?
