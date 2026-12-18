<?php

declare(strict_types=1);

namespace App\Shared\Application\Privacy;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;

/**
 * The person of a data subject request or anonymisation (S03-B16–B19): one
 * membership in one tenant. Exporters and erasers run in that tenant's context.
 */
final readonly class DataSubject
{
    public function __construct(
        public TenantId $tenant,
        public MembershipId $membership,
        public UserId $user,
        /** The account's e-mail address, to find invitations sent to it. */
        public ?string $email,
        /** True when the account has no other membership; erasure then deletes the account. */
        public bool $lastMembership,
    ) {
    }
}
