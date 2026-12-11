# ADR-0004 — AI platform: gateway, skills, RAG

- **Status:** Accepted (provider choice open until Step 07)
- **Date:** 2026-12-11
- **Deciders:** Abdullatif Yeşil
- **Step:** S00 (decision), S07 (implementation)

## Context

AI is the shared intelligence layer across all modules. It must be safe (permissions, injection), compliant (EU, GDPR, AI Act), cost-controlled and replaceable.

## Decision

1. **AI gateway** (`src/AI`) with the ports `LanguageModel`, `EmbeddingModel`, `Reranker` (optional), `ModerationModel` (optional) and `Transcriber` (later).
2. **Skills registry:** each AI use case is a versioned skill with a prompt template, schema, permission, cost class and eval set ([AI rules](../../01-rules/05-ai-rules.md)).
3. **RAG pipeline:** extract → clean (strip hidden text) → chunk (heading-aware, ~500–800 tokens, overlap) → embed → store with `tenant_id`, `source_type`, `source_id` and an `acl_fingerprint`. At query time: permission prefilter → hybrid retrieval (FULLTEXT + vector) → rerank → generate with citations → validate citations.
4. **Provider choice** (decide in Step 07 with a short benchmark on the German eval set). Candidates: Azure OpenAI (EU data zone), Mistral (EU), OpenAI (EU data residency) and a self-hosted open-weight model on a VPS later. Criteria: German quality, EU processing, DPA, no-training guarantee, price and latency.
5. **Metering:** a `ai_usage` table (tenant, user, skill, model, tokens, cost) plus monthly budgets per tenant.
6. **Action proposals:** skills may return a typed `ProposedAction`. The UI renders a confirmation card. Execution goes through the normal module command with the normal permission check.

## Consequences

- Positive: swap providers per tenant, evaluate objectively and enforce safety centrally.
- Negative: more upfront structure than calling an SDK directly. Accepted.
