<?php

declare(strict_types=1);

namespace App\Identity\Application\Login;

use App\Identity\Application\Api\ActiveMembership;
use App\Identity\Application\Api\MembershipGate;
use App\Identity\Application\Api\MfaRequirement;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Domain\Mfa\MfaTotpRepository;
use App\Identity\Domain\Session\IpPrefix;
use App\Identity\Domain\Session\UserAgentFamily;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionId;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Identity\Domain\UserStatus;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\UserId;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Checks a sign-in and opens a server-side session (S01-B13, S01-S06).
 *
 * Every failure returns null, so unknown accounts, wrong passwords, inactive
 * memberships and suspended tenants look the same to the caller. Each attempt
 * does exactly one password hash operation, so the timing is comparable too.
 */
final readonly class LoginHandler
{
    /**
     * @param iterable<LoginIdentifierResolver> $resolvers
     */
    public function __construct(
        #[AutowireIterator(LoginIdentifierResolver::class)]
        private iterable $resolvers,
        private UserRepository $users,
        private UserSessionRepository $sessions,
        private MfaTotpRepository $totps,
        private MembershipGate $memberships,
        private MfaRequirement $mfaRequirement,
        private PasswordHasher $hasher,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(LoginAttempt $attempt): ?SessionPrincipal
    {
        $identifier = trim($attempt->identifier);
        $tenantSlug = null === $attempt->tenantSlug || '' === trim($attempt->tenantSlug) ? null : trim($attempt->tenantSlug);

        $user = $this->findUser($identifier, $tenantSlug);
        $hash = $user?->passwordHash();
        if (!$user instanceof User || null === $hash || UserStatus::Active !== $user->status()) {
            // Spend the same work as a real check (dummy hash, S01-S06).
            $this->hasher->hash($attempt->password);

            return null;
        }

        if (!$this->hasher->verify($hash, $attempt->password)) {
            return null;
        }

        $membership = $this->memberships->activeMembership($user->id(), $tenantSlug);
        if (!$membership instanceof ActiveMembership) {
            return null;
        }

        return $this->transactions->run(function () use ($user, $hash, $attempt, $membership): SessionPrincipal {
            if ($this->hasher->needsRehash($hash)) {
                $user->changePasswordHash($this->hasher->hash($attempt->password));
            }

            return $this->tenantContext->runAsTenant($membership->tenantId, function () use ($user, $attempt, $membership): SessionPrincipal {
                $session = new UserSession(
                    UserSessionId::fromUuid($this->ids->generate()),
                    $membership->tenantId,
                    $user->id(),
                    $membership->membershipId,
                    UserAgentFamily::fromHeader($attempt->userAgent),
                    IpPrefix::fromAddress($attempt->clientIp),
                    $this->clock->now(),
                );
                $this->sessions->add($session);

                $mfaPending = true === $this->totps->findForUser($user->id())?->isConfirmed();

                $enrolmentRequired = !$mfaPending && $this->mfaRequirement->isRequired($membership->membershipId, $membership->tenantId);

                return new SessionPrincipal($session->id(), $user->id(), $membership->membershipId, $membership->tenantId, $mfaPending, $enrolmentRequired);
            });
        });
    }

    private function findUser(string $identifier, ?string $tenantSlug): ?User
    {
        if ('' === $identifier) {
            return null;
        }

        foreach ($this->resolvers as $resolver) {
            $userId = $resolver->resolve($identifier, $tenantSlug);
            if ($userId instanceof UserId) {
                return $this->users->find($userId);
            }
        }

        return null;
    }
}
