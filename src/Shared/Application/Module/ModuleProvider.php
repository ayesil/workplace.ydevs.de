<?php

declare(strict_types=1);

namespace App\Shared\Application\Module;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag]
interface ModuleProvider
{
    public function module(): ModuleDefinition;
}
