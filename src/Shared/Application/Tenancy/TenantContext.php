<?php

declare(strict_types=1);

namespace App\Shared\Application\Tenancy;

use App\Shared\Domain\Tenancy\TenantId;
use InvalidArgumentException;
use Symfony\Contracts\Service\ResetInterface;

/**
 * The tenant the current request, command or message acts for (ADR-0005).
 *
 * It is set from the authenticated membership or a message's TenantStamp, never
 * from client input. Once set, it cannot switch to another tenant until it is
 * reset (end of request or message).
 */
final class TenantContext implements ResetInterface
{
    public const int MIN_REASON_LENGTH = 10;

    private ?TenantId $tenant = null;

    private bool $platform = false;

    public function __construct(
        private readonly TenantScope $scope,
        private readonly PlatformAccessRecorder $recorder,
    ) {
    }

    public function hasTenant(): bool
    {
        return $this->tenant instanceof TenantId;
    }

    /**
     * @throws TenantContextMissing
     */
    public function tenantId(): TenantId
    {
        return $this->tenant ?? throw TenantContextMissing::create();
    }

    public function isPlatform(): bool
    {
        return $this->platform;
    }

    /**
     * @throws TenantContextAlreadySet
     */
    public function enter(TenantId $tenant): void
    {
        $this->guardSwitch($tenant);
        $this->tenant = $tenant;
        $this->scope->scopeTo($tenant);
    }

    /**
     * Runs $operation for $tenant and restores the previous state afterwards.
     *
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     *
     * @throws TenantContextAlreadySet
     */
    public function runAsTenant(TenantId $tenant, callable $operation): mixed
    {
        $this->guardSwitch($tenant);
        $previous = $this->tenant;
        $this->tenant = $tenant;
        $this->scope->scopeTo($tenant);

        try {
            return $operation();
        } finally {
            $this->tenant = $previous;
            $this->scope->scopeTo($previous);
        }
    }

    /**
     * The only way to read across tenants. The reason is recorded.
     *
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     */
    public function runAsPlatform(string $reason, callable $operation): mixed
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < self::MIN_REASON_LENGTH) {
            throw new InvalidArgumentException(\sprintf('A platform access reason needs at least %d characters.', self::MIN_REASON_LENGTH));
        }

        $this->recorder->record($reason, $this->tenant);
        $wasPlatform = $this->platform;
        $this->platform = true;
        $this->scope->suspend();

        try {
            return $operation();
        } finally {
            $this->platform = $wasPlatform;
            if (!$wasPlatform) {
                $this->scope->resume($this->tenant);
            }
        }
    }

    public function reset(): void
    {
        $this->tenant = null;
        $this->platform = false;
        $this->scope->scopeTo(null);
    }

    private function guardSwitch(TenantId $tenant): void
    {
        if ($this->tenant instanceof TenantId && !$this->tenant->equals($tenant)) {
            throw TenantContextAlreadySet::create();
        }
    }
}
