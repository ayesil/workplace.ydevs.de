<?php

declare(strict_types=1);

namespace App\Identity\Application\Session;

use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Domain\Session\SessionEndReason;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use Psr\Clock\ClockInterface;

final readonly class EndSession
{
    public function __construct(
        private UserSessionRepository $sessions,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    public function __invoke(SessionPrincipal $principal, SessionEndReason $reason): void
    {
        $this->tenantContext->runAsTenant($principal->tenantId, fn () => $this->transactions->run(function () use ($principal, $reason): void {
            $session = $this->sessions->find($principal->sessionId);
            if ($session instanceof UserSession && $session->userId()->equals($principal->userId)) {
                $session->end($reason, $this->clock->now());
                $this->audit->record(AuditAction::Logout, subjectType: 'UserSession', subjectId: $session->id()->toString());
            }
        }));
    }
}
