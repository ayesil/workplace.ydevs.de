<?php

declare(strict_types=1);

namespace App\Shared\UI\Cli;

use App\Shared\Application\Problem\ProblemCatalogue;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Writes the problem slugs for the SPA (S02-B05); `--check` fails when the file is stale. */
#[AsCommand(name: 'app:problems:dump', description: 'Write frontend/src/lib/api/problems.json from the problem catalogue.')]
final readonly class DumpProblemsCommand
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/frontend/src/lib/api/problems.json')]
        private string $file,
    ) {
    }

    public function __invoke(
        OutputInterface $output,
        #[Option(description: 'Fail when the file differs instead of writing it')]
        bool $check = false,
    ): int {
        $slugs = ProblemCatalogue::SLUGS;
        sort($slugs);
        $json = json_encode($slugs, \JSON_THROW_ON_ERROR | \JSON_PRETTY_PRINT)."\n";

        if ($check) {
            if (!is_file($this->file) || file_get_contents($this->file) !== $json) {
                $output->writeln('problems.json is stale. Run: bin/console app:problems:dump');

                return Command::FAILURE;
            }

            return Command::SUCCESS;
        }

        file_put_contents($this->file, $json);
        $output->writeln(\sprintf('%d problem slugs written.', \count($slugs)));

        return Command::SUCCESS;
    }
}
