<?php

declare(strict_types=1);

namespace App\Audit\UI\Cli;

use App\Audit\Application\AuditChainVerifier;
use App\Shared\Application\Audit\AuditLog;
use App\Tenant\Domain\Tenant;
use App\Tenant\Domain\TenantRepository;
use App\Tenant\Domain\TenantSlug;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Uid\Uuid;

#[AsCommand(name: 'app:audit:verify', description: 'Recompute the audit hash chains and report the first broken entry.')]
final readonly class VerifyAuditCommand
{
    public function __construct(
        private AuditChainVerifier $verifier,
        private TenantRepository $tenants,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Tenant ID or slug; "platform" for the platform chain; empty for all chains')]
        string $tenant = '',
    ): int {
        try {
            $results = $this->verifier->verify($this->chain($tenant));
        } catch (InvalidArgumentException $invalidArgumentException) {
            $io->error($invalidArgumentException->getMessage());

            return Command::INVALID;
        }

        $failed = 0;
        $rows = [];
        foreach ($results as $result) {
            $rows[] = [$result['chain'], $result['entries'], null === $result['brokenAt'] ? 'ok' : \sprintf('BROKEN at sequence %d: %s', $result['brokenAt'], $result['problem'])];
            $failed += null === $result['brokenAt'] ? 0 : 1;
        }

        $io->table(['Chain', 'Entries checked', 'Result'], $rows);
        if ($failed > 0) {
            $io->error(\sprintf('%d audit chain(s) are broken.', $failed));

            return Command::FAILURE;
        }

        $io->success(\sprintf('%d audit chain(s) verified.', \count($results)));

        return Command::SUCCESS;
    }

    private function chain(string $option): ?string
    {
        $option = trim($option);
        if ('' === $option) {
            return null;
        }

        if (AuditLog::PLATFORM === $option) {
            return AuditLog::PLATFORM;
        }

        if (Uuid::isValid($option)) {
            return Uuid::fromString($option)->toRfc4122();
        }

        $tenant = $this->tenants->findBySlug(TenantSlug::fromString($option));
        if (!$tenant instanceof Tenant) {
            throw new InvalidArgumentException('Unknown tenant.');
        }

        return $tenant->id()->toString();
    }
}
