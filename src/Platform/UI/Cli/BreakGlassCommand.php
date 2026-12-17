<?php

declare(strict_types=1);

namespace App\Platform\UI\Cli;

use App\Platform\Application\BreakGlass;
use DateTimeZone;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Starts read-only support access to one tenant (runbook: break-glass).
 * The TOTP code is asked for without echo; `--code` exists for automation
 * and tests only.
 */
#[AsCommand(name: 'app:platform:break-glass', description: 'Start read-only break-glass access to a tenant (platform operator only).')]
final readonly class BreakGlassCommand
{
    public function __construct(private BreakGlass $breakGlass)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Tenant ID or slug')]
        string $tenant = '',
        #[Option(description: 'Why access is needed (at least 10 characters)')]
        string $reason = '',
        #[Option(description: 'Support ticket reference')]
        string $ticket = '',
        #[Option(description: 'Duration in minutes (1–60)')]
        int $minutes = 30,
        #[Option(description: 'E-mail address of the platform operator account')]
        string $operator = '',
        #[Option(description: 'Current TOTP code (asked for when empty)')]
        string $code = '',
    ): int {
        if ('' === $code) {
            $answer = $io->askHidden('TOTP code of the operator account');
            $code = \is_string($answer) ? $answer : '';
        }

        try {
            [$grant, $token] = $this->breakGlass->start($tenant, $operator, $code, $reason, $ticket, $minutes);
        } catch (InvalidArgumentException $invalidArgumentException) {
            $io->error($invalidArgumentException->getMessage());

            return Command::INVALID;
        }

        $io->success(\sprintf('Read-only access granted until %s UTC. The tenant owners are informed.', $grant->expiresAt()->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i')));
        $io->writeln('Grant: '.$grant->id()->toRfc4122());
        $io->writeln('Entry token (works once, keep it out of tickets and chats): '.$token);
        $io->writeln('Enter: POST /api/v1/auth/break-glass {"token": "<entry token>"}');

        return Command::SUCCESS;
    }
}
