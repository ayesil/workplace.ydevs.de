<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Doctrine;

use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionId;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Shared\Application\Tenancy\TenantOwnership;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(UserSessionRepository::class)]
final readonly class DoctrineUserSessionRepository implements UserSessionRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(UserSession $session): void
    {
        $this->entityManager->persist($session);
    }

    public function find(UserSessionId $id): ?UserSession
    {
        $session = $this->entityManager->find(UserSession::class, $id->uuid());
        if (!$session instanceof UserSession) {
            return null;
        }

        try {
            return $this->ownership->require($session, 'UserSession');
        } catch (ResourceNotFound) {
            return null;
        }
    }

    public function openForUser(UserId $user): array
    {
        $sessions = $this->entityManager->getRepository(UserSession::class)->findBy(['userId' => $user->uuid(), 'endedAt' => null], ['lastSeenAt' => 'DESC', 'id' => 'DESC']);

        return array_values(array_map(fn (UserSession $session): UserSession => $this->ownership->require($session, 'UserSession'), $sessions));
    }

    public function purge(DateTimeImmutable $endedBefore, DateTimeImmutable $lastSeenBefore): int
    {
        $deleted = $this->entityManager->createQueryBuilder()
            ->delete(UserSession::class, 's')
            ->where('s.endedAt < :endedBefore')
            ->orWhere('s.endedAt IS NULL AND s.lastSeenAt < :lastSeenBefore')
            ->setParameter('endedBefore', $endedBefore)
            ->setParameter('lastSeenBefore', $lastSeenBefore)
            ->getQuery()
            ->execute();

        return \is_int($deleted) ? $deleted : 0;
    }
}
