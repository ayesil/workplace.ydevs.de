<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Role;

use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use App\Tenant\Domain\Event\RoleAssigned;
use App\Tenant\Domain\Event\RoleRevoked;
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
class MembershipRole implements TenantOwned, RecordsEvents
{
    use EventRecording;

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
        $this->recordThat(new RoleAssigned($tenant, $membership, $role->toString(), $assignedAt));
    }

    /** Call before removing the assignment, so the outbox gets the event. */
    public function recordRevoked(DateTimeImmutable $now): void
    {
        $this->recordThat(new RoleRevoked($this->tenantId(), $this->membershipId(), $this->roleId()->toString(), $now));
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
