<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Shared\Application\Module\ModuleDefinition;
use App\Shared\Application\Module\ModuleProvider;

final readonly class IdentityModule implements ModuleProvider
{
    public function module(): ModuleDefinition
    {
        return new ModuleDefinition('identity', kernel: true);
    }
}
