<?php

declare(strict_types=1);

namespace App\Tenant\Application\Api;

use App\Identity\Application\Api\IdentityFacade;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Permission\PermissionChecker;
use App\Shared\Application\Permission\PermissionGrant;
use App\Shared\Application\Permission\PermissionRegistry;
use App\Shared\Application\Permission\Scope;
use App\Shared\Application\Permission\ScopeHierarchy;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\Roles\RoleProblem;
use App\Tenant\Application\TenantPermissions;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\Role\MembershipRole;
use App\Tenant\Domain\Role\Role;
use App\Tenant\Domain\Role\RoleId;
use App\Tenant\Domain\Role\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Role assignments with scope (S03-B11), for the people pages of Organisation.
 *
 * Delegation per scope: a company-wide assignment needs `tenant.role.manage`
 * and every permission of the role company-wide (Step 01 rule). A scoped
 * assignment needs `$assignPermission` and every scopable permission of the
 * role, each with a scope that contains the target scope.
 */
final readonly class MemberRoles
{
    public function __construct(
        private MembershipRepository $memberships,
        private RoleRepository $roles,
        private PermissionChecker $permissions,
        private PermissionRegistry $registry,
        private ScopeHierarchy $hierarchy,
        private IdentityFacade $identity,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private EntityManagerInterface $entityManager,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /** ID of the role created from a template (`admin`, `hr` …) in the current tenant. */
    public function templateRoleId(string $template): ?string
    {
        return $this->roles->findByTemplate($template)?->id()->toString();
    }

    /**
     * @return list<array{roleId: string, roleName: string, template: ?string, scope: ?Scope}>
     */
    public function of(MembershipId $membership): array
    {
        $names = [];
        foreach ($this->roles->all() as $role) {
            $names[$role->id()->toString()] = $role;
        }
        $result = [];
        foreach ($this->roles->assignmentsOf($membership) as $assignment) {
            $role = $names[$assignment->roleId()->toString()] ?? null;
            if ($role instanceof Role) {
                $result[] = ['roleId' => $role->id()->toString(), 'roleName' => $role->name(), 'template' => $role->template(), 'scope' => self::scopeOf($assignment)];
            }
        }

        return $result;
    }

    /**
     * Replaces the role assignments of $membership.
     *
     * @param list<array{roleId: string, scope: ?Scope}> $wanted
     *
     * @throws RoleProblem
     */
    public function replace(MembershipId $membership, array $wanted, string $assignPermission): void
    {
        $this->transactions->run(function () use ($membership, $wanted, $assignPermission): void {
            $member = $this->memberships->get($membership);
            $hasEmail = null !== $this->identity->accountSummary($member->userId())?->email;

            $target = [];
            foreach ($wanted as $item) {
                $role = $this->role($item['roleId']);
                if ($item['scope'] instanceof Scope && !$this->hierarchy->exists($item['scope'])) {
                    throw RoleProblem::unknownScope();
                }
                if (!$hasEmail && $this->isAdministrative($role)) {
                    throw RoleProblem::emailRequired();
                }
                $target[$role->id()->toString().'|'.Scope::key($item['scope'])] = ['role' => $role, 'scope' => $item['scope']];
            }

            $current = [];
            foreach ($this->roles->assignmentsOf($membership) as $assignment) {
                $current[$assignment->roleId()->toString().'|'.$assignment->scopeKey()] = $assignment;
            }

            $now = $this->clock->now();
            foreach (array_diff_key($target, $current) as $item) {
                $this->assertMayChange($item['role'], $item['scope'], $assignPermission);
                $scope = $item['scope'];
                $this->roles->assign(new MembershipRole($this->ids->generate(), $this->tenantContext->tenantId(), $membership, $item['role']->id(), $now, $scope?->type, null === $scope ? null : Uuid::fromString($scope->id)));
                $this->audit->record(AuditAction::RoleAssigned, ['roleId' => $item['role']->id()->toString(), 'roleName' => $item['role']->name(), 'scopeType' => $scope?->type, 'scopeId' => $scope?->id], 'Membership', $membership->toString());
            }
            foreach (array_diff_key($current, $target) as $assignment) {
                $role = $this->roles->get($assignment->roleId());
                $scope = self::scopeOf($assignment);
                $this->assertMayChange($role, $scope, $assignPermission);
                $assignment->recordRevoked($now);
                $this->roles->unassign($assignment);
                $this->audit->record(AuditAction::RoleRemoved, ['roleId' => $role->id()->toString(), 'roleName' => $role->name(), 'scopeType' => $scope?->type, 'scopeId' => $scope?->id], 'Membership', $membership->toString());
            }

            $this->entityManager->flush();
            if ($this->roles->countActiveMembershipsWith(TenantPermissions::ROLE_MANAGE) < 1) {
                throw RoleProblem::lastRoleManager();
            }
        });
    }

    private function assertMayChange(Role $role, ?Scope $scope, string $assignPermission): void
    {
        if (!$scope instanceof Scope) {
            $held = [TenantPermissions::ROLE_MANAGE, ...$role->permissionNames()];
            foreach ($held as $permission) {
                if (!$this->registry->has($permission) || !$this->permissions->grant($permission)->everywhere) {
                    throw RoleProblem::delegationDenied();
                }
            }

            return;
        }

        if (!$this->covers($this->permissions->grant($assignPermission), $scope)) {
            throw RoleProblem::delegationDenied();
        }
        foreach ($role->permissionNames() as $permission) {
            if ($this->registry->has($permission) && $this->registry->get($permission)->scopable && !$this->covers($this->permissions->grant($permission), $scope)) {
                throw RoleProblem::delegationDenied();
            }
        }
    }

    private function covers(PermissionGrant $grant, Scope $target): bool
    {
        return $grant->everywhere || array_any($grant->scopes, fn (Scope $scope): bool => $this->hierarchy->contains($scope, $target));
    }

    private function isAdministrative(Role $role): bool
    {
        return array_any($role->permissionNames(), fn (string $permission): bool => $this->registry->has($permission) && $this->registry->get($permission)->administrative);
    }

    private function role(string $id): Role
    {
        try {
            return $this->roles->get(RoleId::fromString($id));
        } catch (ResourceNotFound|InvalidArgumentException) {
            throw RoleProblem::unknownRole();
        }
    }

    private static function scopeOf(MembershipRole $assignment): ?Scope
    {
        $type = $assignment->scopeType();
        $id = $assignment->scopeId();

        return null === $type || null === $id ? null : new Scope($type, $id);
    }
}
