<?php

declare(strict_types=1);

namespace App\Identity\Application\Session;

use App\Identity\Application\Api\SessionPolicy;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Shared\Application\Tenancy\TenantContext;
use Psr\Clock\ClockInterface;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/**
 * Deletes session records 30 days after they ended (S01-S09, S01-B36).
 * Sessions nobody ended explicitly count as ended at the latest possible
 * absolute timeout.
 */
#[AsPeriodicTask(frequency: '1 day', schedule: 'default')]
final readonly class PurgeUserSessionsTask
{
    public const string RETENTION = '-30 days';

    public function __construct(
        private UserSessionRepository $sessions,
        private TenantContext $tenantContext,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(): void
    {
        $endedBefore = $this->clock->now()->modify(self::RETENTION);
        $lastSeenBefore = $endedBefore->modify(\sprintf('-%d minutes', SessionPolicy::MAX_MINUTES));

        $this->tenantContext->runAsPlatform('Daily purge of expired sign-in sessions', fn (): int => $this->sessions->purge($endedBefore, $lastSeenBefore));
    }
}
