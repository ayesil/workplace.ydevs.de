<?php

declare(strict_types=1);

namespace App\Identity\Application\Session;

use App\Identity\Application\Api\ActiveMembership;
use App\Identity\Application\Api\MembershipGate;
use App\Identity\Application\Api\MfaRequirement;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Domain\Mfa\MfaTotpRepository;
use App\Identity\Domain\Session\SessionEndReason;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionId;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditActor;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Tenancy\TenantId;
use Psr\Clock\ClockInterface;

/**
 * `POST /api/v1/me/active-membership` (S01-B23): ends the session in the
 * current tenant and opens one in the target tenant. A tenant without an
 * active membership of the account answers 404.
 */
final readonly class SwitchTenant
{
    public function __construct(
        private MembershipGate $memberships,
        private MfaRequirement $mfaRequirement,
        private MfaTotpRepository $totps,
        private UserSessionRepository $sessions,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private AuditLog $audit,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws ResourceNotFound
     */
    public function __invoke(SessionPrincipal $current, TenantId $target): SessionPrincipal
    {
        if ($current->tenantId->equals($target)) {
            return $current;
        }

        $membership = $this->memberships->activeMembershipIn($current->userId, $target) ?? throw ResourceNotFound::of('Membership');
        $now = $this->clock->now();

        return $this->transactions->run(function () use ($current, $membership, $now): SessionPrincipal {
            $session = $this->tenantContext->runAsTenant($current->tenantId, function () use ($current, $now): UserSession {
                $session = $this->sessions->find($current->sessionId) ?? throw ResourceNotFound::of('UserSession');
                $session->end(SessionEndReason::TenantSwitched, $now);

                return $session;
            });

            return $this->tenantContext->runAsTenant($membership->tenantId, function () use ($current, $membership, $session, $now): SessionPrincipal {
                $next = $session->continueIn(UserSessionId::fromUuid($this->ids->generate()), $membership->tenantId, $membership->membershipId, $now);
                $this->sessions->add($next);
                $this->audit->record(AuditAction::TenantSwitched, ['fromTenantId' => $current->tenantId->toString()], 'Membership', $membership->membershipId->toString(), $membership->tenantId, AuditActor::member($current->userId, $membership->membershipId));

                return new SessionPrincipal($next->id(), $current->userId, $membership->membershipId, $membership->tenantId, false, $this->enrolmentRequired($current, $membership));
            });
        });
    }

    private function enrolmentRequired(SessionPrincipal $current, ActiveMembership $membership): bool
    {
        $hasMfa = true === $this->totps->findForUser($current->userId)?->isConfirmed();

        return !$hasMfa && $this->mfaRequirement->isRequired($membership->membershipId, $membership->tenantId);
    }
}
