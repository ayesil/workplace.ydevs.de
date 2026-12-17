<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Shared\Application\Permission\PermissionDefinition;
use App\Shared\Application\Permission\PermissionProvider;
use App\Shared\Application\Permission\RoleTemplate;

final readonly class IdentityPermissions implements PermissionProvider
{
    public const string SESSION_MANAGE_OWN = 'identity.session.manage_own';

    public const string MFA_MANAGE_OWN = 'identity.mfa.manage_own';

    public const string PASSWORD_CHANGE_OWN = 'identity.password.change_own';

    public function permissions(): array
    {
        return [
            new PermissionDefinition(self::SESSION_MANAGE_OWN, 'List and revoke own sessions', RoleTemplate::ALL_MEMBERS),
            new PermissionDefinition(self::MFA_MANAGE_OWN, 'Enrol and disable own MFA', RoleTemplate::ALL_MEMBERS),
            new PermissionDefinition(self::PASSWORD_CHANGE_OWN, 'Change own password', RoleTemplate::ALL_MEMBERS),
        ];
    }
}
