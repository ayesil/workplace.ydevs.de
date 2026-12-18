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
use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

/**
 * Assigns a role to a membership (S01-B25), optionally limited to a scope
 * (S03-B11): a location, a department with its subtree or a team. A scoped
 * assignment grants only scopable permissions, and only inside the scope.
 * `scopeKey` is `<type>:<id>`, or empty for the whole company.
 */
#[ORM\Entity]
#[ORM\Table(name: 'tenant_membership_role')]
#[ORM\UniqueConstraint(name: 'uniq_tenant_membership_role_scope', columns: ['tenant_id', 'membership_id', 'role_id', 'scope_key'])]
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

    #[ORM\Column(length: 12, nullable: true)]
    private ?string $scopeType;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $scopeId;

    #[ORM\Column(length: 60, options: ['default' => ''])]
    private string $scopeKey;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        TenantId $tenant,
        MembershipId $membership,
        RoleId $role,
        #[ORM\Column]
        private DateTimeImmutable $assignedAt,
        ?string $scopeType = null,
        ?Uuid $scopeId = null,
    ) {
        if ((null === $scopeType) !== (!$scopeId instanceof Uuid)) {
            throw new InvalidArgumentException('A scope needs a type and an ID.');
        }
        $this->scopeType = $scopeType;
        $this->scopeId = $scopeId;
        $this->scopeKey = null === $scopeType || !$scopeId instanceof Uuid ? '' : $scopeType.':'.$scopeId->toRfc4122();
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

    public function scopeType(): ?string
    {
        return $this->scopeType;
    }

    public function scopeId(): ?string
    {
        return $this->scopeId?->toRfc4122();
    }

    public function scopeKey(): string
    {
        return $this->scopeKey;
    }

    public function assignedAt(): DateTimeImmutable
    {
        return $this->assignedAt;
    }
}
