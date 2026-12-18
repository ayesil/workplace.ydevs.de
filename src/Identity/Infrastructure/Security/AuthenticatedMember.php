<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Domain\Session\UserSessionId;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The security user stored in the PHP session. It holds IDs only; everything
 * else is loaded from the database when needed, so the session never contains
 * personal data or permissions that could become stale.
 */
final readonly class AuthenticatedMember implements UserInterface
{
    public function __construct(
        private string $sessionId,
        private string $userId,
        private string $membershipId,
        private string $tenantId,
        private bool $mfaPending = false,
        private bool $mfaEnrolmentRequired = false,
        private bool $passwordChangeRequired = false,
    ) {
    }

    public static function fromPrincipal(SessionPrincipal $principal): self
    {
        return new self($principal->sessionId->toString(), $principal->userId->toString(), $principal->membershipId->toString(), $principal->tenantId->toString(), $principal->mfaPending, $principal->mfaEnrolmentRequired, $principal->passwordChangeRequired);
    }

    public function principal(): SessionPrincipal
    {
        return new SessionPrincipal(
            UserSessionId::fromString($this->sessionId),
            UserId::fromString($this->userId),
            MembershipId::fromString($this->membershipId),
            TenantId::fromString($this->tenantId),
            $this->mfaPending,
            $this->mfaEnrolmentRequired,
            $this->passwordChangeRequired,
        );
    }

    public function isMfaPending(): bool
    {
        return $this->mfaPending;
    }

    public function isPasswordChangeRequired(): bool
    {
        return $this->passwordChangeRequired;
    }

    public function isMfaEnrolmentRequired(): bool
    {
        return $this->mfaEnrolmentRequired;
    }

    /**
     * A session waiting for its MFA code holds only ROLE_MFA_PENDING (verify
     * endpoint); an admin who must enrol MFA first holds only
     * ROLE_MFA_ENROLMENT (own MFA endpoints); a session with a start password
     * holds only ROLE_PASSWORD_CHANGE (own password). access_control allows
     * nothing else for them.
     */
    public function getRoles(): array
    {
        return match (true) {
            $this->mfaPending => ['ROLE_MFA_PENDING'],
            $this->passwordChangeRequired => ['ROLE_PASSWORD_CHANGE'],
            $this->mfaEnrolmentRequired => ['ROLE_MFA_ENROLMENT'],
            default => ['ROLE_MEMBER'],
        };
    }

    /**
     * @return non-empty-string
     */
    public function getUserIdentifier(): string
    {
        return '' === $this->sessionId ? '-' : $this->sessionId;
    }
}
