# Guide: add a tenant-owned resource

> For developers. Follow the steps in this order. Each step names the check that fails the gate when the step is missed. Background: [ADR-0005](../02-architecture/adr/0005-tenant-isolation.md), [backend rules](../01-rules/02-backend-rules.md), [testing rules §2](../01-rules/06-testing-rules.md#2-mandatory-test-cases-per-resource).

The examples use `Role` in the Tenant module (`src/Tenant/Domain/Role/Role.php`).

## 1. Entity

- Implement `App\Shared\Domain\Tenancy\TenantOwned` and store the tenant in a non-null `tenant_id` column.
- Take the `TenantId` in the constructor from the current context; never accept it from request data.
- Start every composite index and every unique constraint with `tenant_id`, for example `#[ORM\UniqueConstraint(columns: ['tenant_id', 'name'])]`.
- Prefix the table with the module name (`tenant_role`, `identity_user_session`).

Check: the PHPStan rule `EntityTenancyRule` fails for an entity that is neither `TenantOwned` nor `#[PlatformScoped]`.

## 2. Filter and repository

- The Doctrine tenant filter adds `tenant_id = :tenant` to every query of a `TenantOwned` entity. Do not disable it. A platform task uses `TenantContext::runAsPlatform()`, which is audited as `platform.access`.
- `EntityManager::find()` bypasses SQL filters. Pass every entity loaded by ID through `TenantOwnership::require($entity, 'Role')`: it throws the not-found exception when the row belongs to another tenant (see `DoctrineRoleRepository::get()`).
- Repository interfaces live in `Domain/`; Doctrine implementations live in `Infrastructure/Doctrine/` with `#[AsAlias]`.

## 3. Messages and jobs

A message that works on tenant data implements `App\Shared\Application\Message\TenantScopedMessage`. `TenantMiddleware` stamps it with the current tenant on dispatch and restores that tenant's context in the worker; a tenant-scoped message without the stamp is rejected (`TenantWorkerTest`).

## 4. Personal data

Tag every field that holds personal data with `#[PersonalData(category: …, retention: '…')]`. Then update the snapshot with `ddev exec "UPDATE_SNAPSHOTS=1 php bin/phpunit --filter PersonalDataSnapshot"` and review the diff of `tests/Snapshots/personal-data-map.txt`. A new category or legal basis also needs a row in the module spec §9.

## 5. Permission

Add the permission to the module's `PermissionProvider` (`module.resource.action`, a description, the role templates). `app:permissions:sync` runs on every deploy. Protect the route with `#[IsGranted(YourPermissions::CONSTANT)]`. Checks: `RouteAccessTest` fails for a route that answers without a session or without the permission; `RegisteredPermissionsTest` fails for an unregistered permission.

## 6. Audit

For a sensitive change, add a case to `AuditAction` with its allowed metadata keys (no content, secrets or e-mail addresses) and call `AuditLog::record()` in the same transaction as the change. Add the action to the module spec's audit catalogue.

## 7. Tests

1. API tests for create, read, update and delete, 422 with field paths, 401 and 403 (testing rules §2).
2. A cross-tenant test with the `CrossTenantAccess` trait (`twoTenants()`): the other tenant's ID answers 404, and lists never contain its rows.
3. Mark that test class with `#[CoversTenantIsolation(YourEntity::class)]`. Check: `app:tests:tenant-coverage` (run by `TenantCoverageTest`) fails for every `TenantOwned` entity without such a test.

## 8. Documentation

Update the module spec (domain model, permissions, API, events, personal data), regenerate `openapi.json` with `ddev composer api:dump` (the gate fails when it is stale) and tick the step checklist.
