<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Audit;

use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditActor;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Domain\Tenancy\TenantId;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

/** Test env only: writes entries from a separate process, so AuditLogTest can run writers in parallel. */
#[AsCommand(name: 'app:test:write-audit-entries')]
final readonly class WriteAuditEntriesCommand
{
    public function __construct(private AuditLog $audit)
    {
    }

    public function __invoke(#[Argument] string $chain, #[Argument] int $count): int
    {
        $tenant = TenantId::fromString($chain);
        for ($i = 0; $i < $count; ++$i) {
            $this->audit->record(AuditAction::EntitlementChanged, ['module' => 'probe', 'enabled' => 0 === $i % 2], chain: $tenant, actor: AuditActor::system());
        }

        return Command::SUCCESS;
    }
}
