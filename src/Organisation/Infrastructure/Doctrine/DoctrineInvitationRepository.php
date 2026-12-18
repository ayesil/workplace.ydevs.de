<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Domain\Invitation\Invitation;
use App\Organisation\Domain\Invitation\InvitationChannel;
use App\Organisation\Domain\Invitation\InvitationId;
use App\Organisation\Domain\Invitation\InvitationRepository;
use App\Organisation\Domain\Invitation\InvitationStatus;
use App\Organisation\Domain\Invitation\InvitationToken;
use App\Organisation\Domain\Invitation\MailStatus;
use App\Shared\Application\Tenancy\TenantOwnership;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(InvitationRepository::class)]
final readonly class DoctrineInvitationRepository implements InvitationRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(Invitation $invitation): void
    {
        $this->entityManager->persist($invitation);
    }

    public function get(InvitationId $id): Invitation
    {
        return $this->ownership->require($this->entityManager->find(Invitation::class, $id->uuid()), 'Invitation');
    }

    public function all(): array
    {
        return array_values($this->entityManager->getRepository(Invitation::class)->findBy([], ['createdAt' => 'DESC']));
    }

    public function findPendingForEmail(string $email, DateTimeImmutable $now): ?Invitation
    {
        $found = $this->entityManager->createQueryBuilder()
            ->select('i')
            ->from(Invitation::class, 'i')
            ->where('i.email = :email AND i.status = :pending AND i.expiresAt > :now')
            ->setParameter('email', $email)
            ->setParameter('pending', InvitationStatus::Pending)
            ->setParameter('now', $now)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $found instanceof Invitation ? $found : null;
    }

    public function findToken(string $hash): ?InvitationToken
    {
        return $this->entityManager->find(InvitationToken::class, $hash);
    }

    public function replaceTokens(Invitation $invitation, InvitationToken ...$tokens): void
    {
        $this->removeTokens($invitation);
        foreach ($tokens as $token) {
            $this->entityManager->persist($token);
        }
    }

    public function removeTokens(Invitation $invitation): void
    {
        $this->entityManager->createQueryBuilder()
            ->delete(InvitationToken::class, 't')
            ->where('t.invitationId = :invitation')
            ->setParameter('invitation', $invitation->id()->uuid(), 'uuid')
            ->getQuery()
            ->execute();
    }

    public function replaceLinkToken(Invitation $invitation, InvitationToken $token): void
    {
        $this->entityManager->createQueryBuilder()
            ->delete(InvitationToken::class, 't')
            ->where('t.invitationId = :invitation AND t.kind = :link')
            ->setParameter('invitation', $invitation->id()->uuid(), 'uuid')
            ->setParameter('link', InvitationToken::KIND_LINK)
            ->getQuery()
            ->execute();
        $this->entityManager->persist($token);
    }

    public function queuedMail(int $limit): array
    {
        return array_values($this->entityManager->getRepository(Invitation::class)->findBy(['mailStatus' => MailStatus::Queued, 'status' => InvitationStatus::Pending], ['mailQueuedAt' => 'ASC'], $limit));
    }

    public function countMailSentSince(DateTimeImmutable $since): int
    {
        $count = $this->entityManager->createQueryBuilder()
            ->select('COUNT(i.id)')
            ->from(Invitation::class, 'i')
            ->where('i.channel = :email AND i.mailSentAt >= :since')
            ->setParameter('email', InvitationChannel::Email)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();

        return is_numeric($count) ? (int) $count : 0;
    }

    public function expiredPending(DateTimeImmutable $now, int $limit): array
    {
        return array_values($this->entityManager->createQueryBuilder()
            ->select('i')
            ->from(Invitation::class, 'i')
            ->where('i.status = :pending AND i.expiresAt <= :now')
            ->setParameter('pending', InvitationStatus::Pending)
            ->setParameter('now', $now)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult());
    }

    public function closedBefore(DateTimeImmutable $before, int $limit): array
    {
        return array_values($this->entityManager->createQueryBuilder()
            ->select('i')
            ->from(Invitation::class, 'i')
            ->where('i.closedAt <= :before AND (i.email IS NOT NULL OR i.firstName IS NOT NULL OR i.personnelNumber IS NOT NULL)')
            ->setParameter('before', $before)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult());
    }

    public function queuedMailCount(): int
    {
        return $this->entityManager->getRepository(Invitation::class)->count(['mailStatus' => MailStatus::Queued, 'status' => InvitationStatus::Pending]);
    }
}
