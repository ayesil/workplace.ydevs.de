<?php

declare(strict_types=1);

namespace App\Tenant\Application\Api;

use App\Shared\Application\Permission\RoleTemplate;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\MembershipStatus;
use App\Tenant\Domain\Role\Role;
use App\Tenant\Domain\Role\RoleRepository;
use App\Tenant\Domain\Tenant;
use App\Tenant\Domain\TenantRepository;
use App\Tenant\Domain\TenantSlug;
use DateTimeImmutable;
use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

/** What other modules may ask the Tenant module about tenants. */
final readonly class TenantDirectory
{
    public function __construct(
        private TenantRepository $tenants,
        private MembershipRepository $memberships,
        private RoleRepository $roles,
        private TenantContext $tenantContext,
    ) {
    }

    /** An active tenant by ID or slug, or null. */
    public function activeTenantId(string $idOrSlug): ?TenantId
    {
        $idOrSlug = trim($idOrSlug);
        try {
            $tenant = Uuid::isValid($idOrSlug) ? $this->tenants->find(TenantId::fromString($idOrSlug)) : $this->tenants->findBySlug(TenantSlug::fromString($idOrSlug));
        } catch (InvalidArgumentException) {
            return null;
        }

        return $tenant instanceof Tenant && $tenant->isActive() ? $tenant->id() : null;
    }

    /**
     * Members of the current tenant (not removed) with their roles, for member
     * lists in other modules. Three queries, independent of the member count.
     *
     * @return list<MemberSummary>
     */
    public function members(): array
    {
        $roleNames = [];
        foreach ($this->roles->all() as $role) {
            $roleNames[$role->id()->toString()] = $role->name();
        }
        $rolesOf = [];
        foreach ($this->roles->allAssignments() as $assignment) {
            $roleId = $assignment->roleId()->toString();
            $rolesOf[$assignment->membershipId()->toString()][$roleId] = $roleNames[$roleId] ?? '';
        }

        $result = [];
        foreach ($this->memberships->all() as $membership) {
            if (MembershipStatus::Removed === $membership->status()) {
                continue;
            }
            $result[] = new MemberSummary($membership->id(), $membership->userId(), $membership->status()->value, $membership->joinedAt(), $rolesOf[$membership->id()->toString()] ?? []);
        }

        return $result;
    }

    /** The account of an active membership of the current tenant, or null. */
    public function activeUserOf(MembershipId $membership): ?UserId
    {
        try {
            $found = $this->memberships->get($membership);
        } catch (ResourceNotFound) {
            return null;
        }

        return $found->isActive() ? $found->userId() : null;
    }

    /**
     * The account and status of a membership of the current tenant that is not removed (S03-B19).
     *
     * @return array{user: UserId, status: string, otherMemberships: int}|null
     */
    public function subjectOf(MembershipId $membership): ?array
    {
        try {
            $found = $this->memberships->get($membership);
        } catch (ResourceNotFound) {
            return null;
        }
        if (MembershipStatus::Removed === $found->status()) {
            return null;
        }

        return ['user' => $found->userId(), 'status' => $found->status()->value, 'otherMemberships' => $this->memberships->countOtherMemberships($found->userId(), $membership)];
    }

    /**
     * Deactivated memberships of all tenants, oldest first, for the
     * anonymisation job (S03-B16). Page with the last row as cursor.
     *
     * @param array{string, string}|null $after suspendedAt and membership ID of the last row
     *
     * @return list<array{tenantId: string, membershipId: string, suspendedAt: string}>
     */
    public function suspendedBefore(DateTimeImmutable $before, ?array $after, int $limit): array
    {
        return $this->memberships->suspendedBefore($before, $after, $limit);
    }

    /** Whether $membership belongs to the current tenant and is not removed. */
    public function isMember(MembershipId $membership): bool
    {
        try {
            return MembershipStatus::Removed !== $this->memberships->get($membership)->status();
        } catch (ResourceNotFound) {
            return false;
        }
    }

    public function slug(TenantId $tenant): ?string
    {
        return $this->tenants->find($tenant)?->slug()->value;
    }

    public function name(TenantId $tenant): ?string
    {
        return $this->tenants->find($tenant)?->name();
    }

    /**
     * Active memberships of $user in active tenants, for the tenant switcher.
     *
     * @return list<array{membershipId: string, tenantId: string, slug: string, name: string}>
     */
    public function activeMembershipsOf(UserId $user): array
    {
        $memberships = $this->tenantContext->runAsPlatform('Account: list the own active memberships', fn (): array => $this->memberships->activeForUser($user));
        $result = [];
        foreach ($memberships as $membership) {
            $tenant = $this->tenants->find($membership->tenantId());
            if ($tenant instanceof Tenant && $tenant->isActive()) {
                $result[] = ['membershipId' => $membership->id()->toString(), 'tenantId' => $tenant->id()->toString(), 'slug' => $tenant->slug()->value, 'name' => $tenant->name()];
            }
        }

        return $result;
    }

    /**
     * Accounts with an active membership and the owner role.
     *
     * @return list<UserId>
     */
    public function ownerAccounts(TenantId $tenant): array
    {
        return $this->tenantContext->runAsTenant($tenant, function (): array {
            $owner = $this->roles->findByTemplate(RoleTemplate::Owner->value);
            if (!$owner instanceof Role) {
                return [];
            }

            $accounts = [];
            foreach ($this->memberships->all() as $membership) {
                if (!$membership->isActive()) {
                    continue;
                }

                foreach ($this->roles->assignmentsOf($membership->id()) as $assignment) {
                    if ($assignment->roleId()->equals($owner->id())) {
                        $accounts[] = $membership->userId();
                    }
                }
            }

            return $accounts;
        });
    }
}
