<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Event;

use App\Organisation\Domain\Team\TeamId;
use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

/** Counts only: consumers reload the members through the facade. */
final readonly class TeamMembershipChanged implements TenantDomainEvent
{
    public function __construct(
        public TenantId $tenant,
        public TeamId $team,
        public int $added,
        public int $removed,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function tenantId(): TenantId
    {
        return $this->tenant;
    }

    public function toPayload(): array
    {
        return ['tenantId' => $this->tenant->toString(), 'teamId' => $this->team->toString(), 'added' => $this->added, 'removed' => $this->removed, 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), TeamId::fromString(Payload::string($payload, 'teamId')), Payload::int($payload, 'added'), Payload::int($payload, 'removed'), Payload::dateTime($payload, 'occurredAt'));
    }
}
