<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Doctrine;

use App\Identity\Domain\EmailAddress;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Shared\Domain\Id\UserId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(UserRepository::class)]
final readonly class DoctrineUserRepository implements UserRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(User $user): void
    {
        $this->entityManager->persist($user);
    }

    public function find(UserId $id): ?User
    {
        return $this->entityManager->find(User::class, $id->uuid());
    }

    public function findByEmail(EmailAddress $email): ?User
    {
        return $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email->value]);
    }
}
