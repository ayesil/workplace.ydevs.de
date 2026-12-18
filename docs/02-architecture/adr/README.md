# Architecture Decision Records

> Every significant technical or cross-module decision is recorded here using the [ADR template](../../templates/adr-template.md). Number ADRs sequentially and never delete one: supersede it instead.

| ADR | Title | Status | Step |
| --- | --- | --- | --- |
| [0001](./0001-modular-monolith.md) | Modular monolith | Accepted | 00 |
| [0002](./0002-hosting-allinkl-first.md) | Start on All-Inkl hosting, stay VPS-ready | Accepted (verification in Step 00) | 00 |
| [0003](./0003-application-stack.md) | Symfony API + React/TypeScript SPA | Accepted | 00 |
| [0004](./0004-ai-platform.md) | AI platform: gateway, skills, RAG | Accepted (provider open until Step 07) | 00 / 07 |
| [0005](./0005-tenant-isolation.md) | Tenant isolation: shared schema + enforced `tenant_id` | Accepted | 01 |
| [0006](./0006-workplace-identity-provider.md) | Workplace as identity provider (SSO for company apps) | Accepted (library at Step 14 kickoff) | 14 |
| [0007](./0007-zero-knowledge-password-vault.md) | Team password vault with zero-knowledge encryption | Accepted (crypto review before release) | 15 |
| [0008](./0008-evidence-driven-quality-and-product-governance.md) | Evidence-driven quality and product governance | Accepted | 00 |
| [0009](./0009-local-quality-gate.md) | Local quality gate instead of automatic GitHub Actions | Accepted | 01 |
| [0010](./0010-database-sessions.md) | Server-side sessions in the database with a session record | Accepted | 01 |
| [0011](./0011-audit-hash-chain.md) | Append-only audit log with one hash chain per tenant | Accepted | 01 |
| [0012](./0012-token-pipeline-and-theming.md) | Token pipeline, theme presets and tenant accent colour | Accepted | 02 |
