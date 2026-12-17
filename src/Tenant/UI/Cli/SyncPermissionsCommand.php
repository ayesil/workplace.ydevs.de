<?php

declare(strict_types=1);

namespace App\Tenant\UI\Cli;

use App\Shared\Application\Permission\PermissionRegistry;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Tenant\Application\Roles\TemplateRoles;
use App\Tenant\Domain\Role\PermissionRecord;
use App\Tenant\Domain\Role\RoleRepository;
use App\Tenant\Domain\TenantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Writes the code registry to the `permission` table, removes permissions
 * that no module registers any more from every role, and gives every tenant
 * its template roles (S01-B24). Idempotent; runs on every deploy.
 */
#[AsCommand(name: 'app:permissions:sync', description: 'Sync registered permissions and template roles.')]
final readonly class SyncPermissionsCommand
{
    public function __construct(
        private PermissionRegistry $registry,
        private TenantRepository $tenants,
        private RoleRepository $roles,
        private TemplateRoles $templateRoles,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $removed = $this->transactions->run(function (): array {
            $now = $this->clock->now();
            $repository = $this->entityManager->getRepository(PermissionRecord::class);
            $removed = [];
            foreach ($repository->findAll() as $record) {
                if (!$this->registry->has($record->name())) {
                    $removed[] = $record->name();
                    $this->entityManager->remove($record);
                }
            }

            foreach ($this->registry->all() as $definition) {
                $record = $repository->find($definition->name);
                if ($record instanceof PermissionRecord) {
                    $record->update($definition->description, $definition->administrative, $now);
                } else {
                    $this->entityManager->persist(new PermissionRecord($definition->name, $definition->description, $definition->administrative, $now));
                }
            }

            if ([] !== $removed) {
                $this->tenantContext->runAsPlatform('Permission sync: remove unregistered permissions from all roles', function () use ($removed): void {
                    foreach ($removed as $name) {
                        $this->roles->deletePermissionEverywhere($name);
                    }
                });
            }

            return $removed;
        });

        foreach ($this->tenants->all() as $tenant) {
            $this->tenantContext->runAsTenant($tenant->id(), fn (): mixed => $this->transactions->run(fn (): array => $this->templateRoles->ensure($tenant->id())));
            $this->entityManager->clear();
        }

        $io->success(\sprintf('%d permissions registered, %d removed, template roles checked in %d tenants.', \count($this->registry->all()), \count($removed), \count($this->tenants->all())));

        return Command::SUCCESS;
    }
}
