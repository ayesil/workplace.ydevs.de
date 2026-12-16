<?php

declare(strict_types=1);

namespace App\Tenant\Application\Console;

use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Exception\InvalidIdentifier;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\Tenant;
use App\Tenant\Domain\TenantRepository;
use App\Tenant\Domain\TenantSlug;
use InvalidArgumentException;

/**
 * Console commands that touch tenant data must name the tenant explicitly
 * with --tenant=<id|slug> (S01-B06). The command then runs inside that
 * tenant's context; there is no implicit "all tenants" mode.
 */
final readonly class TenantCommandScope
{
    public function __construct(
        private TenantRepository $tenants,
        private TenantContext $context,
    ) {
    }

    /**
     * @template T
     *
     * @param callable(Tenant): T $operation
     *
     * @return T
     */
    public function run(string $tenantOption, callable $operation): mixed
    {
        $tenant = $this->resolve($tenantOption);

        return $this->context->runAsTenant($tenant->id(), static fn (): mixed => $operation($tenant));
    }

    private function resolve(string $option): Tenant
    {
        $option = trim($option);
        if ('' === $option) {
            throw new InvalidArgumentException('This command needs --tenant=<id|slug>.');
        }

        try {
            $tenant = $this->tenants->find(TenantId::fromString($option));
        } catch (InvalidIdentifier) {
            try {
                $tenant = $this->tenants->findBySlug(TenantSlug::fromString($option));
            } catch (InvalidArgumentException) {
                $tenant = null;
            }
        }

        return $tenant ?? throw new InvalidArgumentException(\sprintf('No tenant "%s".', $option));
    }
}
