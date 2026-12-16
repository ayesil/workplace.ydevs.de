<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Tenancy;

use App\Shared\Application\Tenancy\PlatformAccessRecorder;
use App\Shared\Domain\Tenancy\TenantId;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Writes platform access to the security log. Replaced by the audit-chain
 * implementation when the Audit module exists (S01-B29).
 */
#[AsAlias(PlatformAccessRecorder::class)]
final readonly class LoggingPlatformAccessRecorder implements PlatformAccessRecorder
{
    public function __construct(
        #[Autowire(service: 'monolog.logger.security')]
        private LoggerInterface $logger,
    ) {
    }

    public function record(string $reason, ?TenantId $tenant): void
    {
        $this->logger->warning('Platform access bypasses tenant isolation.', [
            'reason_text' => $reason,
            'tenant_id' => $tenant?->toString(),
        ]);
    }
}
