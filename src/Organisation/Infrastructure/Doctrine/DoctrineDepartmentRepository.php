<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Domain\Department\Department;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Department\DepartmentRepository;
use App\Shared\Application\Tenancy\TenantOwnership;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(DepartmentRepository::class)]
final readonly class DoctrineDepartmentRepository implements DepartmentRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(Department $department): void
    {
        $this->entityManager->persist($department);
    }

    public function remove(Department $department): void
    {
        $this->entityManager->remove($department);
    }

    public function get(DepartmentId $id): Department
    {
        return $this->ownership->require($this->entityManager->find(Department::class, $id->uuid()), 'Department');
    }

    public function findSibling(?DepartmentId $parent, string $name): ?Department
    {
        return $this->entityManager->getRepository(Department::class)->findOneBy(['parentId' => $parent?->uuid(), 'name' => $name]);
    }

    public function all(): array
    {
        return array_values($this->entityManager->getRepository(Department::class)->findBy([], ['path' => 'ASC']));
    }

    public function hasChildren(Department $department): bool
    {
        return null !== $this->entityManager->getRepository(Department::class)->findOneBy(['parentId' => $department->id()->uuid()]);
    }

    public function subtreeHeight(Department $department): int
    {
        $deepest = $this->entityManager->createQueryBuilder()
            ->select('MAX(d.depth)')
            ->from(Department::class, 'd')
            ->where('d.path LIKE :prefix')
            ->setParameter('prefix', $department->path().'%')
            ->getQuery()
            ->getSingleScalarResult();

        return max(0, (is_numeric($deepest) ? (int) $deepest : $department->depth()) - $department->depth());
    }

    public function rewriteSubtree(Department $moved, string $oldPath, int $depthDelta): void
    {
        // DQL bulk updates bypass the tenant filter; the tenant condition is explicit.
        $this->entityManager->createQuery(
            'UPDATE '.Department::class.' d
             SET d.path = CONCAT(:newPath, SUBSTRING(d.path, :start)), d.depth = d.depth + :delta
             WHERE d.tenantId = :tenant AND d.path LIKE :oldPrefix AND d.id <> :moved',
        )
            ->setParameter('newPath', $moved->path())
            ->setParameter('start', \strlen($oldPath) + 1)
            ->setParameter('delta', $depthDelta)
            ->setParameter('tenant', $moved->tenantId()->uuid(), 'uuid')
            ->setParameter('oldPrefix', $oldPath.'%')
            ->setParameter('moved', $moved->id()->uuid(), 'uuid')
            ->execute();
    }
}
