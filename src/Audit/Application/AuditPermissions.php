<?php

declare(strict_types=1);

namespace App\Audit\Application;

use App\Shared\Application\Permission\PermissionDefinition;
use App\Shared\Application\Permission\PermissionProvider;
use App\Shared\Application\Permission\RoleTemplate;

/** The Audit module itself follows with S01-B29; its permission is needed by the role templates now. */
final readonly class AuditPermissions implements PermissionProvider
{
    public const string EVENT_VIEW = 'audit.event.view';

    public function permissions(): array
    {
        return [
            new PermissionDefinition(self::EVENT_VIEW, 'Read the tenant audit log', [RoleTemplate::Owner, RoleTemplate::Auditor], true),
        ];
    }
}
