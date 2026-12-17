<?php

declare(strict_types=1);

namespace App\Identity\Application\Password;

use App\Identity\Application\Api\MembershipGate;
use App\Identity\Application\Api\SecurityPolicyProvider;
use App\Shared\Domain\Id\UserId;

/** The breached-password check runs unless every tenant of the account switched it off (S01-B18). */
final readonly class BreachCheckRequirement
{
    public function __construct(
        private MembershipGate $memberships,
        private SecurityPolicyProvider $policies,
    ) {
    }

    public function isRequiredFor(UserId $user): bool
    {
        $tenants = $this->memberships->activeTenants($user);
        if ([] === $tenants) {
            return true;
        }

        return array_any($tenants, fn ($tenant): bool => $this->policies->forTenant($tenant)->breachedPasswordCheck);
    }
}
