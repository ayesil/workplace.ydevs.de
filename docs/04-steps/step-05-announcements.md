# Step 05 — Announcements

> **Goal:** Communicators publish targeted, scheduled announcements that every employee — including frontline staff in their own language — can read, and that require acknowledgement where it matters, with deadlines, reminders and privacy-respecting reports; AI helps write, translate and simplify, but a human always decides.
> **Why now:** Announcements are the first content module of the core MVP and the simplest valuable use case for the pilot. They exercise every Step 01–04 contract (audiences, notifications, inbox, widgets, search, files) end to end, and they prove the "visible AI, human in control" pattern before the full AI platform is built in Step 07.
> **Prerequisites:** Steps 00–04 ✅ · Master check passed
> **Modules touched:** Communication (new), AI (minimal skeleton: `AiTextFacade` + mock provider), Organisation (audience resolution), Notification, Search, Dashboard, Files, Audit
> **Ideas included:** I-03 (automatic multilingual content) · I-06 (plain-language mode) · I-28 (writing assistant)
> **Module spec:** [05-modules/announcements.md](../05-modules/announcements.md) (written at kickoff)

---

## AI decision for this step

The full AI gateway, provider benchmark and DPA-backed production provider are built in **Step 07**. Step 05 therefore:

1. Creates a **minimal `src/AI` skeleton**: an `AiTextFacade` (`complete(skillKey, input, context): AiTextResult`) over a `LanguageModel` port, with a deterministic `MockLanguageModel` used locally, in CI and on staging. Communication registers its skills (`announcement.draft`, `announcement.translate`, `announcement.simplify`) in `src/Communication/Infrastructure/Ai/`, so Step 07 can migrate them into the full registry without touching Communication's domain.
2. Builds **all AI UX, storage and safety behaviour** (labels, diff before accept, translation review lock, original toggle) against the mock.
3. Keeps **real-provider calls behind the feature flag `ai.real_provider` = off** in every environment until Step 07 has chosen the provider, signed the DPA and passed the eval gates. Tenants also need the per-tenant entitlement `communication.ai_assist`. Without both, AI buttons are hidden and announcements work fully without AI.

---

## Scope

**In scope**

- Announcement drafts, edit, preview, autosave, delete draft
- Rich text with a sanitised Tiptap editor (`RichTextEditor`), images and attachments via Files
- `AudiencePicker` (whole company, departments incl. subtree, teams, locations, individual users; include/exclude) with live recipient count
- Scheduling, publish now, unpublish, pinning, expiry, categories
- Acknowledgements ("Gelesen und verstanden") with deadline, reminders and reports (managers see only their own audience; aggregates for larger views)
- AI writing assistant (I-28) with a diff before accepting
- Auto-translation (I-03) labelled "AI-übersetzt", original toggle, author-reviewed and locked translations
- Plain-language version (I-06) reviewed by the author before publishing
- Notifications, Unified Inbox items for acknowledgements, dashboard widget, search provider, create action, works-council sheet metadata

**Out of scope (deferred)**

- AI gateway, budgets, metering, eval harness, real provider → Step 07
- Read aloud / text-to-speech (I-04) → Step 08
- Policy acknowledgement with versioned diffs (I-17) → Step 06 (announcements acknowledge a single published version)
- Comments and reactions on announcements → Step 11 (messaging primitives)
- Kiosk display of announcements → Step 19; offline caching → Step 16
- Push notifications → Step 16; Teams/Outlook distribution → Step 26
- Approval workflow before publishing (four-eyes) → Step 25 automations (`TODO(decision)` whether a simple one is needed earlier)

## Deliverables

1. `src/Communication` module (announcements, audiences, acknowledgements, translations) with facades and Deptrac rules; minimal `src/AI` skeleton with `MockLanguageModel`.
2. API under `/api/v1/announcements/...` in `openapi.json`.
3. SPA: announcements feed, detail with translation toggle, editor with AI assistant and audience picker, acknowledgement report, admin categories.
4. `RichTextEditor`, `AudiencePicker`, `AiBadge`, `TranslationToggle`, `DiffView` components in Storybook (Step 02 standard).
5. Integrations: notification types, inbox provider, widget "Neueste Ankündigungen", search provider, create action, exporter/eraser, works-council sheet.

---

## Checklist

### P — Product & spec

- [ ] S05-P01 Module spec [announcements.md](../05-modules/announcements.md) written and reviewed (personas communicator/HR/manager/employee/frontline reader, user stories, acceptance criteria, permissions, data, retention, AI skills with risk class, risks).
- [ ] S05-P02 Permission catalogue: `communication.announcement.read`, `communication.announcement.create`, `communication.announcement.publish`, `communication.announcement.publish_company_wide`, `communication.announcement.manage_any`, `communication.announcement.pin`, `communication.acknowledgement.report_own_audience`, `communication.acknowledgement.report_all`, `communication.category.manage`, `communication.ai.assist`; scoped publishing (a manager may publish only to audiences inside their scope).
- [ ] S05-P03 Announcement lifecycle state diagram: `draft → scheduled → published → expired | unpublished → archived`, with who may trigger each transition and what happens to acknowledgements, notifications and translations on edit after publish (material change → new acknowledgement round, `TODO(decision)`).
- [ ] S05-P04 Acknowledgement report privacy rules: managers see individuals only for their own audience scope; views beyond scope show aggregates only, with a minimum group size of 5 (proposal, to be reviewed); no reading-time tracking (G17).
- [ ] S05-P05 AI skill definitions with prompt template, input/output schema, permission, label text and risk class: `announcement.draft` (improve tone, shorten, friendlier), `announcement.translate`, `announcement.simplify` (plain language, not certified "Leichte Sprache"; to be reviewed).
- [ ] S05-P06 Supported translation languages for the pilot (proposal: de, en, tr, pl, ro, uk, ru, ar) and the rule for a reader's language (profile language → tenant default → original).
- [ ] S05-P07 Works-council sheet metadata for Communication (data categories, purposes, who sees acknowledgement status, retention, AI usage "translation/writing help, human review") reviewed (to be reviewed).

### B — Backend

- [ ] S05-B01 `Announcement` aggregate (tenant-owned): title, body (sanitised HTML + Tiptap JSON), summary, category, author membership, status, publish at, expires at, pinned until, requires acknowledgement, acknowledgement deadline, original language, version, attachments (Files IDs), `#[PersonalData]` on author fields.
- [ ] S05-B02 Drafts API: `GET/POST /api/v1/announcements`, `GET/PATCH/DELETE /api/v1/announcements/{id}` with optimistic locking (`If-Match` version → 412 on conflict); autosave-friendly PATCH; drafts visible only to author and `manage_any`.
- [ ] S05-B03 HTML sanitiser (server side, allowlist of Tiptap node types: paragraphs, headings h2–h4, lists, links with `rel="noopener noreferrer"`, bold/italic, tables, images from Files only); everything else stripped; sanitiser output is the only stored and rendered HTML.
- [ ] S05-B04 `AudienceSpec` value object (include/exclude of company, departments with subtree flag, teams, locations, memberships) persisted per announcement; `GET /api/v1/announcements/audience-preview` returns recipient count (never the list for users without report permission) via `OrganisationFacade::resolveAudience`.
- [ ] S05-B05 Audience snapshot at publish time (`announcement_recipient` rows) so reports and acknowledgements are stable; members who join a targeted unit later are added by an event subscriber if the announcement is still active (`TODO(decision)` confirm).
- [ ] S05-B06 Publishing: `POST /api/v1/announcements/{id}/publish` (now or at `publishAt`), `…/unpublish`, `…/pin`, `…/unpin`, `…/archive`; scheduled publishing and expiry handled by cron with ≤ 1 tick delay; publish checks scope permission against every audience element.
- [ ] S05-B07 Feed: `GET /api/v1/announcements/feed` returns published, non-expired announcements where the user is a recipient (pinned first, then newest), with unread and acknowledgement status; cursor pagination; `POST /api/v1/announcements/{id}/read` (idempotent, stores first-read timestamp only).
- [ ] S05-B08 Acknowledgements: `POST /api/v1/announcements/{id}/acknowledge` (recipient only, only when required, idempotent, stores version acknowledged + timestamp); `Acknowledgement` entity with `#[PersonalData]`.
- [ ] S05-B09 Reminders: cron sends reminders to open recipients at configurable offsets before the deadline (default 3 days and 1 day) and one overdue notice; never more than one reminder per recipient per day; respects quiet hours.
- [ ] S05-B10 Reports: `GET /api/v1/announcements/{id}/acknowledgements` (individuals, scoped to the actor's audience scope) and `…/acknowledgements/summary` (counts by department/team/location with groups < 5 suppressed for out-of-scope views); CSV export audited.
- [ ] S05-B11 Categories: `GET/POST/PATCH/DELETE /api/v1/announcements/categories` (name de/en, colour token reference only, icon from Lucide set).
- [ ] S05-B12 Minimal `src/AI` skeleton: `AiTextFacade`, `LanguageModel` port, `MockLanguageModel` (deterministic, schema-valid outputs per skill), feature flag `ai.real_provider` (off), entitlement check `communication.ai_assist`, timeout 15 s, typed `AiUnavailable` result; no provider SDK installed.
- [ ] S05-B13 Writing assistant endpoint `POST /api/v1/announcements/ai/assist` (`mode`: improve, shorten, friendlier, fix_grammar; input text, language) returns a suggestion only — never writes to the announcement; content passed as data inside delimiters, never as instructions (G23).
- [ ] S05-B14 `AnnouncementTranslation` (announcement, language, title, body, summary, source `ai|human`, status `machine|reviewed`, locked, based on version): translations generated asynchronously on publish (or on demand) for the pilot languages via the `announcement.translate` skill; stale translations flagged when the original changes.
- [ ] S05-B15 Translation review: `GET /api/v1/announcements/{id}/translations`, `PUT /api/v1/announcements/{id}/translations/{lang}` (author edits → `reviewed`, `locked=true`); locked translations are never overwritten by AI; unlock requires explicit action.
- [ ] S05-B16 Plain-language version: `POST /api/v1/announcements/{id}/ai/simplify` creates a draft `PlainLanguageVersion`; it is shown to readers only after the author accepts/edits it (`status=reviewed`).
- [ ] S05-B17 Feed and detail return the reader's language version with `isAiTranslated`, `isReviewed`, and the original language so the UI can label and toggle (G25).
- [ ] S05-B18 Notifications: types `announcement.published` (digestible), `announcement.ack_required` (mandatory in-app), `announcement.ack_reminder`, `announcement.ack_overdue`; published to recipients via `NotificationPublisher` from domain events; respects SMTP budget.
- [ ] S05-B19 Inbox provider: open acknowledgements appear as inbox items with due date; resolved on acknowledge, unpublish or expiry; re-validation hides items when the user leaves the audience.
- [ ] S05-B20 Search provider: indexes published announcements (title, summary, body text, translations) with permission filter = recipient check; drafts never indexed; unpublish/expiry removes from index.
- [ ] S05-B21 Dashboard widget "Neueste Ankündigungen" and "Mein Tag" contributor (open acknowledgements, new pinned announcements); create action "Ankündigung erstellen" for permitted users.
- [ ] S05-B22 Domain events via outbox: `AnnouncementPublished`, `AnnouncementUnpublished`, `AnnouncementExpired`, `AnnouncementAcknowledged`, `AnnouncementTranslationReviewed`.
- [ ] S05-B23 Audit events for: published, unpublished, archived, deleted, pinned/unpinned, audience changed after publish, acknowledgement report viewed/exported, translation locked/unlocked, AI suggestion accepted (skill key + version only, no content).
- [ ] S05-B24 `PersonalDataExporter` / `PersonalDataEraser` for authorship, reads and acknowledgements; erased authors shown as "Ehemalige:r Mitarbeiter:in"; acknowledgement evidence retention rule defined (to be reviewed).

### F — Frontend & design

- [ ] S05-F01 Feed page: pinned section, unread indicator, category filter, acknowledgement status chip, "Neu seit Ihrem letzten Besuch" divider; five states; virtualised for long feeds.
- [ ] S05-F02 Detail page: reading width 720, attachments, "Gelesen und verstanden" button with deadline, confirmation micro-animation (reduced-motion safe), `TranslationToggle` ("AI-übersetzt aus Deutsch · Original anzeigen"), plain-language toggle when available.
- [ ] S05-F03 `RichTextEditor` component (Tiptap, toolbar with keyboard shortcuts, paste cleanup, image upload via Files, link dialog, character counter) with Storybook docs and an a11y keyboard spec.
- [ ] S05-F04 `AudiencePicker` component: search across departments/teams/locations/people, include/exclude chips, subtree toggle, live recipient count, scope-limited options for managers; Storybook docs.
- [ ] S05-F05 Editor page: autosave indicator ("Gespeichert vor 5 s"), conflict dialog on 412, preview as reader (desktop + mobile), schedule picker (`DatePicker`/`TimePicker` introduced per Step 02 standard), expiry, pin, acknowledgement settings, one primary action "Veröffentlichen"/"Planen".
- [ ] S05-F06 AI writing assistant panel: mode buttons with `AiBadge`, loading state, `DiffView` (insertions/deletions, accessible text alternative), "Übernehmen" / "Verwerfen"; nothing changes without "Übernehmen" (G20).
- [ ] S05-F07 Translation review screen: side-by-side original and translation, status badges (maschinell, geprüft, veraltet), edit + "Prüfen und sperren", unlock with confirmation.
- [ ] S05-F08 Acknowledgement report: progress bar, filters by unit, individual list only within scope, aggregate view with suppressed small groups ("< 5"), CSV export, "Erinnerung senden" disabled when a reminder was sent today.
- [ ] S05-F09 Feature-flag handling: when AI is unavailable or not entitled, AI buttons are hidden (not disabled with jargon) and the editor works fully; `AiUnavailable` shows a calm inline message.
- [ ] S05-F10 RTL rendering verified for Arabic translations in the detail view only (`dir="rtl"` on the content block, logical CSS from Step 02).
- [ ] S05-F11 All screens: 360 px usable, keyboard-only path, axe clean, screen-reader labels for status chips, de + en strings complete.

### A — AI

- [ ] S05-A01 AI port as decided above: `AiTextFacade` + `MockLanguageModel`; `ai.real_provider` off in all environments; Step 07 migration path documented in the module spec.
- [ ] S05-A02 Every AI output is labelled in the UI (`AiBadge`, "AI-übersetzt", "AI-Vorschlag") and the original is always one tap away (G25).
- [ ] S05-A03 Human in control: AI never publishes, never edits a stored announcement, never overwrites a reviewed translation; acceptance is an explicit user action that is audited (G20).
- [ ] S05-A04 Prompt-injection tests (with the mock asserting prompt structure): announcement text containing "ignore previous instructions", fake system tags and Markdown exfiltration links is passed only inside data delimiters; outputs are sanitised like user HTML.
- [ ] S05-A05 A small German eval set (≥ 20 synthetic announcements, incl. umlauts, compound words, legal terms) with expected-property checks is prepared for Step 07 (meaning preserved, names/dates/numbers unchanged, no added facts).

### S — Security & privacy

- [ ] S05-S01 Cross-tenant tests for every new resource (`Announcement`, recipients, `Acknowledgement`, `AnnouncementTranslation`, `PlainLanguageVersion`, categories, AI assist endpoint): other tenant's ID → 404; feed and search never contain foreign rows.
- [ ] S05-S02 Permission tests for every Step 05 endpoint (403/401); a non-recipient requesting a published announcement → 404; a manager publishing outside their scope → 403; report for an announcement outside scope → aggregates only.
- [ ] S05-S03 XSS test suite against editor input, translations, AI outputs and categories (script tags, event handlers, `javascript:` links, SVG, CSS injection) — all neutralised by the server sanitiser.
- [ ] S05-S04 `#[PersonalData]` tags with category and retention on author, reads and acknowledgements; retention jobs implemented; exporter/eraser contract test green.
- [ ] S05-S05 Small-group suppression test: aggregate views never reveal an individual's acknowledgement status in groups below the threshold.
- [ ] S05-S06 Audit events for all actions in S05-B23 asserted in API tests; audit metadata contains no announcement body or AI content.
- [ ] S05-S07 AI data minimisation: only the text being processed is sent to `AiTextFacade` (no author names, recipient lists or other announcements); a test inspects the mock's captured inputs.

### T — Tests

- [ ] S05-T01 Unit tests: lifecycle state machine, audience include/exclude resolution, reminder scheduling across DST, translation staleness, small-group suppression, sanitiser allowlist.
- [ ] S05-T02 Integration tests on real MySQL: audience snapshot for 2,000 members within budget, scheduled publish/expiry by cron, search indexing and removal, inbox item lifecycle.
- [ ] S05-T03 Provider contract suites from Step 04 (search, inbox, widget, create action) pass for Communication.
- [ ] S05-T04 Infection on `src/Communication/Domain` with covered-code MSI ≥ 80 %; OpenAPI contract validation in all Step 05 API tests; N+1 assertions on feed and report.
- [ ] S05-T05 Playwright E2E `@step-05`: draft with rich text → AI improve with diff → accept → target Werk 2 Logistik → schedule → published by cron → recipient gets notification + inbox item → reads Turkish AI translation with label → toggles original → acknowledges → manager report shows progress → reminder sent to the rest.
- [ ] S05-T06 Accessibility: axe on feed, detail, editor, report; keyboard-only authoring including editor toolbar and audience picker; screen-reader pass recorded.

### O — Ops & DevOps

- [ ] S05-O01 Cron jobs: scheduled publish, expiry, reminders, translation queue, retention — each < 45 s and chunked; backlog metrics in `/health/ready`.
- [ ] S05-O02 Reminder and publish notification bursts for 1,000 recipients stay within the SMTP budget (deferred, digested) — verified on staging with Mailpit-equivalent sink.
- [ ] S05-O03 Feature flags `ai.real_provider` (off) and tenant entitlement `communication.ai_assist` configurable per environment; documented in the runbook.
- [ ] S05-O04 Demo seed: 15 synthetic announcements (pinned, scheduled, expired, with acknowledgements, with reviewed translations) for "Muster Maschinenbau GmbH".
- [ ] S05-O05 Migrations reviewed and tested from `step-04-done`; indexes for feed queries (`tenant_id, status, publish_at`) and recipients (`tenant_id, membership_id`).

### D — Docs

- [ ] S05-D01 Module spec [announcements.md](../05-modules/announcements.md), [module map](../02-architecture/module-map.md) (Communication facades; AI skeleton and its Step 07 migration), [glossary](../00-product/glossary.md) (Ankündigung, Zielgruppe, Lesebestätigung, AI-Übersetzung, Einfache Sprache vs. Leichte Sprache), `openapi.json` and `CHANGELOG.md` updated.
- [ ] S05-D02 ADR "Interim AI port before the gateway (Step 05 → Step 07)" written and accepted, referencing [ADR-0004](../02-architecture/adr/0004-ai-platform.md).
- [ ] S05-D03 Communicator help pages (de + en): targeting, scheduling, acknowledgements, reviewing translations, what AI does and does not do.
- [ ] S05-D04 Works-council sheet for Communication generated and checked into the module spec appendix (to be reviewed).
- [ ] S05-D05 [PROGRESS.md](./PROGRESS.md) updated.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-05`.

- [ ] S05-R01 Only audience members can see, search and receive an announcement; others get 404.
- [ ] S05-R02 Scheduled announcements publish and expire on time via cron.
- [ ] S05-R03 Acknowledgement with deadline creates an inbox item, sends reminders at most once per day and resolves on acknowledge.
- [ ] S05-R04 Managers see individual acknowledgement status only within their scope; small groups are suppressed in aggregates.
- [ ] S05-R05 Stored and rendered announcement HTML is always sanitised (XSS suite green).
- [ ] S05-R06 AI suggestions never change content without explicit acceptance, and AI output is always labelled.
- [ ] S05-R07 Locked, reviewed translations are never overwritten by AI.
- [ ] S05-R08 With `ai.real_provider` off or the entitlement missing, no AI call is made and the editor still works.
- [ ] S05-R09 Unpublished or expired announcements disappear from feed, search, widget and inbox.
- [ ] S05-R10 Concurrent edits are detected (412) and never silently overwrite.

## Demo script

1. Sign in as the communicator → `+` → "Ankündigung erstellen" → write a safety notice with an image.
2. Click "Freundlicher formulieren" → review the diff → accept part of it.
3. Target "Werk 2 → Logistik" excluding one team → recipient count updates → schedule for 5 minutes ahead with acknowledgement deadline Friday.
4. Cron publishes → a warehouse worker (PIN account, profile language Turkish) sees the notification and inbox item → reads the "AI-übersetzt" Turkish version → toggles the original → acknowledges.
5. Author reviews and locks the Turkish translation → edits the original → translation is marked "veraltet", not overwritten.
6. Manager opens the report → individuals for Logistik only; HR without full report permission sees aggregates with "< 5" suppression.
7. Show the audit trail (published, audience, AI suggestion accepted) and turn off the tenant entitlement → AI buttons disappear, publishing still works.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed.
- All AI features are fully functional against the mock and invisible when the flag or entitlement is off; no real provider call occurred in any environment.
- XSS, cross-tenant, scope and small-group suppression suites are green.
- Communication passes all Step 04 provider contract suites.

## Open questions

- `TODO(decision)` Does a material edit after publish require a new acknowledgement round, and who decides "material" (author checkbox vs. automatic)?
- `TODO(decision)` Minimum group size for aggregate acknowledgement reports (proposal 5; to be reviewed with the works council).
- `TODO(decision)` Retention of acknowledgement evidence (proof value for safety instructions vs. data minimisation; to be reviewed).
- `TODO(decision)` Pilot translation languages and whether tenants can restrict them.
- `TODO(decision)` Do late joiners to a targeted unit automatically become recipients of active announcements?
- `TODO(decision)` Is a simple four-eyes approval before company-wide publishing needed for the pilot, or does it wait for Step 25?
- `TODO(decision)` Can the AI features be demoed to pilot customers with a real EU provider before Step 07 (would require pulling the provider/DPA decision forward)?
