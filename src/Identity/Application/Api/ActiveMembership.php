<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;

final readonly class ActiveMembership
{
    public function __construct(
        public MembershipId $membershipId,
        public TenantId $tenantId,
    ) {
    }
}
