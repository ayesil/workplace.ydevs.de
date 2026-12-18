<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Domain\Privacy\ExportStatus;
use App\Organisation\Domain\Privacy\SubjectExport;
use App\Organisation\Domain\Privacy\SubjectExportRepository;
use App\Shared\Application\Tenancy\TenantOwnership;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(SubjectExportRepository::class)]
final readonly class DoctrineSubjectExportRepository implements SubjectExportRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(SubjectExport $export): void
    {
        $this->entityManager->persist($export);
    }

    public function remove(SubjectExport $export): void
    {
        $this->entityManager->remove($export);
    }

    public function get(Uuid $id): SubjectExport
    {
        return $this->ownership->require($this->entityManager->find(SubjectExport::class, $id), 'SubjectExport');
    }

    public function requestedBy(Uuid $membership): array
    {
        return array_values($this->entityManager->getRepository(SubjectExport::class)->findBy(['requestedBy' => $membership], ['createdAt' => 'DESC']));
    }

    public function ofSubject(Uuid $membership): array
    {
        return array_values($this->entityManager->getRepository(SubjectExport::class)->findBy(['subjectMembershipId' => $membership]));
    }

    public function queued(int $limit): array
    {
        return $this->ids(\sprintf('SELECT tenant_id AS t, id AS i FROM organisation_subject_export WHERE status = ? ORDER BY created_at LIMIT %d', $limit), [ExportStatus::Queued->value]);
    }

    public function expired(DateTimeImmutable $now, int $limit): array
    {
        return $this->ids(\sprintf('SELECT tenant_id AS t, id AS i FROM organisation_subject_export WHERE expires_at < ? ORDER BY expires_at LIMIT %d', $limit), [$now->format('Y-m-d H:i:s')]);
    }

    /**
     * @param list<string> $params
     *
     * @return list<array{tenantId: string, id: string}>
     */
    private function ids(string $sql, array $params): array
    {
        $result = [];
        foreach ($this->entityManager->getConnection()->fetchAllAssociative($sql, $params) as $row) {
            if (\is_string($row['t']) && \is_string($row['i'])) {
                $result[] = ['tenantId' => Uuid::fromBinary($row['t'])->toRfc4122(), 'id' => Uuid::fromBinary($row['i'])->toRfc4122()];
            }
        }

        return $result;
    }
}
