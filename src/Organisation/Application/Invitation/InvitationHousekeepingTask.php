<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use App\Organisation\Domain\Invitation\InvitationRepository;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use Psr\Clock\ClockInterface;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/**
 * Marks invitations past their expiry as expired and removes the personal
 * data of invitations closed more than 30 days ago (module spec §9). Chunked:
 * at most 500 rows per run.
 */
#[AsPeriodicTask(frequency: '1 hour', schedule: 'default')]
final readonly class InvitationHousekeepingTask
{
    public const int CHUNK = 500;

    public function __construct(
        private InvitationRepository $invitations,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return array{expired: int, forgotten: int}
     */
    public function __invoke(): array
    {
        $now = $this->clock->now();

        return $this->tenantContext->runAsPlatform('Invitations: mark expired ones and remove old personal data', fn (): array => $this->transactions->run(function () use ($now): array {
            $expired = $this->invitations->expiredPending($now, self::CHUNK);
            foreach ($expired as $invitation) {
                $invitation->expire($now);
                $this->invitations->removeTokens($invitation);
            }
            $old = $this->invitations->closedBefore($now->modify('-30 days'), self::CHUNK);
            foreach ($old as $invitation) {
                $invitation->forgetPersonalData();
            }

            return ['expired' => \count($expired), 'forgotten' => \count($old)];
        }));
    }
}
