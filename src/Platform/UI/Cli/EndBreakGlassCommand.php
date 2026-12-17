<?php

declare(strict_types=1);

namespace App\Platform\UI\Cli;

use App\Platform\Application\BreakGlass;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Uid\Uuid;

#[AsCommand(name: 'app:platform:break-glass:end', description: 'End a break-glass grant before it expires.')]
final readonly class EndBreakGlassCommand
{
    public function __construct(private BreakGlass $breakGlass)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Argument(description: 'Grant ID')] string $grant): int
    {
        if (!Uuid::isValid($grant) || !$this->breakGlass->end(Uuid::fromString($grant), 'ended')) {
            $io->error('No active grant with this ID.');

            return Command::FAILURE;
        }

        $io->success('Break-glass access ended.');

        return Command::SUCCESS;
    }
}
