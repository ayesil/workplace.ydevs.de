# Architecture Overview

> This document describes how Workplace is built today and how it is designed to evolve. Decisions are recorded in [adr/](./adr/).

## 1. Shape: modular monolith + SPA

```mermaid
flowchart LR
  subgraph Browser
    SPA[React SPA<br/>TanStack Router/Query]
    PWA[PWA shell<br/>offline clock-in, kiosk]
  end
  subgraph Server["Symfony application (one deployable)"]
    HTTP[HTTP API /api/v1<br/>session cookie + CSRF]
    MODS[Modules<br/>Identity · Tenant · Communication · Knowledge · AI · Learning · ...]
    BUS[Messenger bus<br/>Doctrine transport]
    SCHED[Scheduler<br/>cron tick]
    OUTBOX[(Outbox)]
  end
  DB[(MySQL)]
  FS[(Flysystem<br/>local → S3)]
  AI[(AI provider<br/>EU, via port)]
  MAIL[(SMTP / mail provider)]

  SPA --> HTTP --> MODS
  MODS --> DB
  MODS --> FS
  MODS --> OUTBOX --> BUS
  SCHED --> BUS
  BUS --> MODS
  MODS --> AI
  MODS --> MAIL
```

- **One deployable backend** (Symfony) exposes a JSON API and serves the built SPA assets from `public/app/`.
- **The SPA** is built in CI with Vite. The server serves static files plus `index.html` for client routes.
- **Modules** are isolated folders with Domain/Application/Infrastructure/UI layers, enforced by Deptrac ([module-map.md](./module-map.md)).

## 2. Hosting phases

| Phase | Steps | Hosting | Notes |
| --- | --- | --- | --- |
| **Phase 1 — All-Inkl** | 00–12 | All-Inkl shared/managed hosting, PHP 8.5, MySQL | No long-running processes, no Redis, no Docker. Cron-driven jobs, polling for live updates. |
| **Phase 2 — VPS** | 13+ | VPS in Germany (for example Hetzner) with Docker Compose or a managed PaaS | Redis, Messenger workers, Mercure (real-time), S3-compatible storage, ClamAV, streaming AI. |

The code is written **for both phases from day one** through ports and adapters:

| Capability | Port | Phase 1 adapter | Phase 2 adapter |
| --- | --- | --- | --- |
| Async jobs | Messenger transport | Doctrine transport, consumed by cron tick | Redis/Doctrine + supervisor workers |
| Scheduler | Symfony Scheduler | Cron → `bin/console app:cron:tick` (or protected HTTP tick) | Long-running `messenger:consume scheduler_default` |
| Real-time | `RealtimePublisher` / client `useLiveChannel` | Smart polling (ETag, visibility-aware, backoff) | Mercure hub (SSE) |
| File storage | Flysystem | Local filesystem outside the web root | S3-compatible (EU) |
| Malware scan | `FileScanner` | `NullScanner` + strict allowlist; external uploads disabled | ClamAV daemon |
| Cache / locks / rate limits | Symfony Cache + Lock | Filesystem/PDO | Redis |
| Search | `SearchIndex` | MySQL FULLTEXT (InnoDB) | MySQL FULLTEXT or Meilisearch/OpenSearch (ADR when needed) |
| Vector search | `VectorStore` | MySQL table + PHP cosine on a tenant-scoped, permission-prefiltered candidate set | Qdrant or a MySQL vector type (ADR when needed) |
| AI streaming | `LanguageModel::stream()` | Non-streamed with progress UI (if output buffering prevents SSE) | Streamed SSE |
| Mail | Symfony Mailer | All-Inkl SMTP | EU transactional provider |

## 3. Request lifecycle

1. The session cookie authenticates the user, and the `TenantContext` is resolved from the active membership.
2. The CSRF token is validated for state-changing requests.
3. The controller maps the request to a DTO (validated) and then to a command/query.
4. The handler checks permission through a Voter, then runs domain logic inside one transaction.
5. Domain events are written to the outbox at commit time.
6. The response DTO is serialised (no entities).
7. Outbox messages are dispatched by the next cron tick (phase 1) or immediately by workers (phase 2).

## 4. Data architecture

- One MySQL schema, shared across tenants, with a `tenant_id` column on every tenant-owned table ([ADR-0005](./adr/0005-tenant-isolation.md)).
- UUIDv7 primary keys stored as `BINARY(16)`.
- Use an outbox table for reliable events and an audit table (append-only, hash-chained) for sensitive actions.
- Personal-data registry: `#[PersonalData]` attributes produce a machine-readable map used by export, deletion and works-council sheets.

## 5. Cross-cutting services (in `src/Shared` or the Platform modules)

`TenantContext`, `Clock`, `IdGenerator`, `Money`, `AuditLogger`, `PermissionChecker`, `FeatureEntitlements` (module on/off per tenant), `Notifier`, `FileStorage`, `SearchIndex`, `AiGateway`, `Translator`, `RetentionPolicy`, `Outbox`.

## 6. Environments

| Env | Where | Data |
| --- | --- | --- |
| local | DDEV (PHP 8.5, MySQL version = production, Mailpit) | Synthetic seeds |
| ci | GitHub Actions (MySQL service container) | Synthetic fixtures |
| staging | `staging.workplace.ydevs.de` (All-Inkl subdomain) | Demo tenant only |
| production | `workplace.ydevs.de` (provisional) | Pilot tenants |

## 7. Deployment (phase 1)

The pattern is **proven in production on the sibling project "ayesil ID"** (same All-Inkl setup: PHP 8.5, MariaDB 10.11, Deployer 8). Workplace reuses it with Symfony tasks instead of Laravel tasks.

| Aspect | Rule |
| --- | --- |
| Tool | **Deployer 8** (`deploy.php` in the repo root, `recipe/symfony.php`) |
| Code transfer | `update_code_strategy: local_archive`: a `git archive` of the target revision is uploaded, so **the server never needs GitHub credentials** |
| PHP / Composer on the server | `bin/php = /usr/bin/php85`, `bin/composer = /usr/bin/php85 /usr/bin/composer` (verify on the Workplace host in Step 00) |
| Frontend assets | Built in CI (or locally inside DDEV), then uploaded to `{{release_path}}/public/app/` and `chmod -R u=rwX,go=rX` (container builds create 0600 files) |
| Writable dirs | `writable_mode: chmod` (no ACL/sudo on KAS), mode `0750` |
| Shared | `shared_dirs: [var/log, var/storage]`, `shared_files: [.env.local]` |
| Layout | `<base>/workplace.ydevs.de/{staging,live}/{releases,shared,current}`. The domain document root points to `…/<stage>/current/public`. |
| Keep releases | 5. Rollback = `dep rollback <stage>` (migrations are expand → migrate → contract, so backward-compatible for one release). |
| Safety task `deploy:check_env` | Aborts if `shared/.env.local` is missing, `APP_SECRET` is unset, required keys are malformed or `APP_DEBUG=1`. Sets `chmod 600` on the env file. |
| OPcache | No CLI access to FPM, so reset it by touching `current/public/index.php` after publish |
| Task order | `build:assets` (before) → prepare → check_env → vendors → upload assets → cache clear/warmup → migrations → publish → opcache reset; on failure: unlock |

**CI/CD (GitHub Actions `deploy.yml`):**

- `main` → **staging** automatically after the `CI` workflow succeeds (`workflow_run`). Tag `v*` → **live**, gated by required reviewers on the `live` GitHub Environment. `workflow_dispatch` allows a manual stage choice.
- The kill switch is the repository variable `DEPLOY_ENABLED=true`; deploys are skipped until it is set.
- Per-environment secrets: `DEPLOY_SSH_KEY` (dedicated Ed25519 key, authorised on All-Inkl only) and `KAS_KNOWN_HOSTS` (pinned host key, so no `StrictHostKeyChecking=no` in CI). Host, user and path come from environment variables/secrets.
- Actions are pinned by commit SHA. `permissions: contents: read`, `concurrency: deploy`, 20 min timeout.
- A smoke test after deploy: `curl -fsS <url>/health` and `<url>/.well-known/security.txt`.

**Server details** (hostname, SSH user, account path, DB credentials) are never committed. Locally they live in a git-ignored `server.local.md` (same convention as `serverr.txt` in the ID project) and `.env.deploy.local`. In CI they live in GitHub environment secrets.

## 8. Observability

- JSON logs with request IDs, plus error tracking (EU region) with PII scrubbing.
- `/health` (liveness) and `/health/ready` (DB, storage, queue lag): protected and aggregated, no details exposed publicly.
- Metrics: queue lag, failed jobs, AI usage and cost, storage per tenant, p95 latency (logged and aggregated nightly in phase 1).
- An uptime monitor runs externally (EU service).
