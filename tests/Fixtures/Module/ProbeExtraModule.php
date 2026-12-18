<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Module;

use App\Shared\Application\Module\ModuleDefinition;
use App\Shared\Application\Module\ModuleProvider;

/** A second test module that needs `probe` (dependency checks, S03-B12). */
final readonly class ProbeExtraModule implements ModuleProvider
{
    public function module(): ModuleDefinition
    {
        return new ModuleDefinition('probeextra', dependencies: ['probe']);
    }
}
