# 02 — Backend Rules (PHP 8.5 / Symfony / Doctrine / MySQL)

## 1. Baseline

| Topic | Rule |
| --- | --- |
| PHP | 8.5, `declare(strict_types=1);` in every file, `final` classes by default, `readonly` properties and classes where possible. |
| Framework | Use the latest stable Symfony release at project start; pin it in [ADR-0003](../02-architecture/adr/0003-application-stack.md). Upgrade one minor version at a time, each in its own PR. |
| ORM | Doctrine ORM 3 + Doctrine Migrations. Use attribute mapping. |
| Database | **MariaDB 10.11** (All-Inkl production 10.11.19). The DDEV version must match production ([ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md)). Charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Doctrine `server_version: 'mariadb-10.11.19'`. No MySQL-8-only features. |
| Code style | PHP-CS-Fixer with `@Symfony` + `@PER-CS` and risky rules enabled. |
| Static analysis | PHPStan at **max level** with the `phpstan-symfony`, `phpstan-doctrine` and `phpstan-strict-rules` extensions. The baseline file is allowed only for third-party issues. |
| Refactoring | Rector with the matching PHP and Symfony sets, run in CI in `--dry-run` mode. |
| Architecture | Deptrac enforces layer and module boundaries. |
| Tests | PHPUnit (current major version). Infection mutation testing on `Domain/` with a minimum covered-code MSI of 80 % (from Step 01). |

## 2. Module structure

```text
src/
  <Module>/
    Domain/          # Entities, value objects, domain events, domain services, repository interfaces
    Application/     # Use cases (Command/Query + Handler), DTOs, ports
    Infrastructure/  # Doctrine repositories, external adapters, Messenger handlers
    UI/Http/         # Controllers, request/response mapping, OpenAPI attributes
    UI/Cli/          # Console commands
  Shared/            # Kernel-level building blocks only (tenancy, ids, clock, money, audit, events)
```

- **Domain** depends on nothing except `Shared/Domain`.
- **Application** depends on Domain and ports (interfaces).
- **Infrastructure** implements the ports.
- **UI** calls the Application layer only.
- A module accesses another module **only** through that module's `Application/Api` facade or by listening to its domain events. Deptrac fails the build otherwise.

## 3. Controllers and API

- Controllers are thin: map the request to a command or query, dispatch it, and map the result to a response DTO. Business logic in a controller is a review blocker.
- REST + JSON under `/api/v1/…`. The OpenAPI 3.1 spec is generated from attributes and committed as `openapi.json`. CI fails if it is stale.
- Errors use **RFC 9457 Problem Details** (`application/problem+json`) with a stable `type` URI and a translation key.
- Validation uses Symfony Validator on input DTOs. Error responses contain field paths and translation keys, not raw messages.
- List endpoints use cursor pagination (`?cursor=&limit=`, maximum limit 100). Sort and filter fields come from allowlists.
- Writes that may be retried (payments, invoices, imports) require an `Idempotency-Key` header.
- Records that are edited concurrently carry a `version` field and use optimistic locking (`409 Conflict`).
- Rate limits (Symfony RateLimiter) are required on login, password reset, invitations, the public portal, AI and file upload.

## 4. Identity, tenancy and permissions

- IDs are **UUIDv7** (`symfony/uid`) stored as `BINARY(16)`. Do not use auto-increment IDs in public APIs.
- Every tenant-owned entity implements `TenantOwned` and has a non-null `tenant_id` foreign key with an index that starts with `tenant_id`. Step by step: [guide: add a tenant-owned resource](../06-guides/tenant-owned-resource.md).
- Isolation is defence in depth:
  1. `TenantContext` is resolved from the authenticated membership, never from the request body.
  2. A Doctrine SQL filter adds `tenant_id = :current` automatically.
  3. Repository methods additionally assert the tenant on loaded aggregates.
  4. Cross-tenant tests are written for every resource (see [testing rules](./06-testing-rules.md)).
- Permissions are named `<module>.<resource>.<action>`, for example `announcements.announcement.publish`. They are checked through Symfony Voters. Role templates bundle permissions, and roles never appear directly in code.
- Platform-operator access to tenant data requires time-limited, reason-logged "break-glass" access.

## 5. Data modelling

- Store all times in **UTC** as `datetime_immutable`. Convert in the UI using the tenant or user timezone.
- Store calendar dates as a `date` without timezone (for example leave days and holidays).
- Store money as integer minor units + ISO currency (`brick/money`). Never use floats.
- Use PHP backed enums for statuses. Each state machine uses Symfony Workflow or an explicit transition table with tests.
- Use soft delete only where the module spec requires it. Retention jobs perform hard deletes.
- JSON columns are for opaque settings only. Never query business data inside JSON.
- Personal-data fields are tagged with the `#[PersonalData(category: …, retention: …)]` attribute. This feeds export and deletion tooling.

## 6. Transactions, events and jobs

- One use case = one transaction. Domain events are recorded in the aggregate and dispatched **after** commit (outbox table).
- Async work uses Symfony Messenger with the **Doctrine transport** (shared hosting). Handlers are idempotent and safe to retry.
- Scheduled work uses Symfony Scheduler, triggered by the cron runner ([ADR-0002](../02-architecture/adr/0002-hosting-allinkl-first.md)).
- Every job must finish in **under 45 seconds** on shared hosting. Long work is chunked.
- Security decisions are never made asynchronously.

## 7. Files

- Use Flysystem storage only. Local adapter outside the web root first, S3-compatible adapter after Step 13.
- Validate uploads using an allowlist of MIME type **and** extension, magic-byte sniffing and size limits. Rename files to UUIDs.
- Downloads go through an authorised controller or a short-lived signed URL. Never use a public path.
- Malware scanning port: `NullScanner` (logs the risk) until a VPS is available. External users may upload only after Step 13.

## 8. Logging and errors

- Monolog writes structured JSON with `request_id`, `tenant_id` (hashed in shared logs) and `user_id`.
- **Never log** passwords, tokens, message bodies, document content, AI prompts and outputs, HR data or financial details.
- Exceptions go to error tracking (Sentry SaaS EU region or self-hosted GlitchTip) with PII scrubbing.
- In production users see a friendly error with a reference ID. They never see a stack trace.

## 9. Performance

- No N+1 queries. CI runs a query-count assertion on key endpoints.
- API latency budget: p95 < 300 ms for reads and < 500 ms for writes on production hosting at pilot scale.
- Every new query on a large table is reviewed with `EXPLAIN`.
- Caching is allowed only with an explicit tenant + permission cache key and an invalidation rule.

## 10. Forbidden

- `dump()`, `dd()`, `var_dump`, `error_log` in committed code.
- `@` error suppression.
- Static service locators and access to the container from business code.
- Raw SQL with string concatenation (use parameters, always).
- `mixed` in public signatures without justification.
- Catch-all `catch (\Throwable)` without rethrowing or logging with context.
