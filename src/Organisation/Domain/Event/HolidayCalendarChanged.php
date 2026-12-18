<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Event;

use App\Organisation\Domain\Location\LocationId;
use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

/** A company day was added or removed; absence and calendars recompute (Step 19). */
final readonly class HolidayCalendarChanged implements TenantDomainEvent
{
    public function __construct(
        public TenantId $tenant,
        /** Null: every location. */
        public ?LocationId $location,
        public string $day,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function tenantId(): TenantId
    {
        return $this->tenant;
    }

    public function toPayload(): array
    {
        return ['tenantId' => $this->tenant->toString(), 'locationId' => $this->location?->toString() ?? '', 'day' => $this->day, 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        $location = Payload::string($payload, 'locationId');

        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), '' === $location ? null : LocationId::fromString($location), Payload::string($payload, 'day'), Payload::dateTime($payload, 'occurredAt'));
    }
}
