<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Event;

use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

/** The membership no longer points to a person; content shows "Ehemalige:r Mitarbeiter:in" (S03-B16). */
final readonly class MembershipAnonymised implements TenantDomainEvent
{
    public function __construct(
        public TenantId $tenant,
        public MembershipId $membership,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function tenantId(): TenantId
    {
        return $this->tenant;
    }

    public function toPayload(): array
    {
        return ['tenantId' => $this->tenant->toString(), 'membershipId' => $this->membership->toString(), 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), MembershipId::fromString(Payload::string($payload, 'membershipId')), Payload::dateTime($payload, 'occurredAt'));
    }
}
