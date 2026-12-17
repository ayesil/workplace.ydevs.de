<?php

declare(strict_types=1);

namespace App\Tenant\Application;

use App\Shared\Application\Module\ModuleDefinition;
use App\Shared\Application\Module\ModuleProvider;

final readonly class TenantModule implements ModuleProvider
{
    public function module(): ModuleDefinition
    {
        return new ModuleDefinition('tenant', kernel: true);
    }
}
