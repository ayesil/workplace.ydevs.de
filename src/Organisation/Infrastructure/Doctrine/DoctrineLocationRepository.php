<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Domain\Location\Location;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Location\LocationRepository;
use App\Shared\Application\Tenancy\TenantOwnership;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(LocationRepository::class)]
final readonly class DoctrineLocationRepository implements LocationRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(Location $location): void
    {
        $this->entityManager->persist($location);
    }

    public function remove(Location $location): void
    {
        $this->entityManager->remove($location);
    }

    public function get(LocationId $id): Location
    {
        return $this->ownership->require($this->entityManager->find(Location::class, $id->uuid()), 'Location');
    }

    public function findByName(string $name): ?Location
    {
        return $this->entityManager->getRepository(Location::class)->findOneBy(['name' => $name]);
    }

    public function all(): array
    {
        return array_values($this->entityManager->getRepository(Location::class)->findBy([], ['name' => 'ASC']));
    }
}
