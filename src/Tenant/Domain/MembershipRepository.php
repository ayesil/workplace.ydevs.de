<?php

declare(strict_types=1);

namespace App\Tenant\Domain;

use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;

/**
 * Works inside the current tenant only (the tenant filter applies).
 */
interface MembershipRepository
{
    public function add(Membership $membership): void;

    /**
     * @throws ResourceNotFound
     */
    public function get(MembershipId $id): Membership;

    public function findForUser(UserId $user): ?Membership;

    /**
     * Suspended memberships of all tenants, suspended before $before, oldest
     * first, after the cursor (suspendedAt, membership ID).
     *
     * @param array{string, string}|null $after
     *
     * @return list<array{tenantId: string, membershipId: string, suspendedAt: string}>
     */
    public function suspendedBefore(DateTimeImmutable $before, ?array $after, int $limit): array;

    /** Memberships of $user in any tenant that are not removed, except $except. */
    public function countOtherMemberships(UserId $user, MembershipId $except): int;

    /**
     * Active memberships of $user, earliest joined first. Inside a tenant this
     * returns at most one; with platform access it covers every tenant.
     *
     * @return list<Membership>
     */
    public function activeForUser(UserId $user): array;

    /**
     * @return list<Membership>
     */
    public function all(): array;
}
