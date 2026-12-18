<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Identity\Domain\Session\UserSessionId;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;

/** Who acts in the current request. */
final readonly class SessionPrincipal
{
    public function __construct(
        public UserSessionId $sessionId,
        public UserId $userId,
        public MembershipId $membershipId,
        public TenantId $tenantId,
        /** Password checked, MFA code not yet: the session may only verify the code or sign out. */
        public bool $mfaPending = false,
        /** The tenant requires MFA for this admin, who has none yet: the session may only enrol MFA or sign out (S01-B21). */
        public bool $mfaEnrolmentRequired = false,
        /** Signed in with a start password: the session may only set a new password or sign out (S03-B09). */
        public bool $passwordChangeRequired = false,
    ) {
    }
}
