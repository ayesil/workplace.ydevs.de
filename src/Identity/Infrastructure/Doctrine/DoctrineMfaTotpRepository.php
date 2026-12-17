<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Doctrine;

use App\Identity\Domain\Mfa\MfaTotp;
use App\Identity\Domain\Mfa\MfaTotpRepository;
use App\Shared\Domain\Id\UserId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(MfaTotpRepository::class)]
final readonly class DoctrineMfaTotpRepository implements MfaTotpRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(MfaTotp $totp): void
    {
        $this->entityManager->persist($totp);
    }

    public function findForUser(UserId $user): ?MfaTotp
    {
        return $this->entityManager->getRepository(MfaTotp::class)->findOneBy(['userId' => $user->uuid()]);
    }

    public function remove(MfaTotp $totp): void
    {
        $this->entityManager->remove($totp);
        // The unique key on user_id needs the delete before a new enrolment is inserted.
        $this->entityManager->flush();
    }

    public function all(): array
    {
        return array_values($this->entityManager->getRepository(MfaTotp::class)->findAll());
    }
}
