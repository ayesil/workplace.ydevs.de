<?php

declare(strict_types=1);

namespace App\Identity\Application\Password;

use App\Identity\Domain\Password\PasswordResetTokenRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/** Deletes expired reset links (S01-B36, S01-S09). */
#[AsPeriodicTask(frequency: '1 day', schedule: 'default')]
final readonly class PurgePasswordResetTokensTask
{
    public function __construct(
        private PasswordResetTokenRepository $tokens,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(): void
    {
        $this->tokens->purgeExpiredBefore($this->clock->now());
    }
}
