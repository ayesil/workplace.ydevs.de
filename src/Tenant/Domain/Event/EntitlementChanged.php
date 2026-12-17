<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Event;

use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

final readonly class EntitlementChanged implements TenantDomainEvent
{
    public function __construct(
        public TenantId $tenant,
        public string $module,
        public bool $enabled,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function tenantId(): TenantId
    {
        return $this->tenant;
    }

    public function toPayload(): array
    {
        return ['tenantId' => $this->tenant->toString(), 'module' => $this->module, 'enabled' => $this->enabled, 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), Payload::string($payload, 'module'), true === ($payload['enabled'] ?? null), Payload::dateTime($payload, 'occurredAt'));
    }
}
