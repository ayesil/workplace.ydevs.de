<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Outbox;

use Psr\Clock\ClockInterface;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/** Deletes relayed outbox rows older than seven days (S01-B36). */
#[AsPeriodicTask(frequency: '1 day', schedule: 'default')]
final readonly class PurgeRelayedOutboxTask
{
    public const string RETENTION = '-7 days';

    public function __construct(
        private OutboxRelay $relay,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(): void
    {
        $this->relay->purgeRelayedBefore($this->clock->now()->modify(self::RETENTION));
    }
}
