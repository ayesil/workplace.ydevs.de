<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use App\Shared\Application\Tenancy\TenantScope;
use App\Shared\Domain\Tenancy\TenantId;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(TenantScope::class)]
final readonly class DoctrineTenantScope implements TenantScope
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function scopeTo(?TenantId $tenant): void
    {
        $filters = $this->entityManager->getFilters();
        if (!$filters->isEnabled(TenantFilter::NAME)) {
            return;
        }

        $this->filter()->scopeTo($tenant);
    }

    public function suspend(): void
    {
        $this->entityManager->getFilters()->disable(TenantFilter::NAME);
    }

    public function resume(?TenantId $tenant): void
    {
        $this->entityManager->getFilters()->enable(TenantFilter::NAME);
        $this->filter()->scopeTo($tenant);
    }

    private function filter(): TenantFilter
    {
        $filter = $this->entityManager->getFilters()->getFilter(TenantFilter::NAME);
        if (!$filter instanceof TenantFilter) {
            throw new LogicException('The "tenant" Doctrine filter must be '.TenantFilter::class.'.');
        }

        return $filter;
    }
}
