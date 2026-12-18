<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Doctrine;

use App\Shared\Application\Tenancy\TenantOwnership;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\MembershipStatus;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(MembershipRepository::class)]
final readonly class DoctrineMembershipRepository implements MembershipRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(Membership $membership): void
    {
        $this->entityManager->persist($membership);
    }

    public function get(MembershipId $id): Membership
    {
        return $this->ownership->require($this->entityManager->find(Membership::class, $id->uuid()), 'Membership');
    }

    public function suspendedBefore(DateTimeImmutable $before, ?array $after, int $limit): array
    {
        // Across tenants for the anonymisation job; IDs and dates only.
        $sql = 'SELECT tenant_id AS t, id AS m, suspended_at AS s FROM tenant_membership WHERE status = ? AND suspended_at < ?';
        $params = [MembershipStatus::Suspended->value, $before->format('Y-m-d H:i:s')];
        if (null !== $after) {
            $sql .= ' AND (suspended_at > ? OR (suspended_at = ? AND id > UNHEX(?)))';
            array_push($params, $after[0], $after[0], str_replace('-', '', $after[1]));
        }
        $rows = $this->entityManager->getConnection()->fetchAllAssociative($sql.\sprintf(' ORDER BY suspended_at, id LIMIT %d', $limit), $params);

        $result = [];
        foreach ($rows as $row) {
            if (\is_string($row['t']) && \is_string($row['m']) && \is_string($row['s'])) {
                $result[] = ['tenantId' => Uuid::fromBinary($row['t'])->toRfc4122(), 'membershipId' => Uuid::fromBinary($row['m'])->toRfc4122(), 'suspendedAt' => $row['s']];
            }
        }

        return $result;
    }

    public function countOtherMemberships(UserId $user, MembershipId $except): int
    {
        // Deliberately across tenants (the ORM tenant filter does not apply to DBAL): erasure deletes an account only with its last membership.
        $count = $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM tenant_membership WHERE user_id = ? AND id <> ? AND status <> ?',
            [$user->uuid()->toBinary(), $except->uuid()->toBinary(), MembershipStatus::Removed->value],
        );

        return is_numeric($count) ? (int) $count : 0;
    }

    public function findForUser(UserId $user): ?Membership
    {
        $membership = $this->entityManager->getRepository(Membership::class)->findOneBy(['userId' => $user->uuid()]);

        return null === $membership ? null : $this->ownership->require($membership, 'Membership');
    }

    public function activeForUser(UserId $user): array
    {
        $memberships = $this->entityManager->getRepository(Membership::class)->findBy(
            ['userId' => $user->uuid(), 'status' => MembershipStatus::Active],
            ['joinedAt' => 'ASC'],
        );

        return array_values(array_map(fn (Membership $membership): Membership => $this->ownership->require($membership, 'Membership'), $memberships));
    }

    public function all(): array
    {
        return array_values($this->entityManager->getRepository(Membership::class)->findBy([], ['createdAt' => 'ASC']));
    }
}
