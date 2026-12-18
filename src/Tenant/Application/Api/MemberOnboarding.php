<?php

declare(strict_types=1);

namespace App\Tenant\Application\Api;

use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Permission\PermissionRegistry;
use App\Shared\Application\Permission\RoleTemplate;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Tenant\Application\Roles\ManageRoles;
use App\Tenant\Application\Roles\RoleProblem;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\MembershipStatus;
use App\Tenant\Domain\Role\MembershipRole;
use App\Tenant\Domain\Role\Role;
use App\Tenant\Domain\Role\RoleId;
use App\Tenant\Domain\Role\RoleRepository;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;

/** How Organisation adds people to the current tenant (invitations, S03-B07/B08). */
final readonly class MemberOnboarding
{
    public function __construct(
        private MembershipRepository $memberships,
        private RoleRepository $roles,
        private ManageRoles $manageRoles,
        private PermissionRegistry $registry,
        private TenantContext $tenantContext,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * Checked when an invitation is created: the roles exist, the current
     * member holds every permission in them (delegation), and administrative
     * permissions go only to accounts with an e-mail address (module spec §5.2).
     *
     * @param list<string> $roleIds
     *
     * @throws RoleProblem
     */
    public function assertGrantable(array $roleIds, bool $hasEmail): void
    {
        $ids = [];
        foreach ($roleIds as $roleId) {
            $role = $this->role($roleId);
            if (!$hasEmail && array_any($role->permissionNames(), fn (string $permission): bool => $this->registry->has($permission) && $this->registry->get($permission)->administrative)) {
                throw RoleProblem::emailRequired();
            }
            $ids[] = $role->id();
        }
        $this->manageRoles->assertCanGrant($ids);
    }

    /** Whether the account is an active or deactivated member of the current tenant already. */
    public function isMember(UserId $user): bool
    {
        $membership = $this->memberships->findForUser($user);

        return $membership instanceof Membership && MembershipStatus::Removed !== $membership->status();
    }

    /**
     * Adds the account as an active member with the given roles (Employee when
     * none). The roles were checked when the invitation was created.
     *
     * @param list<string> $roleIds
     *
     * @throws RoleProblem when the account is a member already
     */
    public function join(UserId $user, array $roleIds): MembershipId
    {
        if ($this->isMember($user)) {
            throw RoleProblem::alreadyMember();
        }

        $now = $this->clock->now();
        $tenant = $this->tenantContext->tenantId();
        $membership = new Membership(MembershipId::fromUuid($this->ids->generate()), $tenant, $user, $now);
        $membership->activate($now);
        $this->memberships->add($membership);

        $roles = [] === $roleIds ? [$this->roles->findByTemplate(RoleTemplate::Employee->value) ?? throw new InvalidArgumentException('The employee template role is missing.')] : array_map($this->role(...), $roleIds);
        foreach ($roles as $role) {
            $this->roles->assign(new MembershipRole($this->ids->generate(), $tenant, $membership->id(), $role->id(), $now));
            $this->audit->record(AuditAction::RoleAssigned, ['roleId' => $role->id()->toString(), 'roleName' => $role->name()], 'Membership', $membership->id()->toString());
        }

        return $membership->id();
    }

    private function role(string $id): Role
    {
        try {
            return $this->roles->get(RoleId::fromString($id));
        } catch (ResourceNotFound|InvalidArgumentException) {
            throw RoleProblem::unknownRole();
        }
    }
}
