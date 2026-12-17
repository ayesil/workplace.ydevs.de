<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure;

use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\PlatformAccessRecorder;
use App\Shared\Domain\Tenancy\TenantId;
use Closure;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;

/**
 * Every `TenantContext::runAsPlatform()` leaves an entry in the platform
 * audit chain with its reason (S01-B02, ADR-0005), and a line in the
 * security log.
 */
#[AsAlias(PlatformAccessRecorder::class)]
final readonly class AuditPlatformAccessRecorder implements PlatformAccessRecorder
{
    /**
     * @param Closure(): AuditLog $audit resolved on first use: the audit log
     *                                   needs the TenantContext, which needs this recorder
     */
    public function __construct(
        #[AutowireServiceClosure(AuditLog::class)]
        private Closure $audit,
        #[Autowire(service: 'monolog.logger.security')]
        private LoggerInterface $logger,
    ) {
    }

    public function record(string $reason, ?TenantId $tenant): void
    {
        $this->logger->info('Platform access bypasses tenant isolation.', ['reason_text' => $reason, 'tenant_id' => $tenant?->toString()]);
        ($this->audit)()->record(AuditAction::PlatformAccess, ['reason' => mb_substr($reason, 0, 200), 'tenantId' => $tenant?->toString()], chain: AuditLog::PLATFORM);
    }
}
