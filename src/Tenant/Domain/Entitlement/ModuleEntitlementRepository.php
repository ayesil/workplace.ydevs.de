<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Entitlement;

/**
 * Works inside the current tenant only (the tenant filter applies).
 */
interface ModuleEntitlementRepository
{
    public function add(ModuleEntitlement $entitlement): void;

    public function find(string $module): ?ModuleEntitlement;

    /**
     * @return list<ModuleEntitlement>
     */
    public function all(): array;
}
