<?php

declare(strict_types=1);

namespace App\Shared\Domain\Tenancy;

/**
 * Marks an entity whose rows belong to exactly one tenant. The entity must map
 * the field `tenantId` to the column `tenant_id`; the tenant SQL filter scopes
 * every query on it (ADR-0005).
 */
interface TenantOwned
{
    public function tenantId(): TenantId;
}
