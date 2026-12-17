<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Doctrine;

use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\Tenant;
use App\Tenant\Domain\TenantRepository;
use App\Tenant\Domain\TenantSlug;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(TenantRepository::class)]
final readonly class DoctrineTenantRepository implements TenantRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(Tenant $tenant): void
    {
        $this->entityManager->persist($tenant);
    }

    public function find(TenantId $id): ?Tenant
    {
        return $this->entityManager->find(Tenant::class, $id->uuid());
    }

    public function findBySlug(TenantSlug $slug): ?Tenant
    {
        return $this->entityManager->getRepository(Tenant::class)->findOneBy(['slug' => $slug->value]);
    }

    public function all(): array
    {
        return array_values($this->entityManager->getRepository(Tenant::class)->findBy([], ['createdAt' => 'ASC']));
    }
}
