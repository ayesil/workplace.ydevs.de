<?php

declare(strict_types=1);

namespace App\Shared\Application\Tenancy;

use App\Shared\Domain\Tenancy\TenantId;

/**
 * Applies the current tenant to the persistence layer (the Doctrine tenant
 * filter). With no tenant, tenant-owned queries must fail instead of returning
 * rows of all tenants.
 */
interface TenantScope
{
    public function scopeTo(?TenantId $tenant): void;

    public function suspend(): void;

    public function resume(?TenantId $tenant): void;
}
