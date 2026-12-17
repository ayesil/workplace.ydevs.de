<?php

declare(strict_types=1);

namespace App\Audit\Application;

use App\Shared\Application\Module\ModuleDefinition;
use App\Shared\Application\Module\ModuleProvider;

final readonly class AuditModule implements ModuleProvider
{
    public function module(): ModuleDefinition
    {
        return new ModuleDefinition('audit', kernel: true);
    }
}
