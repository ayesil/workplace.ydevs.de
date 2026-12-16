<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Shared\Domain\Tenancy\TenantId;

/** Implemented by the Tenant module, which owns tenant settings. */
interface SessionPolicyProvider
{
    public function forTenant(TenantId $tenant): SessionPolicy;
}
