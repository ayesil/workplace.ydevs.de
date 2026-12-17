<?php

declare(strict_types=1);

namespace App\Tenant\Domain;

use App\Shared\Domain\Tenancy\TenantId;

interface TenantRepository
{
    public function add(Tenant $tenant): void;

    public function find(TenantId $id): ?Tenant;

    public function findBySlug(TenantSlug $slug): ?Tenant;

    /**
     * @return list<Tenant>
     */
    public function all(): array;
}
