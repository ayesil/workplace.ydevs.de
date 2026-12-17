<?php

declare(strict_types=1);

namespace App\Tenant\Application\Members;

use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\Role\MembershipRole;
use App\Tenant\Domain\Role\RoleRepository;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;

/**
 * Adds an active member with a template role, or returns the existing
 * membership (idempotent). Used by the demo seed until invitations exist
 * (Step 03). The caller runs inside a transaction.
 */
final readonly class AddMember
{
    public function __construct(
        private MembershipRepository $memberships,
        private RoleRepository $roles,
        private TenantContext $tenantContext,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(TenantId $tenant, UserId $user, string $template): MembershipId
    {
        return $this->tenantContext->runAsTenant($tenant, function () use ($tenant, $user, $template): MembershipId {
            $now = $this->clock->now();
            $membership = $this->memberships->findForUser($user);
            if (!$membership instanceof Membership) {
                $membership = new Membership(MembershipId::fromUuid($this->ids->generate()), $tenant, $user, $now);
                $membership->activate($now);
                $this->memberships->add($membership);
            }

            $role = $this->roles->findByTemplate($template) ?? throw new InvalidArgumentException(\sprintf('Template role "%s" is missing.', $template));
            if (!array_any($this->roles->assignmentsOf($membership->id()), static fn (MembershipRole $assignment): bool => $assignment->roleId()->equals($role->id()))) {
                $this->roles->assign(new MembershipRole($this->ids->generate(), $tenant, $membership->id(), $role->id(), $now));
            }

            return $membership->id();
        });
    }
}
