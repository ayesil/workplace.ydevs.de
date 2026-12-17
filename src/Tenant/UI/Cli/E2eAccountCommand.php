<?php

declare(strict_types=1);

namespace App\Tenant\UI\Cli;

use App\Identity\Application\Api\IdentityFacade;
use App\Identity\Application\Mfa\MfaCrypto;
use App\Identity\Domain\Mfa\Base32;
use App\Identity\Domain\Mfa\MfaTotp;
use App\Identity\Domain\Mfa\MfaTotpRepository;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\CreateTenant\CreateTenant;
use App\Tenant\Application\CreateTenant\CreateTenantHandler;
use App\Tenant\Application\Members\AddMember;
use DateTimeImmutable;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\Uid\Uuid;

/**
 * E2E fixture (S01-T08): a fresh tenant with an owner account, optionally a
 * second tenant of the same account and a confirmed TOTP authenticator.
 * Prints JSON. Registered in dev and test only.
 */
#[When(env: 'dev')]
#[When(env: 'test')]
#[AsCommand(name: 'app:e2e:account', description: 'Create a fresh E2E account (dev/test only).')]
final readonly class E2eAccountCommand
{
    public const string PASSWORD = 'E2E-Passwort-2026';

    public function __construct(
        private CreateTenantHandler $createTenant,
        private AddMember $addMember,
        private IdentityFacade $identity,
        private MfaTotpRepository $totps,
        private MfaCrypto $crypto,
        private TransactionRunner $transactions,
    ) {
    }

    public function __invoke(
        OutputInterface $output,
        #[Option(description: 'Enrol a confirmed TOTP authenticator')]
        bool $mfa = false,
        #[Option(description: 'Add a membership in a second tenant')]
        bool $secondTenant = false,
    ): int {
        $suffix = bin2hex(random_bytes(4));
        $email = 'e2e-'.$suffix.'@example.test';
        $slug = 'e2e-'.$suffix;
        $first = ($this->createTenant)(new CreateTenant('E2E Firma '.$suffix, $slug, $email, 'E2E Nutzer'));
        $result = ['email' => $email, 'password' => self::PASSWORD, 'tenantSlug' => $slug, 'tenantName' => 'E2E Firma '.$suffix, 'tenantId' => $first->tenantId->toString()];

        $this->transactions->run(fn (): bool => $this->identity->setInitialPassword($first->ownerId, self::PASSWORD));

        if ($secondTenant) {
            $second = ($this->createTenant)(new CreateTenant('E2E Zweitfirma '.$suffix, $slug.'-b', 'e2e-other-'.$suffix.'@example.test', 'Andere Person'));
            $this->transactions->run(fn (): MembershipId => ($this->addMember)($second->tenantId, $first->ownerId, 'employee'));
            $result += ['secondTenantSlug' => $slug.'-b', 'secondTenantName' => 'E2E Zweitfirma '.$suffix, 'secondTenantId' => $second->tenantId->toString()];
        }

        if ($mfa) {
            $secret = random_bytes(20);
            $this->transactions->run(function () use ($first, $secret): void {
                $totp = new MfaTotp(Uuid::v7(), $first->ownerId, $this->crypto->encryptSecret($secret, $first->ownerId), new DateTimeImmutable());
                $totp->confirm(0, new DateTimeImmutable());

                $this->totps->add($totp);
            });
            $result['totpSecret'] = Base32::encode($secret);
        }

        $output->writeln(json_encode($result, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES));

        return Command::SUCCESS;
    }
}
