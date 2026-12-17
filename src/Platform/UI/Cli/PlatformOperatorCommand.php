<?php

declare(strict_types=1);

namespace App\Platform\UI\Cli;

use App\Identity\Application\Api\PlatformOperators;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Marks the product owner's account as platform operator (decision 2026-12-16: nobody else). */
#[AsCommand(name: 'app:platform:operator', description: 'Grant or revoke the platform operator flag of an account.')]
final readonly class PlatformOperatorCommand
{
    public function __construct(private PlatformOperators $operators)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'E-mail address of the account')]
        string $email = '',
        #[Option(description: 'Revoke instead of grant')]
        bool $revoke = false,
    ): int {
        try {
            $this->operators->setOperator($email, !$revoke);
        } catch (InvalidArgumentException $invalidArgumentException) {
            $io->error($invalidArgumentException->getMessage());

            return Command::INVALID;
        }

        $io->success($revoke ? 'Platform operator flag revoked.' : 'Platform operator flag granted.');

        return Command::SUCCESS;
    }
}
