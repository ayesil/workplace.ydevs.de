<?php

declare(strict_types=1);

namespace App\Identity\Application\Session;

use App\Identity\Application\Api\SecurityPolicyProvider;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Domain\Session\SessionEndReason;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionId;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use Psr\Clock\ClockInterface;

/**
 * A member's own sessions in the current tenant (S01-B16). Runs inside the
 * request's tenant context, so sessions of other tenants are not visible.
 */
final readonly class MySessions
{
    public function __construct(
        private UserSessionRepository $sessions,
        private SecurityPolicyProvider $policies,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * Sessions that are still valid. Expired ones are not listed, even if no
     * request has ended them yet.
     *
     * @return list<UserSession>
     */
    public function list(SessionPrincipal $principal): array
    {
        $policy = $this->policies->forTenant($principal->tenantId)->session;
        $now = $this->clock->now();

        return array_values(array_filter(
            $this->sessions->openForUser($principal->userId),
            static fn (UserSession $session): bool => !$session->expiryAt($now, $policy->idleSeconds(), $policy->absoluteSeconds()) instanceof SessionEndReason,
        ));
    }

    /**
     * @throws ResourceNotFound when the session is not one of the member's own
     */
    public function revoke(SessionPrincipal $principal, UserSessionId $id): void
    {
        $this->transactions->run(function () use ($principal, $id): void {
            $session = $this->sessions->find($id);
            if (!$session instanceof UserSession || !$session->userId()->equals($principal->userId) || $session->isEnded()) {
                throw ResourceNotFound::of('UserSession');
            }

            $session->end(SessionEndReason::Revoked, $this->clock->now());
            $this->audit->record(AuditAction::SessionRevoked, ['count' => 1, 'scope' => 'one'], 'UserSession', $id->toString());
        });
    }

    /** Ends every open session of the member except the current one. */
    public function revokeOthers(SessionPrincipal $principal): int
    {
        return $this->transactions->run(function () use ($principal): int {
            $now = $this->clock->now();
            $count = 0;
            foreach ($this->sessions->openForUser($principal->userId) as $session) {
                if (!$session->id()->equals($principal->sessionId)) {
                    $session->end(SessionEndReason::Revoked, $now);
                    ++$count;
                }
            }

            $this->audit->record(AuditAction::SessionRevoked, ['count' => $count, 'scope' => 'others']);

            return $count;
        });
    }
}
