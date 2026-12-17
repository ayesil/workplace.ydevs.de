<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use App\Shared\Application\Tenancy\TenantContextMissing;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;
use LogicException;

/**
 * Adds `tenant_id = <current tenant>` to every query on a TenantOwned entity,
 * including joins and lazy-loaded associations (ADR-0005, S01-B03).
 *
 * Without a tenant the filter throws instead of returning rows of all tenants.
 * The tenant is also written as a filter parameter, because Doctrine builds its
 * query-cache key from the parameters: SQL generated for tenant A is never
 * reused for tenant B.
 */
final class TenantFilter extends SQLFilter
{
    public const string NAME = 'tenant';

    public const string FIELD = 'tenantId';

    private ?TenantId $tenant = null;

    public function scopeTo(?TenantId $tenant): void
    {
        $this->tenant = $tenant;
        $this->setParameter('tenant', $tenant instanceof TenantId ? bin2hex($tenant->uuid()->toBinary()) : 'none');
    }

    public function addFilterConstraint(ClassMetadata $targetEntity, string $targetTableAlias): string
    {
        if (!$targetEntity->getReflectionClass()->implementsInterface(TenantOwned::class)) {
            return '';
        }

        if (!$targetEntity->hasField(self::FIELD)) {
            throw new LogicException(\sprintf('%s implements TenantOwned but maps no "%s" field.', $targetEntity->getName(), self::FIELD));
        }

        if (!$this->tenant instanceof TenantId) {
            throw TenantContextMissing::create();
        }

        return \sprintf('%s.%s = UNHEX(%s)', $targetTableAlias, $targetEntity->getColumnName(self::FIELD), $this->getParameter('tenant'));
    }
}
