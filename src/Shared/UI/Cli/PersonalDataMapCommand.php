<?php

declare(strict_types=1);

namespace App\Shared\UI\Cli;

use App\Shared\Application\Privacy\PersonalDataField;
use App\Shared\Application\Privacy\PersonalDataRegistry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:personal-data:map', description: 'List every field tagged with #[PersonalData].')]
final readonly class PersonalDataMapCommand
{
    public function __construct(private PersonalDataRegistry $registry)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Output format: table or json')]
        string $format = 'table',
    ): int {
        $fields = $this->registry->fields();

        if ('json' === $format) {
            $io->writeln(json_encode(array_map(static fn (PersonalDataField $field): array => $field->toArray(), $fields), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR));

            return Command::SUCCESS;
        }

        $io->table(['Entity', 'Field', 'Category', 'Retention', 'Tenant-owned'], array_map(
            static fn (PersonalDataField $field): array => [$field->entity, $field->field, $field->category->value, $field->retention, $field->tenantOwned ? 'yes' : 'no'],
            $fields,
        ));

        return Command::SUCCESS;
    }
}
