<?php

declare(strict_types=1);

namespace App\Shared\Application\Permission;

/** The role templates every tenant starts with (platform-kernel spec §6). */
enum RoleTemplate: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Employee = 'employee';
    case Auditor = 'auditor';
    case Hr = 'hr';

    public const array ALL_MEMBERS = [self::Owner, self::Admin, self::Employee, self::Auditor, self::Hr];
}
