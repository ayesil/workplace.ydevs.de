<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Role;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Assigns a role to a membership (S01-B25). The optional scope (for example a
 * department) arrives with Organisation in Step 03.
 */
#[ORM\Entity]
#[ORM\Table(name: 'tenant_membership_role')]
#[ORM\UniqueConstraint(name: 'uniq_tenant_membership_role', columns: ['tenant_id', 'membership_id', 'role_id'])]
#[ORM\Index(name: 'idx_tenant_membership_role_role', columns: ['tenant_id', 'role_id'])]
class MembershipRole implements TenantOwned
{
    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(type: 'uuid')]
    private Uuid $membershipId;

    #[ORM\Column(type: 'uuid')]
    private Uuid $roleId;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        TenantId $tenant,
        MembershipId $membership,
        RoleId $role,
        #[ORM\Column]
        private DateTimeImmutable $assignedAt,
    ) {
        $this->tenantId = $tenant->uuid();
        $this->membershipId = $membership->uuid();
        $this->roleId = $role->uuid();
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function membershipId(): MembershipId
    {
        return MembershipId::fromUuid($this->membershipId);
    }

    public function roleId(): RoleId
    {
        return RoleId::fromUuid($this->roleId);
    }

    public function assignedAt(): DateTimeImmutable
    {
        return $this->assignedAt;
    }
}
