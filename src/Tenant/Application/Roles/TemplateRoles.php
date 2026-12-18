<?php

declare(strict_types=1);

namespace App\Tenant\Application\Roles;

use App\Shared\Application\Permission\PermissionRegistry;
use App\Shared\Application\Permission\RoleTemplate;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\Role\Role;
use App\Tenant\Domain\Role\RoleId;
use App\Tenant\Domain\Role\RoleRepository;
use Psr\Clock\ClockInterface;

/**
 * Makes sure a tenant has the four template roles (Owner, Admin, Employee,
 * Auditor). New default permissions are added to existing template roles;
 * nothing is removed, so changes made by the tenant stay. The owner role
 * always holds every permission the registry gives the owner template.
 * Runs inside the tenant's context and a transaction.
 */
final readonly class TemplateRoles
{
    public const array NAMES = [
        'owner' => 'Inhaber/in',
        'admin' => 'Administrator/in',
        'employee' => 'Mitarbeiter/in',
        'auditor' => 'Prüfer/in',
        'hr' => 'Personal',
    ];

    public function __construct(
        private RoleRepository $roles,
        private PermissionRegistry $registry,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return array<string, Role> template key => role
     */
    public function ensure(TenantId $tenant): array
    {
        $result = [];
        foreach (RoleTemplate::cases() as $template) {
            $role = $this->roles->findByTemplate($template->value);
            if (!$role instanceof Role) {
                $role = new Role(RoleId::fromUuid($this->ids->generate()), $tenant, self::NAMES[$template->value], $template->value, $this->clock->now());
                $this->roles->add($role);
            }

            foreach ($this->registry->namesFor($template) as $permission) {
                $role->grant($permission);
            }

            $result[$template->value] = $role;
        }

        return $result;
    }
}
