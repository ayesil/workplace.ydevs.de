<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Module;

use App\Shared\Application\Module\ModuleDefinition;
use App\Shared\Application\Module\ModuleProvider;
use App\Shared\Application\Permission\PermissionDefinition;
use App\Shared\Application\Permission\PermissionProvider;
use App\Shared\Application\Permission\RoleTemplate;

/** A non-kernel module that exists only in tests, until the first real one (Step 04). */
final readonly class ProbeModule implements ModuleProvider, PermissionProvider
{
    public const string PERMISSION = 'probe.item.view';

    public function module(): ModuleDefinition
    {
        return new ModuleDefinition('probe');
    }

    public function permissions(): array
    {
        return [new PermissionDefinition(self::PERMISSION, 'View probe items', [RoleTemplate::Owner])];
    }
}
