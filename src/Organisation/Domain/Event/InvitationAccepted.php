<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Event;

use App\Organisation\Domain\Invitation\InvitationId;
use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

final readonly class InvitationAccepted implements TenantDomainEvent
{
    public function __construct(
        public TenantId $tenant,
        public InvitationId $invitation,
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
        return ['tenantId' => $this->tenant->toString(), 'invitationId' => $this->invitation->toString(), 'membershipId' => $this->membership->toString(), 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), InvitationId::fromString(Payload::string($payload, 'invitationId')), MembershipId::fromString(Payload::string($payload, 'membershipId')), Payload::dateTime($payload, 'occurredAt'));
    }
}
