<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Doctrine;

use App\Identity\Domain\Password\PasswordResetToken;
use App\Identity\Domain\Password\PasswordResetTokenRepository;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(PasswordResetTokenRepository::class)]
final readonly class DoctrinePasswordResetTokenRepository implements PasswordResetTokenRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(PasswordResetToken $token): void
    {
        $this->entityManager->persist($token);
    }

    public function findByHash(string $tokenHash): ?PasswordResetToken
    {
        return $this->entityManager->getRepository(PasswordResetToken::class)->findOneBy(['tokenHash' => $tokenHash]);
    }

    public function usableForUser(UserId $user, DateTimeImmutable $now): array
    {
        /** @var list<PasswordResetToken> $tokens */
        $tokens = $this->entityManager->createQueryBuilder()
            ->select('t')
            ->from(PasswordResetToken::class, 't')
            ->where('t.userId = :user')
            ->andWhere('t.usedAt IS NULL')
            ->andWhere('t.expiresAt > :now')
            ->setParameter('user', $user->uuid(), 'uuid')
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();

        return $tokens;
    }

    public function purgeExpiredBefore(DateTimeImmutable $before): int
    {
        $deleted = $this->entityManager->createQueryBuilder()
            ->delete(PasswordResetToken::class, 't')
            ->where('t.expiresAt < :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->execute();

        return \is_int($deleted) ? $deleted : 0;
    }
}
