<?php

declare(strict_types=1);

namespace App\Tenant\Application;

use App\Shared\Application\Permission\PermissionDefinition;
use App\Shared\Application\Permission\PermissionProvider;
use App\Shared\Application\Permission\RoleTemplate;

final readonly class TenantPermissions implements PermissionProvider
{
    public const string SETTINGS_VIEW = 'tenant.settings.view';

    public const string SETTINGS_MANAGE = 'tenant.settings.manage';

    public const string ROLE_VIEW = 'tenant.role.view';

    public const string ROLE_MANAGE = 'tenant.role.manage';

    public const string ENTITLEMENT_MANAGE = 'tenant.entitlement.manage';

    public const string BRANDING_MANAGE = 'tenant.branding.manage';

    public function permissions(): array
    {
        return [
            new PermissionDefinition(self::SETTINGS_VIEW, 'View tenant settings and security policy', [RoleTemplate::Owner, RoleTemplate::Admin], true),
            new PermissionDefinition(self::SETTINGS_MANAGE, 'Change settings and the security policy', [RoleTemplate::Owner], true),
            new PermissionDefinition(self::ROLE_VIEW, 'View roles and their permissions', [RoleTemplate::Owner, RoleTemplate::Admin], true),
            new PermissionDefinition(self::ROLE_MANAGE, 'Create, change and assign roles', [RoleTemplate::Owner, RoleTemplate::Admin], true),
            new PermissionDefinition(self::ENTITLEMENT_MANAGE, 'Enable or disable modules', [RoleTemplate::Owner], true),
            new PermissionDefinition(self::BRANDING_MANAGE, 'Change the default theme preset, accent colour and logo', [RoleTemplate::Owner, RoleTemplate::Admin], true),
        ];
    }
}
