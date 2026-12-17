<?php

declare(strict_types=1);

namespace App\Platform\Application;

use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/**
 * Access stops at the expiry time anyway (checked on every request); this
 * task records the end in the audit chains.
 */
#[AsPeriodicTask(frequency: '1 minute', schedule: 'default')]
final readonly class EndExpiredBreakGlassTask
{
    public function __construct(private BreakGlass $breakGlass)
    {
    }

    public function __invoke(): void
    {
        $this->breakGlass->endExpired();
    }
}
