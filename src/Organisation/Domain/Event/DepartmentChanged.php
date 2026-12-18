<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Event;

use App\Organisation\Domain\Department\DepartmentId;
use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;

/** `change` is `created`, `changed`, `moved` or `archived`. */
final readonly class DepartmentChanged implements TenantDomainEvent
{
    public function __construct(
        public TenantId $tenant,
        public DepartmentId $department,
        public string $change,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function tenantId(): TenantId
    {
        return $this->tenant;
    }

    public function toPayload(): array
    {
        return ['tenantId' => $this->tenant->toString(), 'departmentId' => $this->department->toString(), 'change' => $this->change, 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(TenantId::fromString(Payload::string($payload, 'tenantId')), DepartmentId::fromString(Payload::string($payload, 'departmentId')), Payload::string($payload, 'change'), Payload::dateTime($payload, 'occurredAt'));
    }
}
