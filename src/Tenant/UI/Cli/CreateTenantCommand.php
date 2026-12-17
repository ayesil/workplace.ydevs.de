<?php

declare(strict_types=1);

namespace App\Tenant\UI\Cli;

use App\Tenant\Application\CreateTenant\CreateTenant;
use App\Tenant\Application\CreateTenant\CreateTenantHandler;
use App\Tenant\Application\CreateTenant\TenantSlugTaken;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:tenant:create', description: 'Create a tenant with its first owner (controlled setup path).')]
final readonly class CreateTenantCommand
{
    public function __construct(private CreateTenantHandler $handler)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Company name, e.g. "Muster Maschinenbau GmbH"')]
        string $name,
        #[Option(description: 'URL key, 3-40 lowercase letters, digits or hyphens')]
        string $slug = '',
        #[Option(description: 'E-mail address of the first owner')]
        string $owner = '',
        #[Option(description: 'Display name of the first owner')]
        string $ownerName = '',
    ): int {
        if ('' === $slug || '' === $owner) {
            $io->error('--slug and --owner are required.');

            return Command::INVALID;
        }

        try {
            $created = ($this->handler)(new CreateTenant($name, $slug, $owner, '' === $ownerName ? $owner : $ownerName));
        } catch (TenantSlugTaken|InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->success(\sprintf('Tenant "%s" created (id %s). Owner membership %s is active.', $slug, $created->tenantId, $created->ownerMembershipId));

        return Command::SUCCESS;
    }
}
