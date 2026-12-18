<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Profile\OrgProfile;
use App\Organisation\Domain\Profile\OrgProfileRepository;
use App\Shared\Domain\Id\MembershipId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(OrgProfileRepository::class)]
final readonly class DoctrineOrgProfileRepository implements OrgProfileRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(OrgProfile $profile): void
    {
        $this->entityManager->persist($profile);
    }

    public function forMembership(MembershipId $membership): ?OrgProfile
    {
        return $this->entityManager->getRepository(OrgProfile::class)->findOneBy(['membershipId' => $membership->uuid()]);
    }

    public function findByPersonnelNumber(string $personnelNumber): ?OrgProfile
    {
        return $this->entityManager->getRepository(OrgProfile::class)->findOneBy(['personnelNumber' => $personnelNumber]);
    }

    public function all(): array
    {
        $result = [];
        foreach ($this->entityManager->getRepository(OrgProfile::class)->findAll() as $profile) {
            $result[$profile->membershipId()->toString()] = $profile;
        }

        return $result;
    }

    public function countWithLocation(LocationId $location): int
    {
        return $this->entityManager->getRepository(OrgProfile::class)->count(['locationId' => $location->uuid()]);
    }

    public function countWithDepartment(DepartmentId $department): int
    {
        return $this->entityManager->getRepository(OrgProfile::class)->count(['departmentId' => $department->uuid()]);
    }
}
