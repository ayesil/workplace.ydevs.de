<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Event;

use App\Organisation\Domain\Invitation\InvitationId;
use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

final readonly class InvitationCreated implements TenantDomainEvent
{
    public function __construct(
        public TenantId $tenant,
        public InvitationId $invitation,
        public string $channel,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function tenantId(): TenantId
    {
        return $this->tenant;
    }

    public function toPayload(): array
    {
        return ['tenantId' => $this->tenant->toString(), 'invitationId' => $this->invitation->toString(), 'channel' => $this->channel, 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), InvitationId::fromString(Payload::string($payload, 'invitationId')), Payload::string($payload, 'channel'), Payload::dateTime($payload, 'occurredAt'));
    }
}
