<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Event;

use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

final readonly class RoleAssigned implements TenantDomainEvent
{
    public function __construct(
        public TenantId $tenant,
        public MembershipId $membership,
        public string $roleId,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function tenantId(): TenantId
    {
        return $this->tenant;
    }

    public function toPayload(): array
    {
        return ['tenantId' => $this->tenant->toString(), 'membershipId' => $this->membership->toString(), 'roleId' => $this->roleId, 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), MembershipId::fromString(Payload::string($payload, 'membershipId')), Payload::string($payload, 'roleId'), Payload::dateTime($payload, 'occurredAt'));
    }
}
