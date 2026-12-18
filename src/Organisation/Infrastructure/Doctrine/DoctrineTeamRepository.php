<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Team\Team;
use App\Organisation\Domain\Team\TeamId;
use App\Organisation\Domain\Team\TeamMember;
use App\Organisation\Domain\Team\TeamRepository;
use App\Shared\Application\Tenancy\TenantOwnership;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(TeamRepository::class)]
final readonly class DoctrineTeamRepository implements TeamRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(Team $team): void
    {
        $this->entityManager->persist($team);
    }

    public function remove(Team $team): void
    {
        foreach ($this->members($team->id()) as $member) {
            $this->entityManager->remove($member);
        }
        $this->entityManager->remove($team);
    }

    public function get(TeamId $id): Team
    {
        return $this->ownership->require($this->entityManager->find(Team::class, $id->uuid()), 'Team');
    }

    public function findByName(string $name): ?Team
    {
        return $this->entityManager->getRepository(Team::class)->findOneBy(['name' => $name]);
    }

    public function all(): array
    {
        return array_values($this->entityManager->getRepository(Team::class)->findBy([], ['name' => 'ASC']));
    }

    public function members(TeamId $team): array
    {
        return array_values($this->entityManager->getRepository(TeamMember::class)->findBy(['teamId' => $team->uuid()], ['addedAt' => 'ASC']));
    }

    public function memberCounts(): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('m.teamId AS teamId, COUNT(m.id) AS members')
            ->from(TeamMember::class, 'm')
            ->groupBy('m.teamId')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['teamId']->toRfc4122()] = (int) $row['members'];
        }

        return $counts;
    }

    public function allMembers(): array
    {
        return array_values($this->entityManager->getRepository(TeamMember::class)->findAll());
    }

    public function addMember(TeamMember $member): void
    {
        $this->entityManager->persist($member);
    }

    public function removeMember(TeamMember $member): void
    {
        $this->entityManager->remove($member);
    }

    public function countWithHomeDepartment(DepartmentId $department): int
    {
        return $this->entityManager->getRepository(Team::class)->count(['homeDepartmentId' => $department->uuid()]);
    }
}
