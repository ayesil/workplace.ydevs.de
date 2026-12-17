<?php

declare(strict_types=1);

namespace App\Shared\Application\Permission;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/** Each module registers its permissions in code (S01-B24). */
#[AutoconfigureTag]
interface PermissionProvider
{
    /**
     * @return list<PermissionDefinition>
     */
    public function permissions(): array;
}
