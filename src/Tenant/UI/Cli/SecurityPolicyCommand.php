<?php

declare(strict_types=1);

namespace App\Tenant\UI\Cli;

use App\Identity\Application\Api\SecurityPolicy;
use App\Identity\Application\Api\SessionPolicy;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Tenant\Application\Console\TenantCommandScope;
use App\Tenant\Application\Settings\TenantSecurityPolicy;
use App\Tenant\Domain\Tenant;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Shows or changes a tenant's security policy until the settings screen
 * exists (`GET/PATCH /api/v1/tenant/settings` needs permissions, S01-B24).
 */
#[AsCommand(name: 'app:tenant:security-policy', description: 'Show or change the security policy of one tenant.')]
final readonly class SecurityPolicyCommand
{
    public function __construct(
        private TenantCommandScope $scope,
        private TenantSecurityPolicy $policies,
        private TransactionRunner $transactions,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Tenant ID or slug (required)')]
        string $tenant = '',
        #[Option(description: 'Idle timeout in minutes (15–1440)')]
        ?int $idle = null,
        #[Option(description: 'Absolute timeout in minutes (15–1440)')]
        ?int $absolute = null,
        #[Option(description: 'Breached-password check: on or off')]
        ?string $breachCheck = null,
        #[Option(description: 'MFA required for administrators: on or off')]
        ?string $mfaForAdmins = null,
    ): int {
        try {
            $policy = $this->scope->run($tenant, function (Tenant $current) use ($idle, $absolute, $breachCheck, $mfaForAdmins): SecurityPolicy {
                $policy = $this->policies->forTenant($current->id());
                if (null === $idle && null === $absolute && null === $breachCheck && null === $mfaForAdmins) {
                    return $policy;
                }

                $changed = new SecurityPolicy(
                    new SessionPolicy($idle ?? $policy->session->idleMinutes, $absolute ?? $policy->session->absoluteMinutes),
                    $this->flag($breachCheck, $policy->breachedPasswordCheck),
                    $this->flag($mfaForAdmins, $policy->mfaRequiredForAdmins),
                );
                $this->transactions->run(fn () => $this->policies->save($current->id(), $changed));

                return $changed;
            });
        } catch (InvalidArgumentException $invalidArgumentException) {
            $io->error($invalidArgumentException->getMessage());

            return Command::INVALID;
        }

        $io->definitionList(
            ['Idle timeout' => $policy->session->idleMinutes.' min'],
            ['Absolute timeout' => $policy->session->absoluteMinutes.' min'],
            ['Breached-password check' => $policy->breachedPasswordCheck ? 'on' : 'off'],
            ['MFA for administrators' => $policy->mfaRequiredForAdmins ? 'on' : 'off'],
        );

        return Command::SUCCESS;
    }

    private function flag(?string $value, bool $current): bool
    {
        return match ($value) {
            null => $current,
            'on' => true,
            'off' => false,
            default => throw new InvalidArgumentException('Use "on" or "off".'),
        };
    }
}
