<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Event;

use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

/** The setup wizard was applied for the first time; the dashboard drops its onboarding card (Step 04). */
final readonly class TenantSetupCompleted implements TenantDomainEvent
{
    public function __construct(
        public TenantId $tenant,
        public int $locations,
        public int $departments,
        public int $invitations,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function tenantId(): TenantId
    {
        return $this->tenant;
    }

    public function toPayload(): array
    {
        return ['tenantId' => $this->tenant->toString(), 'locations' => $this->locations, 'departments' => $this->departments, 'invitations' => $this->invitations, 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), Payload::int($payload, 'locations'), Payload::int($payload, 'departments'), Payload::int($payload, 'invitations'), Payload::dateTime($payload, 'occurredAt'));
    }
}
