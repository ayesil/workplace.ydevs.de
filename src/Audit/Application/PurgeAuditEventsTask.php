<?php

declare(strict_types=1);

namespace App\Audit\Application;

use App\Audit\Domain\AuditChainRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/** Audit retention: two years (decision 2026-12-16, legal review in Step 10). */
#[AsPeriodicTask(frequency: '1 day', schedule: 'default')]
final readonly class PurgeAuditEventsTask
{
    public const string RETENTION = '-2 years';

    public function __construct(
        private AuditChainRepository $store,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(): void
    {
        $this->store->purgeBefore($this->clock->now()->modify(self::RETENTION));
    }
}
