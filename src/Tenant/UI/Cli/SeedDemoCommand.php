<?php

declare(strict_types=1);

namespace App\Tenant\UI\Cli;

use App\Identity\Application\Api\IdentityFacade;
use App\Shared\Application\Permission\RoleTemplate;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Application\Api\TenantDirectory;
use App\Tenant\Application\CreateTenant\CreateTenant;
use App\Tenant\Application\CreateTenant\CreateTenantHandler;
use App\Tenant\Application\Members\AddMember;
use App\Tenant\Application\Roles\TemplateRoles;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * Demo tenant "Muster Maschinenbau GmbH" with one synthetic user per role
 * template (S01-O03). Idempotent. Registered in dev and test only, so it
 * cannot run in production.
 */
#[When(env: 'dev')]
#[When(env: 'test')]
#[AsCommand(name: 'app:demo:seed', description: 'Create or complete the demo tenant with one user per role template.')]
final readonly class SeedDemoCommand
{
    public const string SLUG = 'muster-maschinenbau';

    public const array USERS = [
        'owner' => ['Erika Musterfrau', 'owner@example.test'],
        'admin' => ['Max Mustermann', 'admin@example.test'],
        'employee' => ['Mehmet Beispiel', 'mitarbeiter@example.test'],
        'auditor' => ['Petra Prüferin', 'pruefung@example.test'],
        'hr' => ['Hanna Personal', 'personal@example.test'],
    ];

    public function __construct(
        private TenantDirectory $tenants,
        private CreateTenantHandler $createTenant,
        private AddMember $addMember,
        private IdentityFacade $identity,
        private TransactionRunner $transactions,
        private TemplateRoles $templateRoles,
        private TenantContext $tenantContext,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Password for new demo accounts (existing passwords stay)')]
        string $password = 'Demo-Passwort-2026',
    ): int {
        $tenant = $this->tenants->activeTenantId(self::SLUG) ?? $this->create();
        // A demo tenant from an earlier step gets the template roles added since then.
        $this->tenantContext->runAsTenant($tenant, fn (): array => $this->transactions->run(fn (): array => $this->templateRoles->ensure($tenant)));
        $rows = [];
        foreach (RoleTemplate::cases() as $template) {
            [$name, $email] = self::USERS[$template->value];
            $passwordSet = $this->transactions->run(function () use ($tenant, $template, $name, $email, $password): bool {
                $user = $this->identity->findOrCreateAccount($email, $name, 'de-DE');
                ($this->addMember)($tenant, $user, $template->value);

                return $this->identity->setInitialPassword($user, $password);
            });
            $rows[] = [$template->value, $email, $passwordSet ? 'set' : 'unchanged'];
        }

        $io->table(['Role template', 'E-mail', 'Password'], $rows);
        $io->success(\sprintf('Demo tenant "%s" is ready. Sign in at /login.', self::SLUG));

        return Command::SUCCESS;
    }

    private function create(): TenantId
    {
        [$name, $email] = self::USERS['owner'];

        return ($this->createTenant)(new CreateTenant('Muster Maschinenbau GmbH', self::SLUG, $email, $name))->tenantId;
    }
}
