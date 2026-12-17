<?php

declare(strict_types=1);

namespace App\Shared\Application\Tenancy;

use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Tenancy\TenantOwned;

/**
 * Second line of defence after the SQL filter (ADR-0005): repositories call it
 * on every loaded aggregate. A mismatch is reported as "not found", never as
 * "forbidden".
 */
final readonly class TenantOwnership
{
    public function __construct(private TenantContext $context)
    {
    }

    /**
     * @template T of TenantOwned
     *
     * @param T|null $entity
     *
     * @return T
     *
     * @throws ResourceNotFound
     */
    public function require(?TenantOwned $entity, string $type): TenantOwned
    {
        if (!$entity instanceof TenantOwned || $this->context->isPlatform()) {
            return $entity ?? throw ResourceNotFound::of($type);
        }

        if (!$entity->tenantId()->equals($this->context->tenantId())) {
            throw ResourceNotFound::of($type);
        }

        return $entity;
    }
}
