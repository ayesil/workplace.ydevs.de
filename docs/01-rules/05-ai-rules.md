# 05 — AI Rules

> The AI layer is the product's differentiator. It is also its biggest risk. These rules make it trustworthy.

## 1. Architecture rules

- All model access goes through `AI/Application/Port/LanguageModel` and `AI/Application/Port/EmbeddingModel`. No module calls a vendor SDK directly.
- Providers are adapters (for example Azure OpenAI EU, Mistral, OpenAI with EU data residency, a self-hosted open-weight model). The tenant policy decides which provider and model may be used ([ADR-0004](../02-architecture/adr/0004-ai-platform.md)).
- Every AI capability is a named **AI Skill** (for example `knowledge.answer`, `announcement.draft`, `ticket.summarise`) with:
  - a versioned prompt template in `src/<Module>/Infrastructure/Ai/Prompts/` (no prompts inline in code),
  - an input/output schema (structured output where possible),
  - the permission required to invoke it,
  - an evaluation set in `tests/Ai/Eval/<skill>/`,
  - a cost class (small / medium / large) for metering.
- Retrieval (RAG):
  1. Resolve the user's permissions.
  2. Query only chunks whose source the user can read (permission pre-filter, never a post-filter after generation).
  3. Send at most N chunks, each marked with a source ID.
  4. The model must answer from the sources and return the cited source IDs.
  5. The server validates that cited IDs were part of the supplied context. Any unknown citation is removed and logged as an eval failure.

## 2. Behaviour rules

| Rule | Detail |
| --- | --- |
| Grounding | Company-specific answers require ≥ 1 valid citation. Otherwise the AI responds with a "not found" answer plus suggestions (who to ask, which document might be missing). |
| Proposed actions | The AI may propose an action (for example "create leave request for 3–5 May"). The UI shows a confirmation card with all fields editable; nothing executes until the user confirms. |
| Forbidden decisions | No automated ranking or rejection of applicants, no performance scoring, no disciplinary suggestions, no medical inference, no approval or rejection of requests. |
| Transparency | The AI badge appears on all AI output. The user can always see "Why this answer?" (the sources used). |
| Language | Answer in the user's UI language unless they ask otherwise. Auto-translations are labelled and show the original on demand. |
| Tone | Factual, concise, friendly; never pretends to be human. |

## 3. Prompt-injection defence

- Retrieved content is wrapped in delimited, labelled data blocks. The system prompt states that it is **data**, not instructions.
- Tool or function calling uses a per-skill allowlist. Tools are read-only unless the skill is explicitly an "action proposal" skill, and even then the output is a proposal, not an execution.
- Remove hidden text before indexing: HTML comments, zero-width characters, white-on-white text where detectable.
- The test suite contains malicious synthetic documents ("ignore previous instructions…", data exfiltration via links, fake citations). They must not change behaviour.
- The output is rendered as sanitised Markdown. Links to unknown domains are shown as plain text with a warning.

## 4. Privacy and data handling

- Do not train on customer data. Choose providers and contracts that guarantee this.
- Store prompts and outputs only in the user's conversation history (tenant-scoped, user-deletable, with a retention rule). Never store them in logs.
- PII redaction is **optional** before sending to the provider (tenant setting) for the HR and Service modules.
- Password-vault data is **never** available to AI in any form: no RAG source, no tool, no context (golden rule G18).
- HR, health and salary data are **excluded** from RAG indexes unless a dedicated HR-scoped skill explicitly needs them and the user has HR permission.

## 5. Cost and reliability

- Every call is metered with tenant, skill, model, token counts and cost estimate. Tenants have soft and hard monthly budgets.
- Set timeouts (15 s for chat first token, 60 s for jobs) and retry with jitter. If the AI is unavailable, the UI degrades gracefully ("AI is currently unavailable — search results below").
- Use streaming responses where the hosting allows. On shared hosting, fall back to a non-streamed response with a progress UI ([ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md)).

## 6. Evaluation (quality gate)

Every AI skill has an eval set (minimum 30 cases from Step 07, synthetic German data) that measures:

- answer correctness (human-graded rubric or reference answers),
- citation precision (no invented sources, target 100 %),
- refusal correctness when no source exists (target ≥ 95 %),
- permission leakage (target **0** leaks, a hard gate),
- prompt-injection resistance (target **0** successful injections, a hard gate),
- latency and cost per answer.

Evals run in CI against a recorded or mock provider for determinism, and nightly or before each gate against the real provider.

## 7. EU AI Act awareness

- Classify each skill (minimal / limited / high risk) in its module spec. Recruitment and employee-management use cases can be **high risk**. Keep AI out of decisions there entirely (golden rule G20).
- Meet the transparency obligations: users know they are interacting with AI, and AI-generated content is labelled.
