<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Doctrine;

use App\Shared\Application\Tenancy\TenantOwnership;
use App\Tenant\Domain\Entitlement\ModuleEntitlement;
use App\Tenant\Domain\Entitlement\ModuleEntitlementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(ModuleEntitlementRepository::class)]
final readonly class DoctrineModuleEntitlementRepository implements ModuleEntitlementRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(ModuleEntitlement $entitlement): void
    {
        $this->entityManager->persist($entitlement);
    }

    public function find(string $module): ?ModuleEntitlement
    {
        $entitlement = $this->entityManager->getRepository(ModuleEntitlement::class)->findOneBy(['module' => $module]);

        return null === $entitlement ? null : $this->ownership->require($entitlement, 'ModuleEntitlement');
    }

    public function all(): array
    {
        return array_values($this->entityManager->getRepository(ModuleEntitlement::class)->findBy([], ['module' => 'ASC']));
    }
}
