<?php

declare(strict_types=1);

namespace App\Organisation\Application;

use App\Shared\Application\Permission\PermissionDefinition;
use App\Shared\Application\Permission\PermissionProvider;
use App\Shared\Application\Permission\RoleTemplate;

/** Organisation permissions (module spec §6); each arrives with its endpoint. */
final readonly class OrganisationPermissions implements PermissionProvider
{
    public const string COMPANY_UPDATE = 'organisation.company.update';

    public const string LOCATION_MANAGE = 'organisation.location.manage';

    public const string DEPARTMENT_MANAGE = 'organisation.department.manage';

    public const string TEAM_MANAGE = 'organisation.team.manage';

    public function permissions(): array
    {
        return [
            new PermissionDefinition(self::COMPANY_UPDATE, 'Change company data', [RoleTemplate::Owner, RoleTemplate::Admin], true),
            new PermissionDefinition(self::LOCATION_MANAGE, 'Create, change and archive locations', [RoleTemplate::Owner, RoleTemplate::Admin]),
            new PermissionDefinition(self::DEPARTMENT_MANAGE, 'Create, change, move and archive departments', [RoleTemplate::Owner, RoleTemplate::Admin]),
            new PermissionDefinition(self::TEAM_MANAGE, 'Create and change teams and their members', [RoleTemplate::Owner, RoleTemplate::Admin, RoleTemplate::Hr]),
        ];
    }
}
