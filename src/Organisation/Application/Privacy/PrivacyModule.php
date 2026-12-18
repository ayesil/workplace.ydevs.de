<?php

declare(strict_types=1);

namespace App\Organisation\Application\Privacy;

use App\Shared\Application\Module\ModuleDefinition;
use App\Shared\Application\Module\ModuleProvider;
use App\Shared\Application\Permission\PermissionDefinition;
use App\Shared\Application\Permission\PermissionProvider;
use App\Shared\Application\Permission\RoleTemplate;

/**
 * Privacy tooling (registry, subject export and erasure) is code of the
 * Organisation module with its own `privacy.*` permissions (spec §6).
 */
final readonly class PrivacyModule implements ModuleProvider, PermissionProvider
{
    public const string REGISTRY_READ = 'privacy.registry.read';

    public const string SUBJECT_EXPORT = 'privacy.subject.export';

    public const string SUBJECT_ERASE = 'privacy.subject.erase';

    public function module(): ModuleDefinition
    {
        return new ModuleDefinition('privacy', kernel: true);
    }

    public function permissions(): array
    {
        return [
            new PermissionDefinition(self::REGISTRY_READ, 'Read which personal data the system stores', [RoleTemplate::Owner, RoleTemplate::Admin, RoleTemplate::Hr, RoleTemplate::Auditor]),
            new PermissionDefinition(self::SUBJECT_EXPORT, 'Export the data of one person', [RoleTemplate::Owner, RoleTemplate::Hr], true),
            new PermissionDefinition(self::SUBJECT_ERASE, 'Erase the data of one person', [RoleTemplate::Owner, RoleTemplate::Hr], true),
        ];
    }
}
