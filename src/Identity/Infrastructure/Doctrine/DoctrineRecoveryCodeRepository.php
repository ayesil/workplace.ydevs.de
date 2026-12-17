<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Doctrine;

use App\Identity\Domain\Mfa\RecoveryCode;
use App\Identity\Domain\Mfa\RecoveryCodeRepository;
use App\Shared\Domain\Id\UserId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(RecoveryCodeRepository::class)]
final readonly class DoctrineRecoveryCodeRepository implements RecoveryCodeRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(RecoveryCode $code): void
    {
        $this->entityManager->persist($code);
    }

    public function findByHash(string $codeHash): ?RecoveryCode
    {
        return $this->entityManager->getRepository(RecoveryCode::class)->findOneBy(['codeHash' => $codeHash]);
    }

    public function countUnused(UserId $user): int
    {
        return $this->entityManager->getRepository(RecoveryCode::class)->count(['userId' => $user->uuid(), 'usedAt' => null]);
    }

    public function removeAllForUser(UserId $user): void
    {
        foreach ($this->entityManager->getRepository(RecoveryCode::class)->findBy(['userId' => $user->uuid()]) as $code) {
            $this->entityManager->remove($code);
        }
    }
}
