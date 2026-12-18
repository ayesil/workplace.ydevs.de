<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Event;

use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

final readonly class CompanySettingsUpdated implements TenantDomainEvent
{
    /**
     * @param list<string> $changed field names
     */
    public function __construct(
        public TenantId $tenant,
        public array $changed,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function tenantId(): TenantId
    {
        return $this->tenant;
    }

    public function toPayload(): array
    {
        return ['tenantId' => $this->tenant->toString(), 'changed' => implode(',', $this->changed), 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), array_values(array_filter(explode(',', Payload::string($payload, 'changed')), static fn (string $field): bool => '' !== $field)), Payload::dateTime($payload, 'occurredAt'));
    }
}
