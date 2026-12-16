<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Shared\Domain\Tenancy\TenantId;

/** Implemented by the Tenant module, which owns tenant settings (S01-B10). */
interface SecurityPolicyProvider
{
    public function forTenant(TenantId $tenant): SecurityPolicy;
}
