<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Doctrine;

use App\Shared\Application\Tenancy\TenantOwnership;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipStatus;
use App\Tenant\Domain\Role\MembershipRole;
use App\Tenant\Domain\Role\Role;
use App\Tenant\Domain\Role\RoleId;
use App\Tenant\Domain\Role\RolePermission;
use App\Tenant\Domain\Role\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(RoleRepository::class)]
final readonly class DoctrineRoleRepository implements RoleRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(Role $role): void
    {
        $this->entityManager->persist($role);
    }

    public function get(RoleId $id): Role
    {
        return $this->ownership->require($this->entityManager->find(Role::class, $id->uuid()), 'Role');
    }

    public function all(): array
    {
        return array_values($this->entityManager->getRepository(Role::class)->findBy([], ['name' => 'ASC']));
    }

    public function findByName(string $name): ?Role
    {
        $role = $this->entityManager->getRepository(Role::class)->findOneBy(['name' => trim($name)]);

        return null === $role ? null : $this->ownership->require($role, 'Role');
    }

    public function findByTemplate(string $template): ?Role
    {
        $role = $this->entityManager->getRepository(Role::class)->findOneBy(['template' => $template]);

        return null === $role ? null : $this->ownership->require($role, 'Role');
    }

    public function assignmentsOf(MembershipId $membership): array
    {
        return array_values($this->entityManager->getRepository(MembershipRole::class)->findBy(['membershipId' => $membership->uuid()]));
    }

    public function allAssignments(): array
    {
        return array_values($this->entityManager->getRepository(MembershipRole::class)->findAll());
    }

    public function assign(MembershipRole $assignment): void
    {
        $this->entityManager->persist($assignment);
    }

    public function unassign(MembershipRole $assignment): void
    {
        $this->entityManager->remove($assignment);
    }

    public function memberCounts(): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('mr.roleId AS roleId', 'COUNT(mr.id) AS members')
            ->from(MembershipRole::class, 'mr')
            ->groupBy('mr.roleId')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['roleId']->toRfc4122()] = $row['members'];
        }

        return $counts;
    }

    public function countActiveMembershipsWith(string $permission): int
    {
        $count = $this->entityManager->createQueryBuilder()
            ->select('COUNT(DISTINCT m.id)')
            ->from(Membership::class, 'm')
            ->innerJoin(MembershipRole::class, 'mr', 'ON', 'mr.membershipId = m.id')
            ->innerJoin(RolePermission::class, 'rp', 'ON', 'IDENTITY(rp.role) = mr.roleId')
            ->where('m.status = :active')
            ->andWhere('rp.permission = :permission')
            ->setParameter('active', MembershipStatus::Active)
            ->setParameter('permission', $permission)
            ->getQuery()
            ->getSingleScalarResult();

        return is_numeric($count) ? (int) $count : 0;
    }

    public function permissionsOf(MembershipId $membership): array
    {
        /** @var list<array{permission: string}> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT rp.permission AS permission')
            ->from(RolePermission::class, 'rp')
            ->innerJoin(MembershipRole::class, 'mr', 'ON', 'IDENTITY(rp.role) = mr.roleId')
            ->where('mr.membershipId = :membership')
            ->andWhere("mr.scopeKey = ''")
            ->setParameter('membership', $membership->uuid(), 'uuid')
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'permission');
    }

    public function scopedPermissionsOf(MembershipId $membership): array
    {
        $result = [];
        $rows = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT rp.permission AS permission, mr.scopeType AS scopeType, mr.scopeId AS scopeId')
            ->from(RolePermission::class, 'rp')
            ->innerJoin(MembershipRole::class, 'mr', 'ON', 'IDENTITY(rp.role) = mr.roleId')
            ->where('mr.membershipId = :membership')
            ->andWhere("mr.scopeKey <> ''")
            ->setParameter('membership', $membership->uuid(), 'uuid')
            ->getQuery()
            ->getResult();
        foreach ($rows as $row) {
            $result[] = ['permission' => (string) $row['permission'], 'scopeType' => (string) $row['scopeType'], 'scopeId' => $row['scopeId'] instanceof Uuid ? $row['scopeId']->toRfc4122() : (string) $row['scopeId']];
        }

        return $result;
    }

    public function deletePermissionEverywhere(string $permission): int
    {
        $deleted = $this->entityManager->createQueryBuilder()
            ->delete(RolePermission::class, 'rp')
            ->where('rp.permission = :permission')
            ->setParameter('permission', $permission)
            ->getQuery()
            ->execute();

        return \is_int($deleted) ? $deleted : 0;
    }
}
