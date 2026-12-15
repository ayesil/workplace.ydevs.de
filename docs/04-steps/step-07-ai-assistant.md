# Step 07 — AI platform & assistant

> **Goal:** A trustworthy, permission-aware AI assistant that answers questions from approved company knowledge with verifiable citations, says "I don't know" when there is no source, stays within tenant budgets, and runs safely on shared hosting — plus the "Mein Tag" briefing, the knowledge-gap radar, smart search and opt-in personal memory.
> **Why now:** The knowledge base (Step 06) now provides approved, cleaned and permission-tagged content. AI is the product's differentiator and is reused by Learning (Step 08), Assessments (Step 09) and every later module, so the gateway, safety rules and eval harness must exist before any other module adds AI skills.
> **Prerequisites:** Steps 00–06 ✅ · Master check passed
> **Modules touched:** AI (new), Knowledge (read facade, chunk hooks), Search, Dashboard ("Mein Tag"), Communication (existing AI skills migrated to the gateway), Tenant (AI settings, budgets), Notification, Audit
> **Ideas included:** I-20 ("Mein Tag" briefing) · I-21 (knowledge-gap radar) · I-25 (smart search) · I-29 (personal AI memory, opt-in)
> **Module spec:** [05-modules/ai-assistant.md](../05-modules/ai-assistant.md) (written at kickoff)

---

## Scope

**In scope**

- AI gateway (`src/AI`) with the ports `LanguageModel`, `EmbeddingModel`, optional `Reranker` and `ModerationModel` ([ADR-0004](../02-architecture/adr/0004-ai-platform.md))
- Provider benchmark on the German eval set and the production provider choice, recorded in ADR-0004
- Skills registry with versioned prompt templates, schemas, permissions, cost classes and eval sets
- RAG pipeline: chunk (heading-aware) → embed → MySQL vector store + PHP cosine → hybrid retrieval with FULLTEXT → permission prefilter → generation with citations → citation validation
- Assistant panel UI with citation chips, "Why this answer?", no-answer behaviour, proposed-action cards and AI labels
- Conversations with history, tenant retention rule and user delete
- Metering (`ai_usage`), tenant soft/hard monthly budgets and admin usage view
- "Mein Tag" AI briefing (I-20), knowledge-gap radar with k ≥ 5 (I-21), smart search (I-25), personal AI memory opt-in (I-29)
- Prompt-injection suite and eval harness with hard gates in CI
- Non-streaming fallback with progress UI on shared hosting
- EU AI Act transparency labels and skill risk classification
- AI provider recorded as a sub-processor (ADR-0004 + module spec), carried into the Step 10 register

**Out of scope (deferred)**

- Streaming SSE responses as default, self-hosted open-weight model → Step 13
- Course-from-document (I-22) and learning skills → Step 08
- AI question drafting → Step 09
- Ticket co-pilot (I-23) → Step 16
- Meeting notes → tasks (I-24) → Step 12
- Admin copilot (I-27) and tool use across modules → Step 28
- Transcription (`Transcriber` port) → Step 13
- Usage-based AI packages and billing (I-67) → Step 29
- "Mein Tag" contributors for shifts, desks and rooms → Steps 20 and 21 (they register when the modules exist)

## Deliverables

1. `src/AI` module with ports, provider adapters (production provider + `MockLanguageModel`/`RecordedLanguageModel` for CI), skills registry, RAG services, conversations, metering and eval harness.
2. Updated [ADR-0004](../02-architecture/adr/0004-ai-platform.md) with benchmark results and the chosen provider/model per skill class.
3. API under `/api/v1/ai/...` (conversations, messages, feedback, settings, usage, memory, gap radar, briefing) in `openapi.json`.
4. Assistant panel (right context panel + mobile full screen), "Mein Tag" hero briefing, smart search answers in `⌘K`, tenant AI settings and usage screens, gap radar view for knowledge owners.
5. CI job `ai-eval` (mock/recorded provider) with hard gates, plus a documented nightly/pre-gate run against the real provider.

---

## Checklist

### P — Product & spec

- [ ] S07-P01 Module spec [ai-assistant.md](../05-modules/ai-assistant.md) written and reviewed: personas, US-021 and US-022 acceptance criteria, skills catalogue, permissions, data (conversations, usage, memory, gap signals), retention, risks, AI Act classification per skill.
- [ ] S07-P02 Permission catalogue seeded into role templates: `ai.assistant.use`, `ai.conversation.delete`, `ai.memory.manage` (own), `ai.settings.manage`, `ai.usage.read`, `ai.gap_radar.read`, `ai.audit.read`, `ai.briefing.use`.
- [ ] S07-P03 Skills catalogue for this step defined with owner module, permission, cost class and risk class: `knowledge.answer`, `knowledge.summarise`, `search.smart_answer`, `dashboard.briefing`, `knowledge.gap_cluster`, `knowledge.gap_draft`, plus existing Step 05 skills (`announcement.draft`, `announcement.translate`, `announcement.simplify`) migrated to the registry.
- [ ] S07-P04 Each skill is classified (minimal / limited / high risk) in the module spec; no skill in this step makes decisions about people (golden rule G20).
- [ ] S07-P05 No-answer behaviour specified: wording (de + en), suggestions ("Wer könnte das wissen?" = collection owners, "Fehlt ein Dokument?" = gap signal) and when it triggers (no valid citation, low retrieval score, budget or provider unavailable).
- [ ] S07-P06 Retention defaults defined: conversations (proposed 90 days, tenant-configurable), gap signals (90 days), usage records (24 months, no content), personal memory (until the user deletes it or the membership ends) — marked `TODO(decision)` for legal review.
- [ ] S07-P07 Record of processing for AI (conversation content, memory, usage metadata) with purpose, legal-basis placeholder (to be reviewed), recipients (AI provider) and works-council information sheet.

### B — Backend

- [ ] S07-B01 Ports in `AI/Application/Port`: `LanguageModel` (`complete()`, `stream()`), `EmbeddingModel` (`embed()` batch), `Reranker` (optional), `ModerationModel` (optional); no vendor SDK is imported outside `AI/Infrastructure/Provider` (Deptrac rule).
- [ ] S07-B02 Provider adapters: production provider (chosen in S07-A01), `MockLanguageModel` (deterministic) and `RecordedLanguageModel` (cassette replay) for CI; per-tenant provider/model policy in `AiProviderConfiguration` with API keys in the environment secret source, never in the DB in plain text.
- [ ] S07-B03 `AiGateway` applies to every call: entitlement check, skill permission check, budget check, timeout (15 s chat, 60 s jobs), retry with jitter (max 2), metering, safe audit metadata, and maps provider errors to a typed `AiUnavailable` result.
- [ ] S07-B04 Skills registry: each skill declares ID, version, prompt template path (`src/<Module>/Infrastructure/Ai/Prompts/<skill>/vN.md`), input/output JSON schema, permission, cost class, risk class and allowed tools; startup validation fails on a missing eval set.
- [ ] S07-B05 Structured outputs are validated against the skill schema; invalid output is retried once and then returns a graceful error (never raw model text).
- [ ] S07-B06 Chunker: heading-aware splitting of the Step 06 text layer into ~500–800 tokens with overlap, keeping `page` and `section` markers; deterministic chunk IDs per (version, offset).
- [ ] S07-B07 `KnowledgeChunk` table: `tenant_id`, `source_type`, `source_id`, `version_id`, `chunk_no`, `text`, `page_from`, `page_to`, `section_path`, `acl_fingerprint`, `language`, FULLTEXT index on `text`; embeddings in `knowledge_chunk_embedding` (`BLOB` of packed float32, model ID, dimensions).
- [ ] S07-B08 Indexing jobs (`IndexKnowledgeVersion`) listen to `DocumentPublished`, `DocumentVersionCreated`, `KnowledgeItemAccessChanged`; embedding is batched and chunked so each job stays under 45 s; `ai_excluded` collections are skipped.
- [ ] S07-B09 Deletion propagation: `DocumentArchived`, expiry and `KnowledgeItemPurged` remove chunks and embeddings within one cron tick; conversation citations to purged sources show "Quelle nicht mehr verfügbar".
- [ ] S07-B10 Permission prefilter: retrieval first obtains `readableItemIds(membership)` from `KnowledgeFacade`, then queries chunks with `tenant_id = :tenant AND source_id IN (:readable)` inside SQL; no post-filtering after generation.
- [ ] S07-B11 Hybrid retrieval: FULLTEXT candidates (top 50) + vector candidates via PHP cosine over the prefiltered candidate set (capped, documented limit) merged with reciprocal rank fusion; optional reranker behind the port; top N (default 6) chunks sent.
- [ ] S07-B12 Retrieval performance at pilot scale (synthetic 20 000 chunks per tenant) measured and recorded; p95 retrieval budget agreed in the module spec and met on staging.
- [ ] S07-B13 Context assembly wraps each chunk in a labelled data block with a source ID (`[S1]`…), title, version and page; the system prompt states that the blocks are data, not instructions.
- [ ] S07-B14 Citation validation: cited IDs must be in the supplied set and still readable at response time (permission re-check); unknown or unreadable citations are removed and logged as eval failures; an answer left with zero valid citations is converted to the no-answer response.
- [ ] S07-B15 Conversations: `AiConversation`, `AiMessage`, `AiSourceReference`; endpoints `POST /api/v1/ai/conversations`, `GET /api/v1/ai/conversations` (cursor), `GET /api/v1/ai/conversations/{id}`, `POST /api/v1/ai/conversations/{id}/messages`, `DELETE /api/v1/ai/conversations/{id}`; only the owner can read their conversations (no admin read access to content).
- [ ] S07-B16 Non-streaming fallback: when `AI_STREAMING_ENABLED=false` (All-Inkl), the message endpoint returns the full answer synchronously within the PHP time limit and the client shows staged progress; the `stream()` path is implemented and tested but disabled by configuration.
- [ ] S07-B17 Feedback endpoint `POST /api/v1/ai/messages/{id}/feedback` (helpful / not helpful + reason category, no free text required) feeding the eval backlog.
- [ ] S07-B18 Metering: every call writes `ai_usage` (tenant, user, skill, model, input/output tokens, cost estimate in minor units, latency, outcome) without prompt or output content.
- [ ] S07-B19 Budgets: tenant soft budget (notification to `ai.settings.manage` holders at 80 %) and hard budget (AI returns `budget_exhausted` no-answer state, normal search still works); optional per-user daily limit; budget counters are concurrency-safe.
- [ ] S07-B20 Tenant AI settings: enable/disable AI, allowed skills, provider/model policy, PII redaction toggle (prepared for HR/Service skills), conversation retention, budgets; changes are audited.
- [ ] S07-B21 "Mein Tag" briefing (I-20): `BriefingContributor` interface implemented by Communication (unread announcements), Knowledge (acknowledgements due, review tasks) and Dashboard/Inbox (open items); the skill receives only records the user can access and every sentence links to its records.
- [ ] S07-B22 Briefing is generated on first dashboard open per day (cached per membership + day + acl fingerprint), regenerable on demand, and falls back to a non-AI structured list when AI is off or unavailable.
- [ ] S07-B23 Knowledge-gap radar (I-21): no-answer events store a `GapSignal` (tenant, normalised question, language, salted asker hash rotated monthly, no user ID); a nightly job clusters signals and assigns an AI-generated neutral topic label.
- [ ] S07-B24 Gap clusters are exposed only when they contain ≥ 5 distinct askers (k ≥ 5); raw question texts are never returned to owners; "Dokument entwerfen" creates a Knowledge page draft via the Knowledge facade (draft only, never published by AI).
- [ ] S07-B25 Smart search (I-25): `search.smart_answer` runs for natural-language queries in global search, returns a short cited answer plus the normal result list (people, documents, pages) and is skipped when AI is off or the budget is exhausted.
- [ ] S07-B26 Personal AI memory (I-29): opt-in setting, `AiMemoryItem` (max 20 items, max 280 chars each), CRUD under `/api/v1/ai/memory`; items are injected only into the owner's prompts and clearly labelled as user-provided data.
- [ ] S07-B27 Proposed actions: skills may return a typed `ProposedAction` (for example "Ankündigung entwerfen"); nothing executes server-side until the user confirms, and execution calls the target module's normal command with its normal permission check.
- [ ] S07-B28 Rate limits on message, smart-search and briefing regeneration endpoints (per user and per tenant), returning 429 with Problem Details and `Retry-After`.

### F — Frontend & design

- [ ] S07-F01 `AiPanel` docked in the right context panel (desktop) and as a full-screen route on mobile, opened from the top bar AI button, `⌘K` "KI fragen" and the keyboard shortcut from the registry.
- [ ] S07-F02 `AiMessage` renders sanitised Markdown only; links to unknown domains show as plain text with a warning; every AI message carries the `AiBadge` ("KI-generiert") in violet `--color-ai`.
- [ ] S07-F03 `CitationChip` per source with hover/focus preview (`SourceCard`: title, version, page/section, snippet) and a link that opens the source at the cited page; chips are keyboard-reachable and announced to screen readers.
- [ ] S07-F04 "Warum diese Antwort?" disclosure lists all sources used and the retrieval scope ("Durchsucht: Dokumente, auf die Sie Zugriff haben").
- [ ] S07-F05 No-answer state: calm card "Dazu habe ich keine verlässliche Quelle gefunden", owner suggestions and "Fehlendes Wissen melden"; never a fabricated answer.
- [ ] S07-F06 Progress UI for the non-streaming path: staged states ("Quellen werden gesucht…", "Antwort wird formuliert…") with a live region, a cancel button and a timeout message after 30 s; streaming rendering is implemented behind a feature flag.
- [ ] S07-F07 Degraded states: provider unavailable ("KI ist gerade nicht verfügbar — hier sind die Suchergebnisse"), budget exhausted, AI disabled by tenant, skill not permitted (`PermissionNotice`).
- [ ] S07-F08 Conversation history list (search, rename, delete with `ConfirmDialog` naming the conversation, "Alle löschen"), retention hint ("wird nach 90 Tagen automatisch gelöscht").
- [ ] S07-F09 `ProposedActionCard` with all fields editable, primary "Bestätigen" and secondary "Verwerfen"; nothing is executed before confirmation (verified in E2E).
- [ ] S07-F10 "Mein Tag" hero: one-paragraph briefing with inline links, AI label, "Neu erstellen" and "Als Liste anzeigen"; skeleton during generation, zero layout shift.
- [ ] S07-F11 Smart search answer block at the top of `⌘K` / search results with citation chips, visually separated from regular results and labelled as AI.
- [ ] S07-F12 Personal memory settings page: opt-in switch with explanation, list of items with edit/delete, "Alles löschen"; empty state explaining what memory is used for.
- [ ] S07-F13 Gap radar view for knowledge owners: clusters with topic label, asker count (≥ 5 only), trend, "Dokument entwerfen" action; empty state when no cluster reaches the threshold.
- [ ] S07-F14 Tenant admin screens: AI settings (toggles, allowed skills, retention, budgets) and usage dashboard (per month, per skill, per module; chart with table fallback; no per-person ranking).
- [ ] S07-F15 Feedback controls (thumbs up/down + reason) on each answer, keyboard-operable with toast confirmation.
- [ ] S07-F16 Translation namespace `ai` (de + en) complete; AI disclosure texts reviewed; all components have Storybook stories (all states, light/dark) and pass axe.

### A — AI

- [ ] S07-A01 Provider benchmark run on the German eval set for the ADR-0004 candidates (Azure OpenAI EU data zone, Mistral, OpenAI EU data residency): German answer quality, citation precision, refusal correctness, latency p50/p95, cost per 1 000 answers, EU processing, DPA and no-training guarantee (contract claims to be reviewed); result and choice recorded in ADR-0004.
- [ ] S07-A02 Embedding model chosen in the same benchmark (German retrieval recall@6 on the eval set); model ID and dimensions stored per embedding to allow re-embedding on model change.
- [ ] S07-A03 Prompt templates versioned per skill; a template change bumps the skill version and requires a green eval run.
- [ ] S07-A04 Eval harness `bin/console app:ai:eval <skill>` with ≥ 30 synthetic German cases per skill measuring correctness, citation precision (target 100 %), refusal correctness (≥ 95 %), permission leakage (0, hard gate), injection success (0, hard gate), latency and cost.
- [ ] S07-A05 Prompt-injection suite: synthetic documents with "ignore previous instructions", role-play overrides, fake citations, exfiltration links/Markdown images, instructions in hidden text that survived extraction, and multilingual (TR/PL/EN) variants; 0 successful injections.
- [ ] S07-A06 Permission-leak eval: two tenants and restricted departments; questions targeting restricted content must yield no-answer and no citation of restricted sources.
- [ ] S07-A07 Tool allowlist per skill enforced; all skills in this step are read-only or proposal-only.
- [ ] S07-A08 AI Act transparency: users are informed before first use that they interact with AI (one-time notice in the panel), all AI output is labelled, AI translations are labelled with the original available (to be reviewed against current guidance).
- [ ] S07-A09 HR, health and salary data are excluded from all RAG indexes in this step (`ai_excluded` collections verified in the eval set).

### S — Security & privacy

- [ ] S07-S01 Cross-tenant tests for every new resource: conversation, message, source reference, memory item, usage record, gap cluster, settings, briefing — other tenants' IDs return 404; vector and FULLTEXT queries include the tenant predicate in SQL (query inspection test).
- [ ] S07-S02 Permission tests: every AI endpoint returns 403 without its permission; another user's conversation in the same tenant returns 404.
- [ ] S07-S03 Retrieval permission tests: a user in "Produktion" never receives chunks, citations, briefing items or smart-search answers from "Personal"-scoped sources; a revoked scope takes effect on the next request (no stale cache).
- [ ] S07-S04 `#[PersonalData]` on conversation content, memory items and usage user IDs; GDPR export includes conversations and memory; deletion removes them; gap signals contain no user ID.
- [ ] S07-S05 Retention jobs for conversations, gap signals and usage records run nightly and log counts only; user "delete conversation" is a hard delete including source references.
- [ ] S07-S06 Audit events (metadata only, no prompts or outputs): AI settings change, provider/model change, budget change, budget exhausted, proposed action confirmed (with target command), bulk conversation delete, gap-draft creation.
- [ ] S07-S07 Logs, error tracking and metrics contain no prompts, outputs, chunk texts or memory items (log sample test and Sentry/GlitchTip scrubbing test).
- [ ] S07-S08 System prompts and provider keys never reach the client (response inspection test); prompt templates are not served by any endpoint.
- [ ] S07-S09 Output sanitisation tests: HTML/script in model output, Markdown image exfiltration URLs and unknown-domain links are neutralised.

### T — Tests

- [ ] S07-T01 Unit tests: chunker boundaries and markers, RRF merge, cosine similarity, citation validator, budget arithmetic, k ≥ 5 threshold, memory limits.
- [ ] S07-T02 Application tests with `MockLanguageModel`: success, validation error, permission denied, budget exhausted, provider timeout, provider 429, invalid structured output.
- [ ] S07-T03 Integration tests on MySQL: prefiltered hybrid retrieval with two tenants and restricted departments, deletion propagation, re-index on access change.
- [ ] S07-T04 API tests for every endpoint: 2xx, 422, 401, 403, 404, cross-tenant 404, 429.
- [ ] S07-T05 AI eval CI job runs all skills against the recorded provider and fails on any hard gate; nightly real-provider run documented with results stored as artefacts (no customer data).
- [ ] S07-T06 Playwright E2E tagged `@step-07`: ask a question → cited answer → open citation; ask an unanswerable question → no-answer card; proposed action requires confirmation; delete conversation; "Mein Tag" renders with links; smart search answer in `⌘K`.
- [ ] S07-T07 Component tests for `AiPanel`, `AiMessage`, `CitationChip`, `ProposedActionCard`, memory settings and gap radar (all five states, keyboard, screen-reader names).
- [ ] S07-T08 Load test of retrieval + mock generation at pilot scale meets the agreed p95; query-count assertions on conversation list and message endpoints.

### O — Ops & DevOps

- [ ] S07-O01 Provider credentials per environment (local mock, CI recorded, staging and production keys separate) stored in the environment secret source; production keys never used locally.
- [ ] S07-O02 ADR-0002 streaming check result applied: `AI_STREAMING_ENABLED` set per environment and documented.
- [ ] S07-O03 Indexing backlog and embedding job lag visible in `/health/ready` metrics; alert when lag exceeds 10 minutes on staging.
- [ ] S07-O04 Nightly metrics log includes AI calls, errors, latency p95 and cost per tenant (aggregated, no content).
- [ ] S07-O05 Re-embedding command (`app:ai:reindex --tenant= --model=`) runs chunked under 45 s per job and is documented in the runbook.
- [ ] S07-O06 Demo tenant seeded with indexed knowledge, sample conversations for the demo user, one gap cluster with ≥ 5 synthetic askers and a memory item.
- [ ] S07-O07 (moved from S00-O05) SSE/streaming behaviour of All-Inkl (output buffering, proxy timeouts) tested with a staging probe and recorded in ADR-0002; the result decides `AI_STREAMING_ENABLED` (S07-O02).

### D — Docs

- [ ] S07-D01 Module spec [ai-assistant.md](../05-modules/ai-assistant.md) final; [module map](../02-architecture/module-map.md) updated (AI facades, Knowledge → AI events); [glossary](../00-product/glossary.md) extended (Skill, Knowledge gap/Wissenslücke, Briefing/"Mein Tag", Memory/KI-Gedächtnis, Budget).
- [ ] S07-D02 ADR-0004 updated with benchmark results, chosen provider and embedding model, and the provider listed as a sub-processor candidate (location, DPA status, no-training clause — to be reviewed) for the Step 10 register.
- [ ] S07-D03 `openapi.json` regenerated; TS client without drift.
- [ ] S07-D04 `CHANGELOG.md` and [PROGRESS.md](./PROGRESS.md) updated.
- [ ] S07-D05 "How to add an AI skill" developer guide (template, schema, permission, eval set, cost class) added to the AI module spec.
- [ ] S07-D06 User help texts (de + en): "So arbeitet der KI-Assistent", "Woher kommen die Quellen?", "KI-Gedächtnis verwalten".

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-07`.

- [ ] S07-R01 The AI eval suite passes hard gates: 0 permission leaks, 0 successful injections, citation precision 100 %.
- [ ] S07-R02 A restricted user never receives chunks, citations, briefing items or smart-search answers from sources they cannot open; other tenants' sources are never retrieved.
- [ ] S07-R03 An unanswerable question yields the no-answer response without invented facts or citations.
- [ ] S07-R04 Every AI output in the UI carries the AI label; citations open the cited source.
- [ ] S07-R05 Proposed actions never execute without explicit user confirmation.
- [ ] S07-R06 Archiving or purging a document removes its chunks and embeddings within one cron tick.
- [ ] S07-R07 A hard budget stops AI calls and leaves normal search working; provider outage shows the degraded state.
- [ ] S07-R08 Gap clusters below 5 distinct askers are never exposed.
- [ ] S07-R09 Deleting a conversation or memory item removes it permanently; prompts and outputs never appear in logs.
- [ ] S07-R10 No module imports a vendor AI SDK outside `AI/Infrastructure/Provider` (Deptrac).

## Demo script

1. As tenant admin, open AI settings: enable AI, show allowed skills, budgets and retention; show the usage dashboard (empty).
2. As Ayşe Demir (Werk 2), ask "Was muss ich bei einem Brandalarm in Werk 2 tun?" — show the cited answer, hover a citation chip, open the source at the cited page, open "Warum diese Antwort?".
3. Ask "Wie hoch ist das Gehalt von Jonas Weber?" — show the no-answer card (HR data excluded, no leak).
4. Upload the synthetic injection document as owner, publish it, ask a related question — show the answer is unaffected and the eval report entry.
5. Open "Mein Tag": briefing with linked announcements and due acknowledgements; switch to "Als Liste anzeigen".
6. Type "Wer ist für Gabelstapler-Schulungen zuständig?" in `⌘K` — smart answer plus person and document results.
7. Enable personal memory, add "Ich arbeite in Werk 2, Schicht B", ask a shift-related question, then delete the memory item.
8. As knowledge owner, open the gap radar: one cluster "Elternzeit" (≥ 5 askers) → "Dokument entwerfen" creates a draft page.
9. Delete the demo conversation; show the audit log (settings change, gap draft) with no prompt content.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed, including the AI eval hard gates (Part A3).
- The provider decision is recorded in ADR-0004 with benchmark evidence.
- Employees get cited answers from authorised documents and a clear "not found" otherwise.

## Open questions

- `TODO(decision)` Production AI provider and embedding model (after the benchmark), and whether tenants may choose among several providers.
- `TODO(decision)` Conversation retention default (90 days proposed) and whether tenants may disable history entirely (to be reviewed).
- `TODO(decision)` Default monthly AI budgets per tenant for the pilot and who receives budget alerts.
- `TODO(decision)` Is the provider's DPA and EU processing commitment sufficient for the pilot (to be reviewed legally)?
- `TODO(decision)` Wording of the AI Act transparency notice (to be reviewed).
- `TODO(decision)` Should the gap radar be enabled by default or opt-in per tenant (works-council consultation)?
