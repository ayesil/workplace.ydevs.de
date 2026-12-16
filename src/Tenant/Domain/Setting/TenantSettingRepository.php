<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Setting;

/**
 * Works inside the current tenant only (the tenant filter applies).
 */
interface TenantSettingRepository
{
    public function add(TenantSetting $setting): void;

    public function find(string $name): ?TenantSetting;
}
