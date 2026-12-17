<?php

declare(strict_types=1);

namespace App\Identity\Application\Session;

use App\Identity\Application\Api\MembershipGate;
use App\Identity\Application\Api\SecurityPolicyProvider;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Domain\Session\SessionEndReason;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Identity\Domain\UserStatus;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * Runs on every authenticated request (S01-B15). A session stays valid only
 * while it is not ended, within the tenant's idle and absolute timeouts, and
 * while the account and the membership are active.
 */
final readonly class SessionValidator
{
    public function __construct(
        private UserSessionRepository $sessions,
        private UserRepository $users,
        private MembershipGate $memberships,
        private SecurityPolicyProvider $policies,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
    ) {
    }

    public function isValid(SessionPrincipal $principal): bool
    {
        return $this->tenantContext->runAsTenant($principal->tenantId, fn (): bool => $this->transactions->run(function () use ($principal): bool {
            $session = $this->sessions->find($principal->sessionId);
            if (!$session instanceof UserSession || !$session->userId()->equals($principal->userId)) {
                return false;
            }

            $now = $this->clock->now();
            $reason = $this->endReason($session, $now);
            if ($reason instanceof SessionEndReason) {
                $session->end($reason, $now);

                return false;
            }

            $session->touch($now);

            return true;
        }));
    }

    private function endReason(UserSession $session, DateTimeImmutable $now): ?SessionEndReason
    {
        $policy = $this->policies->forTenant($session->tenantId())->session;
        $expired = $session->expiryAt($now, $policy->idleSeconds(), $policy->absoluteSeconds());
        if ($expired instanceof SessionEndReason) {
            return $expired;
        }

        $user = $this->users->find($session->userId());
        if (!$user instanceof User || UserStatus::Active !== $user->status() || !$this->memberships->isActive($session->membershipId(), $session->tenantId())) {
            return SessionEndReason::AccessLost;
        }

        return null;
    }
}
