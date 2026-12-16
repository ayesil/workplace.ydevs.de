<?php

declare(strict_types=1);

namespace App\Shared\UI\Cli;

use App\Shared\Infrastructure\Outbox\OutboxRelay;
use LogicException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Lock\LockFactory;

/**
 * Entry point for the minute cron on shared hosting (ADR-0002): relays pending
 * outbox events, then runs due scheduler tasks and consumes queued messages
 * within a time box. A lock prevents overlapping ticks.
 */
#[AsCommand(name: 'app:cron:tick', description: 'Run due scheduled tasks and consume queued messages (time-boxed).')]
final readonly class CronTickCommand
{
    public const array TRANSPORTS = ['scheduler_default', 'async'];

    public const int RELAY_BATCH = 200;

    public function __construct(
        private LockFactory $locks,
        private OutboxRelay $outbox,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        OutputInterface $output,
        Command $command,
        #[Option(description: 'Maximum runtime in seconds')]
        int $timeLimit = 50,
        #[Option(description: 'Memory limit, e.g. 128M')]
        string $memoryLimit = '128M',
    ): int {
        $lock = $this->locks->createLock('app-cron-tick', ttl: $timeLimit + 30);
        if (!$lock->acquire()) {
            $io->note('Another tick is still running.');

            return Command::SUCCESS;
        }

        try {
            $this->outbox->relay(self::RELAY_BATCH);

            $application = $command->getApplication() ?? throw new LogicException('The command needs an application.');

            return $application->find('messenger:consume')->run(new ArrayInput([
                'receivers' => self::TRANSPORTS,
                '--time-limit' => (string) $timeLimit,
                '--memory-limit' => $memoryLimit,
                '--sleep' => '1',
            ]), $output);
        } finally {
            $lock->release();
        }
    }
}
