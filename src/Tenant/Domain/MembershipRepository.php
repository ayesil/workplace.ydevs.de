<?php

declare(strict_types=1);

namespace App\Tenant\Domain;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;

/**
 * Works inside the current tenant only (the tenant filter applies).
 */
interface MembershipRepository
{
    public function add(Membership $membership): void;

    public function get(MembershipId $id): Membership;

    public function findForUser(UserId $user): ?Membership;

    /**
     * @return list<Membership>
     */
    public function all(): array;
}
