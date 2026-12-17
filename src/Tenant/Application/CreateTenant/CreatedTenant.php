<?php

declare(strict_types=1);

namespace App\Tenant\Application\CreateTenant;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;

final readonly class CreatedTenant
{
    public function __construct(
        public TenantId $tenantId,
        public UserId $ownerId,
        public MembershipId $ownerMembershipId,
    ) {
    }
}
