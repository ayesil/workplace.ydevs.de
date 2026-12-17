<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;

/**
 * Tells Identity which memberships may sign in. The Tenant module implements
 * it, so Identity does not depend on Tenant (module-map: Tenant → Identity).
 */
interface MembershipGate
{
    /**
     * The active membership of $user in an active tenant. With $tenantSlug only
     * that tenant is considered; without it, the earliest joined membership.
     */
    public function activeMembership(UserId $user, ?string $tenantSlug): ?ActiveMembership;

    public function isActive(MembershipId $membership, TenantId $tenant): bool;

    /** The active membership of $user in the active tenant $tenant. */
    public function activeMembershipIn(UserId $user, TenantId $tenant): ?ActiveMembership;

    /**
     * Every active tenant in which $user has an active membership.
     *
     * @return list<TenantId>
     */
    public function activeTenants(UserId $user): array;
}
