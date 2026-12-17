<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;

/** Implemented by the Tenant module, which knows roles and the tenant policy (S01-B21). */
interface MfaRequirement
{
    public function isRequired(MembershipId $membership, TenantId $tenant): bool;
}
