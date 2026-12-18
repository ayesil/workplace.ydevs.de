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

    public const string USER_READ = 'organisation.user.read';

    public const string USER_MANAGE = 'organisation.user.manage';

    public const string INVITATION_MANAGE = 'organisation.invitation.manage';

    public const string USER_DEACTIVATE = 'organisation.user.deactivate';

    public const string HOLIDAY_CALENDAR_MANAGE = 'organisation.holiday_calendar.manage';

    public const string SETUP_MANAGE = 'organisation.setup.manage';

    public const string ROLE_ASSIGN_SCOPED = 'organisation.role.assign_scoped';

    public function permissions(): array
    {
        return [
            new PermissionDefinition(self::COMPANY_UPDATE, 'Change company data', [RoleTemplate::Owner, RoleTemplate::Admin], true),
            new PermissionDefinition(self::LOCATION_MANAGE, 'Create, change and archive locations', [RoleTemplate::Owner, RoleTemplate::Admin]),
            new PermissionDefinition(self::DEPARTMENT_MANAGE, 'Create, change, move and archive departments', [RoleTemplate::Owner, RoleTemplate::Admin]),
            new PermissionDefinition(self::USER_READ, 'Read people and their profiles', [RoleTemplate::Owner, RoleTemplate::Admin, RoleTemplate::Hr, RoleTemplate::Auditor], scopable: true),
            new PermissionDefinition(self::USER_MANAGE, 'Change profiles of people', [RoleTemplate::Owner, RoleTemplate::Admin, RoleTemplate::Hr], scopable: true),
            new PermissionDefinition(self::INVITATION_MANAGE, 'Invite people, resend, revoke and print invitation cards', [RoleTemplate::Owner, RoleTemplate::Admin, RoleTemplate::Hr], scopable: true),
            new PermissionDefinition(self::USER_DEACTIVATE, 'Deactivate and reactivate people', [RoleTemplate::Owner, RoleTemplate::Admin, RoleTemplate::Hr], true, scopable: true),
            new PermissionDefinition(self::ROLE_ASSIGN_SCOPED, 'Assign roles to people, limited to a location, department or team', [RoleTemplate::Owner, RoleTemplate::Admin], true, scopable: true),
            new PermissionDefinition(self::HOLIDAY_CALENDAR_MANAGE, 'Add and remove company days off', [RoleTemplate::Owner, RoleTemplate::Admin, RoleTemplate::Hr]),
            new PermissionDefinition(self::SETUP_MANAGE, 'Run and apply the setup wizard', [RoleTemplate::Owner], true),
            new PermissionDefinition(self::TEAM_MANAGE, 'Create and change teams and their members', [RoleTemplate::Owner, RoleTemplate::Admin, RoleTemplate::Hr]),
        ];
    }
}
