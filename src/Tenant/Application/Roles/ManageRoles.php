<?php

declare(strict_types=1);

namespace App\Tenant\Application\Roles;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Permission\PermissionRegistry;
use App\Shared\Application\Permission\RoleTemplate;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\TenantPermissions;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\Role\MembershipRole;
use App\Tenant\Domain\Role\Role;
use App\Tenant\Domain\Role\RoleId;
use App\Tenant\Domain\Role\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Role changes by a member (S01-B25–B27):
 * - delegation: a member can grant or take away only permissions they hold
 *   through their roles, also those of switched-off modules (so nobody can
 *   prepare access to a module before it is switched on);
 * - the owner role cannot be changed;
 * - at least one active member keeps `tenant.role.manage`.
 */
final readonly class ManageRoles
{
    public function __construct(
        private RoleRepository $roles,
        private MembershipRepository $memberships,
        private CurrentSession $currentSession,
        private PermissionRegistry $registry,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private EntityManagerInterface $entityManager,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * @param list<string> $permissions
     *
     * @throws RoleProblem
     */
    public function create(string $name, array $permissions): Role
    {
        $this->assertDelegable($permissions);

        return $this->transactions->run(function () use ($name, $permissions): Role {
            if ($this->roles->findByName($name) instanceof Role) {
                throw RoleProblem::nameTaken();
            }

            $role = new Role(RoleId::fromUuid($this->ids->generate()), $this->tenantContext->tenantId(), $name, null, $this->clock->now());
            $role->replacePermissions($permissions);

            $this->roles->add($role);
            $this->audit->record(AuditAction::RoleCreated, ['name' => $role->name(), 'permissions' => $role->permissionNames()], 'Role', $role->id()->toString());

            return $role;
        });
    }

    /**
     * @param list<string>|null $permissions
     *
     * @throws RoleProblem
     */
    public function update(RoleId $id, ?string $name, ?array $permissions): Role
    {
        return $this->transactions->run(function () use ($id, $name, $permissions): Role {
            $role = $this->roles->get($id);
            if (RoleTemplate::Owner->value === $role->template()) {
                throw RoleProblem::ownerRoleLocked();
            }

            if (null !== $name && trim($name) !== $role->name()) {
                $other = $this->roles->findByName($name);
                if ($other instanceof Role && !$other->id()->equals($role->id())) {
                    throw RoleProblem::nameTaken();
                }

                $role->rename($name);
            }

            $added = [];
            $removed = [];
            if (null !== $permissions) {
                $current = $role->permissionNames();
                $added = array_values(array_diff($permissions, $current));
                $removed = array_values(array_diff($current, $permissions));
                $this->assertDelegable([...$added, ...$removed]);
                $role->replacePermissions($permissions);
            }

            $this->audit->record(AuditAction::RoleChanged, ['name' => $role->name(), 'permissionsAdded' => $added, 'permissionsRemoved' => $removed], 'Role', $role->id()->toString());

            $this->assertRolesStayManageable();

            return $role;
        });
    }

    /**
     * Replaces the roles of a membership.
     *
     * @param list<RoleId> $roleIds
     *
     * @throws RoleProblem
     */
    public function assign(MembershipId $membershipId, array $roleIds): void
    {
        $this->transactions->run(function () use ($membershipId, $roleIds): void {
            $this->memberships->get($membershipId);
            $wanted = [];
            foreach ($roleIds as $roleId) {
                $wanted[$roleId->toString()] = $this->roles->get($roleId);
            }

            $current = [];
            // Company-wide assignments only; scoped ones are managed through Organisation (S03-B11).
            foreach ($this->roles->assignmentsOf($membershipId) as $assignment) {
                if ('' === $assignment->scopeKey()) {
                    $current[$assignment->roleId()->toString()] = $assignment;
                }
            }

            $changed = [];
            foreach (array_diff_key($wanted, $current) as $role) {
                $changed[] = $role;
                $this->roles->assign(new MembershipRole($this->ids->generate(), $this->tenantContext->tenantId(), $membershipId, $role->id(), $this->clock->now()));
                $this->audit->record(AuditAction::RoleAssigned, ['roleId' => $role->id()->toString(), 'roleName' => $role->name()], 'Membership', $membershipId->toString());
            }

            foreach (array_diff_key($current, $wanted) as $assignment) {
                $removedRole = $this->roles->get($assignment->roleId());
                $changed[] = $removedRole;
                $assignment->recordRevoked($this->clock->now());
                $this->roles->unassign($assignment);
                $this->audit->record(AuditAction::RoleRemoved, ['roleId' => $removedRole->id()->toString(), 'roleName' => $removedRole->name()], 'Membership', $membershipId->toString());
            }

            $changedPermissions = [];
            foreach ($changed as $role) {
                foreach ($role->permissionNames() as $permission) {
                    $changedPermissions[$permission] = true;
                }
            }

            $this->assertDelegable(array_keys($changedPermissions));
            $this->assertRolesStayManageable();
        });
    }

    /**
     * Whether the current member may grant these roles (delegation rule,
     * S01-B27); used when an invitation presets roles.
     *
     * @param list<RoleId> $roleIds
     *
     * @throws RoleProblem
     */
    public function assertCanGrant(array $roleIds): void
    {
        $permissions = [];
        foreach ($roleIds as $roleId) {
            foreach ($this->roles->get($roleId)->permissionNames() as $permission) {
                $permissions[$permission] = true;
            }
        }
        $this->assertDelegable(array_keys($permissions));
    }

    /**
     * @param list<string> $permissions
     *
     * @throws RoleProblem
     */
    private function assertDelegable(array $permissions): void
    {
        $principal = $this->currentSession->principal();
        $held = $principal instanceof SessionPrincipal && !$principal->mfaPending ? $this->roles->permissionsOf($principal->membershipId) : [];
        foreach ($permissions as $permission) {
            if (!$this->registry->has($permission)) {
                throw RoleProblem::unknownPermission();
            }

            if (!\in_array($permission, $held, true)) {
                throw RoleProblem::delegationDenied();
            }
        }
    }

    /**
     * @throws RoleProblem
     */
    private function assertRolesStayManageable(): void
    {
        $this->entityManager->flush();
        if ($this->roles->countActiveMembershipsWith(TenantPermissions::ROLE_MANAGE) < 1) {
            throw RoleProblem::lastRoleManager();
        }
    }
}
