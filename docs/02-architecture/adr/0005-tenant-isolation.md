# ADR-0005 — Tenant isolation: shared schema with enforced `tenant_id`

- **Status:** Accepted
- **Date:** 2026-12-11
- **Deciders:** Abdullatif Yeşil
- **Step:** S01

## Context

Workplace is multi-tenant SaaS. A cross-tenant leak is the worst possible bug (S1). Shared hosting gives us one MySQL database (or a few).

## Options considered

| Option | Pros | Cons |
| --- | --- | --- |
| Database per tenant | Strong isolation | Not feasible on shared hosting; migrations × N |
| Schema per tenant | Good isolation | MySQL schemas = databases; same problem |
| **Shared schema + `tenant_id`** | Simple ops, one migration | Isolation depends on code, so it needs defence in depth |

## Decision

Shared schema with **four layers of defence**:

1. **Context:** `TenantContext` is set only from the authenticated membership (or the portal contact's customer tenant). It is immutable per request. Console and jobs must set it explicitly.
2. **Doctrine SQL filter:** it automatically appends `tenant_id = :tenant` to every `TenantOwned` entity. Disabling it requires `TenantContext::runAsPlatform()`, which is audited.
3. **Repository assertions:** the loaded aggregate's tenant equals the context, otherwise a `NotFound` is thrown.
4. **Tests:** the shared trait `CrossTenantAccessTest` must be used for every resource (two-tenant fixture). A Deptrac or PHPStan custom rule flags entities without `TenantOwned` that are not explicitly marked `#[PlatformScoped]`.

Additional rules:

- Composite indexes start with `tenant_id`.
- Unique constraints include `tenant_id` (for example `(tenant_id, email)`).
- File storage paths are prefixed with the tenant ID. Signed URLs embed the tenant and expire.
- Search and vector queries always include the tenant predicate in the query itself, never as a post-filter.
- Cache keys include the tenant ID and the permission fingerprint.

## Consequences

Cheap to operate. Isolation is verified by automated tests at every gate (see the [master check](../../04-steps/master-check.md)).

## Implementation notes (Step 01, 2026-12-17)

- `TenantContext` is set by `EnterTenantContextListener` from the session's active membership; a client-supplied tenant ID is ignored (`testClientSuppliedTenantIdIsIgnored`). Console commands and jobs set it explicitly; `runAsPlatform()` is audited as `platform.access` (`AuditPlatformAccessRecorder`).
- The Doctrine filter covers every `TenantOwned` entity; the PHPStan rule `EntityTenancyRule` fails the build for an entity that is neither `TenantOwned` nor `#[PlatformScoped]`.
- Messenger: `TenantMiddleware` stamps every tenant-owned message with its tenant and restores the context in the worker; a tenant-owned message without the stamp is rejected (`TenantWorkerTest`).
- Tests: the trait is `CrossTenantAccess` (not `CrossTenantAccessTest`); `app:tests:tenant-coverage` lists every `TenantOwned` entity without a cross-tenant test, and `TenantCoverageTest` fails when the list is not empty.
- Foreign keys from `tenant_membership` to `tenant` and `identity_user` are not added yet (module boundaries); see the module spec, §13.
- How to add a new tenant-owned resource: [guide](../../06-guides/tenant-owned-resource.md).

