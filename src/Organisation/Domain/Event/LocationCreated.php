<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Event;

use App\Organisation\Domain\Location\LocationId;
use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

final readonly class LocationCreated implements TenantDomainEvent
{
    public function __construct(
        public TenantId $tenant,
        public LocationId $location,
        public string $bundesland,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function tenantId(): TenantId
    {
        return $this->tenant;
    }

    public function toPayload(): array
    {
        return ['tenantId' => $this->tenant->toString(), 'locationId' => $this->location->toString(), 'bundesland' => $this->bundesland, 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), LocationId::fromString(Payload::string($payload, 'locationId')), Payload::string($payload, 'bundesland'), Payload::dateTime($payload, 'occurredAt'));
    }
}
