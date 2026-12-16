<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

use App\Shared\Domain\Tenancy\TenantId;

/**
 * An event about tenant-owned data. Its handlers run inside that tenant.
 */
interface TenantDomainEvent extends DomainEvent
{
    public function tenantId(): TenantId;
}
