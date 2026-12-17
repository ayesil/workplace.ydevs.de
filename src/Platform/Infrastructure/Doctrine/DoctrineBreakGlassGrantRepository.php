<?php

declare(strict_types=1);

namespace App\Platform\Infrastructure\Doctrine;

use App\Platform\Domain\BreakGlassGrant;
use App\Platform\Domain\BreakGlassGrantRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(BreakGlassGrantRepository::class)]
final readonly class DoctrineBreakGlassGrantRepository implements BreakGlassGrantRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(BreakGlassGrant $grant): void
    {
        $this->entityManager->persist($grant);
    }

    public function find(Uuid $id): ?BreakGlassGrant
    {
        return $this->entityManager->find(BreakGlassGrant::class, $id);
    }

    public function findByEntryTokenHash(string $hash): ?BreakGlassGrant
    {
        return $this->entityManager->getRepository(BreakGlassGrant::class)->findOneBy(['entryTokenHash' => $hash]);
    }

    public function expiredOpen(DateTimeImmutable $now): array
    {
        /** @var list<BreakGlassGrant> $grants */
        $grants = $this->entityManager->createQueryBuilder()
            ->select('g')
            ->from(BreakGlassGrant::class, 'g')
            ->where('g.endedAt IS NULL')
            ->andWhere('g.expiresAt <= :now')
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();

        return $grants;
    }
}
