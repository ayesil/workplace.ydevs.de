<?php

declare(strict_types=1);

namespace App\Organisation\Application;

use App\Shared\Application\Module\ModuleDefinition;
use App\Shared\Application\Module\ModuleProvider;

final readonly class OrganisationModule implements ModuleProvider
{
    public function module(): ModuleDefinition
    {
        return new ModuleDefinition('organisation', kernel: true);
    }
}
