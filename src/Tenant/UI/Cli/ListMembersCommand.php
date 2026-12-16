<?php

declare(strict_types=1);

namespace App\Tenant\UI\Cli;

use App\Tenant\Application\Console\TenantCommandScope;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\Tenant;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:tenant:members', description: 'List the memberships of one tenant.')]
final readonly class ListMembersCommand
{
    public function __construct(
        private TenantCommandScope $scope,
        private MembershipRepository $memberships,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Tenant ID or slug (required)')]
        string $tenant = '',
    ): int {
        try {
            $rows = $this->scope->run($tenant, fn (Tenant $current): array => array_map(
                static fn (Membership $membership): array => [$membership->id()->toString(), $membership->userId()->toString(), $membership->status()->value, $membership->joinedAt()?->format(\DATE_ATOM) ?? '-'],
                $this->memberships->all(),
            ));
        } catch (InvalidArgumentException $invalidArgumentException) {
            $io->error($invalidArgumentException->getMessage());

            return Command::INVALID;
        }

        $io->table(['Membership', 'User', 'Status', 'Joined'], $rows);

        return Command::SUCCESS;
    }
}
