# Step 04 — Workspace essentials

> **Goal:** The everyday frame of the workplace works: people get calm, controllable notifications, see everything that needs them in one Unified Inbox, start the day on a non-AI "Mein Tag" dashboard, find anything through `⌘K` and permission-filtered global search, create anything from one `+` button, find colleagues in a directory and org chart, and share files safely.
> **Why now:** Announcements (Step 05) and every later module plug into these services — notifications, inbox items, widgets, search providers, create actions and files. Building them once, before the first content module, prevents every module from inventing its own.
> **Prerequisites:** Steps 00–03 ✅ · Master check passed
> **Modules touched:** Notification (new), Search (new), Dashboard (new), Files (new), Organisation (directory, org chart, skills, birthdays), Identity (profile & preferences), Shared (realtime port)
> **Ideas included:** I-30 (Unified Inbox) · I-31 (universal create button) · I-43 (birthdays & anniversaries, opt-in) · I-44 (people directory, org chart, skills)
> **Module spec:** [05-modules/workspace-essentials.md](../05-modules/workspace-essentials.md) (written at kickoff)

---

## Scope

**In scope**

- Notifications: in-app list + bell, email (single + daily/weekly digest), per-type preferences, quiet hours, SMTP rate limiting
- Unified Inbox (I-30) with an `InboxItemProvider` contract, keyboard triage (done, snooze), counts
- Dashboard widget framework (registry, layout per user, entitlement/permission filtering) and the non-AI "Mein Tag" hero
- Universal create button (I-31) with a `CreateActionProvider` contract, also exposed in `⌘K`
- `⌘K` command palette: navigate, search, run actions
- Global search on MySQL FULLTEXT with a `SearchProvider` contract per module and a permission filter per provider
- Profile & preferences (photo, pronouns optional, contact, language, theme, density, notification settings) persisted server-side
- People directory, interactive org chart, skills and languages (I-44), reachability status (manual)
- Birthdays & work anniversaries, strictly opt-in (I-43)
- Files service: upload validation, storage via Flysystem, `NullScanner` behind a `MalwareScanner` port, signed downloads
- Realtime port: `RealtimePublisher` (server) + `useLiveChannel` (client) with smart polling

**Out of scope (deferred)**

- AI "Mein Tag" briefing → Step 07 (Step 04 ships the deterministic version)
- AI/natural-language search (I-25) and vector search → Step 07
- Web push (PWA) notifications → Step 18 (with the PWA); Teams/Outlook notifications → Step 28
- Real malware scanning (ClamAV), S3 storage, Mercure real-time → Step 13
- Channel-level live messaging intervals → Step 11 (reuses `useLiveChannel`)
- Qualification-based skills matrix → Step 22; attendance-based reachability → Step 19
- "My data" self-service → Step 10

## Deliverables

1. `src/Notification`, `src/Search`, `src/Dashboard`, `src/Files` modules with their public contracts (`NotificationPublisher`, `InboxItemProvider`, `SearchProvider`, `WidgetProvider`, `CreateActionProvider`, `FilesFacade`) documented for module authors.
2. API under `/api/v1/notifications`, `/api/v1/inbox`, `/api/v1/dashboard`, `/api/v1/search`, `/api/v1/me/preferences`, `/api/v1/directory`, `/api/v1/files`, `/api/v1/live` in `openapi.json`.
3. SPA: bell + notification center, Unified Inbox page, home dashboard with "Mein Tag", `+` menu, `⌘K` palette, search results page, profile/preferences, directory, org chart.
4. Reference implementations of every provider contract by Organisation (people, units) and Notification (inbox) so Step 05 can copy the pattern.
5. Realtime polling endpoint with ETag + `useLiveChannel` hook used by bell, inbox and dashboard counts.

---

## Checklist

### P — Product & spec

- [ ] S04-P01 Module spec [workspace-essentials.md](../05-modules/workspace-essentials.md) written and reviewed (personas, user stories, acceptance criteria, permissions, data, retention, AI skills = none, risks) for all six sub-areas.
- [ ] S04-P02 Permission catalogue: `notification.preference.manage_own`, `notification.tenant_defaults.manage`, `inbox.item.read_own`, `dashboard.layout.manage_own`, `dashboard.tenant_default.manage`, `search.query.execute`, `directory.person.read`, `directory.orgchart.read`, `directory.skill.manage_own`, `files.file.upload`, `files.file.read`, `files.file.delete_own`, `files.settings.manage`; role templates updated.
- [ ] S04-P03 Notification type catalogue format defined (key, owning module, default channels, digestible yes/no, mandatory yes/no, copy keys); mandatory types (e.g. security, acknowledgement deadlines) cannot be fully muted — listed and justified.
- [ ] S04-P04 Inbox item semantics defined: what is an inbox item vs. a notification, states (open, snoozed, done, obsolete), who completes it (user action vs. source module), keyboard shortcuts (`E` done, `S` snooze, `J/K` move, `Enter` open).
- [ ] S04-P05 "Mein Tag" non-AI composition defined: greeting, one-sentence summary ("3 Dinge brauchen Sie heute") built from counts, prioritised cards; no widget soup (max 6 widgets by default).
- [ ] S04-P06 Directory field visibility matrix (who sees phone, location, manager, skills, birthday) and opt-in model for birthdays/anniversaries (default off, revocable anytime, year never shown).
- [ ] S04-P07 File policy: allowed MIME types and extensions allowlist, max size per tenant plan (proposal 25 MB), image re-encoding, retention of orphaned uploads (24 h).

### B — Backend

- [ ] S04-B01 `Notification` (tenant-owned: recipient membership, type, title/body keys + params, link, source reference, read at, created at) and `NotificationPublisher::publish(type, recipients, payload)` called only from event subscribers; deduplication key prevents duplicates on event replay.
- [ ] S04-B02 API: `GET /api/v1/notifications` (cursor, unread filter), `POST /api/v1/notifications/{id}/read`, `POST /api/v1/notifications/read-all`, `GET /api/v1/notifications/unread-count`.
- [ ] S04-B03 `NotificationPreference` per membership × type × channel (in-app, email, digest) with quiet hours and timezone; tenant defaults (`notification.tenant_defaults.manage`); `GET/PUT /api/v1/me/preferences/notifications`.
- [ ] S04-B04 Email channel: Symfony Mailer + Messenger, localized templates (de/en, plain text + HTML), one-click unsubscribe per type (signed link, RFC 8058 `List-Unsubscribe-Post`), no content beyond title + link for sensitive types.
- [ ] S04-B05 SMTP rate limiter: global outbound budget per hour from ADR-0002 shared across tenants with fair per-tenant shares; mails over budget are deferred (not dropped) and digests are preferred when a backlog builds; metrics exposed.
- [ ] S04-B06 Digests: daily (configurable hour) and weekly, grouping unread digestible notifications; generated by cron in tenant/recipient chunks under 45 s; skipped when there is nothing new.
- [ ] S04-B07 `InboxItem` (tenant-owned: owner membership, source module/type/id, title key, due at, priority, state, snoozed until) maintained by modules through `InboxItemProvider` events (`InboxItemRequested`, `InboxItemResolved`); `GET /api/v1/inbox` (filters: type, due, state), `POST /api/v1/inbox/{id}/done|snooze|reopen`, `GET /api/v1/inbox/counts`.
- [ ] S04-B08 Inbox re-validation: opening or listing an item re-checks the source permission through the provider; items the user can no longer access are hidden and marked obsolete (no leaked titles).
- [ ] S04-B09 Dashboard: `WidgetProvider` registry (key, module, required permission/entitlement, sizes, data endpoint); `DashboardLayout` per membership with tenant default; `GET/PUT /api/v1/dashboard/layout`, `GET /api/v1/dashboard/widgets`.
- [ ] S04-B10 "Mein Tag" endpoint `GET /api/v1/dashboard/my-day` aggregates counts from inbox, notifications and registered contributors deterministically (no AI), returns the summary sentence key + params, and responds within the API p95 budget using per-request caching.
- [ ] S04-B11 `CreateActionProvider` registry: each module contributes create actions (key, label key, icon, permission, entitlement, route or dialog id); `GET /api/v1/create-actions` returns only actions the user may perform.
- [ ] S04-B12 Search: `search_document` table (tenant ID, provider key, entity ID, title, body excerpt, language, visibility hints, updated at) with MySQL FULLTEXT (InnoDB, `ngram` not used, German stopwords/min token length verified on All-Inkl); providers index via events and a `app:search:reindex --tenant= --provider=` command.
- [ ] S04-B13 `GET /api/v1/search?q=&type=&cursor=`: queries FULLTEXT candidates, then every result is filtered by its provider's `canView()` batch check **before** being returned; counts per type are permission-filtered; query length 2–200, rate-limited.
- [ ] S04-B14 Command palette backend `GET /api/v1/search/palette?q=` returns mixed results: navigation targets (permission + entitlement filtered), create actions and top search hits, in one response under the p95 budget.
- [ ] S04-B15 Profile & preferences: `GET/PATCH /api/v1/me/profile` (display name, pronouns optional, phone optional, photo via Files, languages, skills), `GET/PUT /api/v1/me/preferences` (language, theme, density, reduced motion, start page); preferences migrated from Step 02 local storage on first login.
- [ ] S04-B16 Directory: `GET /api/v1/directory/people` (search, filter by department/team/location/skill/language, paginated), `GET /api/v1/directory/people/{id}` with fields per visibility matrix; deactivated members excluded.
- [ ] S04-B17 Org chart: `GET /api/v1/directory/orgchart?root=&depth=` returns manager hierarchy and department tree lazily (max depth 3 per request); cycles impossible by Step 03 rules.
- [ ] S04-B18 Skills & languages (I-44): tenant skill catalogue with synonyms (admin-managed) plus free suggestions pending admin approval; `GET/PUT /api/v1/me/skills`; searchable in directory and global search.
- [ ] S04-B19 Birthdays & anniversaries (I-43): `BirthdayConsent` (opt-in, day + month only, revocable), anniversaries derived from start date only with separate opt-in; widget data `GET /api/v1/directory/celebrations?range=week`; revoking deletes the stored day/month immediately.
- [ ] S04-B20 Files: `File` (tenant-owned: owner, original name, detected MIME, size, checksum, storage key, scan status, linked resource), `POST /api/v1/files` (multipart, chunked up to the size limit), validation by magic bytes + extension allowlist + size, images re-encoded and EXIF stripped.
- [ ] S04-B21 `MalwareScanner` port with `NullScanner` (marks `scan_status=not_scanned`, logs the residual risk) and an executable allowlist that blocks dangerous types (`.exe`, `.js`, `.html`, macro Office formats) outright.
- [ ] S04-B22 Signed downloads: `GET /api/v1/files/{id}/download-url` checks permission through the owning module's `FileAccessPolicy` and returns a short-lived (5 min) signed URL; downloads served with `Content-Disposition: attachment`, `X-Content-Type-Options: nosniff` and a sandboxed CSP; orphaned uploads purged after 24 h.
- [ ] S04-B23 Realtime port: `RealtimePublisher::publish(topic, membershipIds)` stores a per-topic version; `GET /api/v1/live?topics=` returns changed topic versions with `ETag`/`304`; topics are authorised per user (`notifications:me`, `inbox:me`, `dashboard:me`).
- [ ] S04-B24 Domain events: `NotificationCreated`, `InboxItemCreated`, `InboxItemResolved`, `FileUploaded`, `FileDeleted`, `ProfileUpdated`, `BirthdayConsentChanged`, `SkillsUpdated`.
- [ ] S04-B25 Audit events for: tenant notification defaults changed, files settings changed, file deleted by admin, skill catalogue changed, directory visibility matrix changed, profile photo changed (no content).

### F — Frontend & design

- [ ] S04-F01 Notification bell (unread count, `aria-live` polite update) and notification center drawer: grouped by day, mark read/all, deep links, empty state "Alles erledigt", five states.
- [ ] S04-F02 Unified Inbox page: list with filters by type and due date, keyboard shortcuts with a visible shortcut help (`?`), optimistic done/snooze with undo toast, subtle "Inbox leer" celebration that respects reduced motion.
- [ ] S04-F03 Home dashboard: "Mein Tag" hero (greeting by time of day, one-sentence summary, prioritised cards), widget grid with add/remove/reorder (keyboard alternative to drag), reset to tenant default.
- [ ] S04-F04 Universal create button `+` in top bar and mobile floating button: menu of permitted create actions grouped by module; empty when none (button hidden).
- [ ] S04-F05 `CommandPalette` component (Storybook per Step 02 standard): opens with `⌘K`/`Ctrl+K` and `/`, sections Navigation, Aktionen, Ergebnisse, recent items, full keyboard control, screen-reader announcements of result counts.
- [ ] S04-F06 Search results page with type tabs, highlighted matches (safe, server-provided offsets), filters, pagination, and a "no results" state with spelling hint and directory suggestion.
- [ ] S04-F07 Profile page and preferences: language, theme, theme preset (Step 02), density, reduced motion, start page, notification matrix per type × channel, quiet hours, digest frequency; changes apply instantly and persist.
- [ ] S04-F08 People directory: cards and list views, filters, skill/language chips, contact actions (mailto/tel only if visible), "Wer spricht Polnisch?" style skill search works through global search.
- [ ] S04-F09 Interactive org chart: lazy-expanding tree, zoom/pan with keyboard alternatives, accessible list view fallback (tree with `aria-expanded`), focus on "Ich" by default.
- [ ] S04-F10 `FileDrop` component (drag & drop + button, progress, cancel, validation messages before upload) and `FileList` with download through signed URLs; Storybook docs.
- [ ] S04-F11 `useLiveChannel(topics)` hook: polls `/api/v1/live` with ETag, 15 s foreground / 60 s background, pauses when the tab is hidden, exponential backoff on errors, invalidates only affected TanStack Query keys.
- [ ] S04-F12 All new screens: five states, 360 px usable, keyboard-only path, axe clean, de + en complete, dark/high-contrast verified.

### A — AI

- [ ] S04-A01 N/A — no AI features in this step. "Mein Tag" is deterministic; the widget and search contracts expose permission-checked data so Step 07 can build the AI briefing (I-20) and smart search (I-25) on top without bypassing them (G21).

### S — Security & privacy

- [ ] S04-S01 Cross-tenant tests for every new resource (`Notification`, `NotificationPreference`, `InboxItem`, `DashboardLayout`, `search_document`, `File`, skills, `BirthdayConsent`, live topics): other tenant's ID → 404; search never returns foreign documents.
- [ ] S04-S02 Permission tests for every Step 04 endpoint (403/401); search permission test: a document indexed for a restricted resource never appears (not even in counts or palette) for a user without access.
- [ ] S04-S03 Own-data tests: a user cannot read, mark or snooze another user's notifications or inbox items (→ 404), and cannot subscribe to another user's live topics (→ 403).
- [ ] S04-S04 File security tests: polyglot files, wrong extension vs. magic bytes, oversized, zip bomb (image decompression limits), SVG with script; signed URL expiry, tampering and reuse across tenants rejected.
- [ ] S04-S05 `#[PersonalData]` tags with category and retention on notifications (90 days after read, proposal), inbox items (done + 180 days), profile fields, skills, birthday consent, files; exporters/erasers from Step 03 contract implemented for all of them.
- [ ] S04-S06 Birthday opt-in test: without consent, no birthday data exists in DB, API, search or widgets; revoking consent deletes it within the same request.
- [ ] S04-S07 Email content test: sensitive notification types contain no body content; digests contain only items the recipient may still access at send time.
- [ ] S04-S08 Audit events for all actions in S04-B25 asserted in API tests.
- [ ] S04-S09 No surveillance: reachability is manual only; no "last seen", read receipts on profiles or activity tracking in directory (G17) — checked in the spec review.

### T — Tests

- [ ] S04-T01 Provider contract test suites (`SearchProviderContractTest`, `InboxItemProviderContractTest`, `WidgetProviderContractTest`, `CreateActionProviderContractTest`) that every module reuses; Organisation and Notification pass them.
- [ ] S04-T02 Unit tests: preference resolution (tenant default × user × mandatory), quiet hours across DST changes, digest grouping, "Mein Tag" sentence selection, SMTP budget allocation.
- [ ] S04-T03 Integration tests on real MySQL: FULLTEXT behaviour with German compounds/umlauts and the configured min token length, search permission filtering with 5,000 synthetic documents, file upload pipeline on local Flysystem.
- [ ] S04-T04 Performance: search p95 and palette p95 within budget on the seeded tenant; dashboard and inbox lists without N+1 (query-count assertions).
- [ ] S04-T05 Playwright E2E `@step-04`: receive a notification from a test event → bell count updates via polling → open; triage inbox with keyboard; customise dashboard; create via `+`; `⌘K` navigate and search; edit profile preferences (theme persists across devices); find a colleague by skill; open org chart; upload and download a file.
- [ ] S04-T06 Email tests via Mailpit: single notification, daily digest, unsubscribe link works without login and is audited as preference change.
- [ ] S04-T07 Infection on `src/Notification/Domain`, `src/Search/Domain`, `src/Dashboard/Domain`, `src/Files/Domain` with covered-code MSI ≥ 80 %; OpenAPI contract validation in all Step 04 API tests.

### O — Ops & DevOps

- [ ] S04-O01 Cron: digests, deferred mail queue, orphaned file cleanup, notification/inbox retention, search reindex backlog — each < 45 s, with backlog metrics in `/health/ready`.
- [ ] S04-O02 FULLTEXT settings (`innodb_ft_min_token_size`, stopword table) verified on All-Inkl MySQL; if not configurable, the workaround is documented and tested.
- [ ] S04-O03 File storage path outside the web root on All-Inkl with quota monitoring; per-tenant storage usage visible to admins.
- [ ] S04-O04 Polling load test (k6 on staging): 100 concurrent users on `useLiveChannel` keep API p95 within budget and do not exceed the hosting process limits.
- [ ] S04-O05 Migrations reviewed and tested from `step-03-done`; FULLTEXT and tenant-leading composite indexes created.
- [ ] S04-O06 (moved from S00-O05) PHP-FPM values on All-Inkl (`max_execution_time`, `memory_limit`, `upload_max_filesize`, `post_max_size`) measured through a token-protected runtime probe and recorded in ADR-0002; upload limits and chunk sizes match them.
- [ ] S04-O07 (moved from S01-O05) All-Inkl SMTP hourly sending limit measured or confirmed by KAS support and recorded in ADR-0002; the SMTP budget of S04-B05 is set below it.

### D — Docs

- [ ] S04-D01 Module spec [workspace-essentials.md](../05-modules/workspace-essentials.md), [module map](../02-architecture/module-map.md) (Notification, Search, Dashboard, Files contracts; realtime port), [glossary](../00-product/glossary.md) (Benachrichtigung vs. Inbox-Eintrag, Digest, Widget, "Mein Tag", Befehlspalette), `openapi.json` and `CHANGELOG.md` updated.
- [ ] S04-D02 Developer guide "How to plug a module into the workspace" (notification types, inbox provider, search provider with permission filter, widget, create action, file access policy, live topics).
- [ ] S04-D03 ADR "Search on MySQL FULLTEXT until Step 07/13" and ADR "Realtime port with smart polling" written and accepted.
- [ ] S04-D04 Residual-risk note for `NullScanner` (no malware scanning until Step 13) recorded in the security rules and the module spec (to be reviewed).
- [ ] S04-D05 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-04`.

- [ ] S04-R01 A domain event produces exactly one in-app notification (no duplicates on replay) and respects the user's channel preferences.
- [ ] S04-R02 Global search, palette and search counts never show items the user cannot access or items from another tenant.
- [ ] S04-R03 Inbox items can be completed and snoozed by keyboard; items whose source access was lost are hidden.
- [ ] S04-R04 The create menu and the dashboard show only actions/widgets for enabled modules and granted permissions.
- [ ] S04-R05 File upload rejects disallowed types and oversized files; signed download URLs expire and are tenant-bound.
- [ ] S04-R06 Birthdays appear only for members with active opt-in.
- [ ] S04-R07 Outbound email respects the SMTP budget: deferred, never dropped.
- [ ] S04-R08 `useLiveChannel` updates the bell count without a page reload and pauses in hidden tabs.
- [ ] S04-R09 Every provider contract test suite passes for every registered provider.
- [ ] S04-R10 Preferences (language, theme, density) persist across devices.

## Demo script

1. Sign in as an employee → "Mein Tag" says "2 Dinge brauchen Sie heute" → open the Unified Inbox → complete one with `E`, snooze one with `S`.
2. In a second browser, an admin triggers a test notification → the employee's bell updates within the polling interval.
3. Press `⌘K` → type "Logistik" → jump to the department; type "Polnisch" → find a colleague with that language skill.
4. Use `+` → only permitted create actions appear (none from disabled modules).
5. Open the org chart → expand Werk 2 → switch to the list view with the keyboard.
6. Opt in to birthdays → appears in the celebrations widget → revoke → disappears and data is gone.
7. Upload a PDF and a renamed `.exe` → PDF accepted, `.exe` rejected → download the PDF via signed URL → reuse the URL after 5 minutes → expired.
8. Show the daily digest in Mailpit and use the one-click unsubscribe.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- Every provider contract has a reference implementation and a reusable contract test suite.
- Search permission tests and SMTP budget tests are green; polling load test within budget.
- The `NullScanner` residual risk is documented and accepted by the product owner.

## Open questions

- `TODO(decision)` Default notification retention and inbox retention periods (to be reviewed).
- `TODO(decision)` Default digest time and whether digests are on by default for frontline accounts without email (no email → in-app only).
- `TODO(decision)` Maximum file size per plan and total storage quota per tenant on shared hosting.
- `TODO(decision)` Directory default visibility of phone numbers and location (to be reviewed with works-council expectations).
- `TODO(decision)` Are free-text skills allowed without admin approval (risk of inappropriate or sensitive entries, e.g. health-related)?
- `TODO(decision)` Is the `NullScanner` residual risk acceptable for the pilot, or must a hosted scanning API (with DPA) be added before Step 10?
