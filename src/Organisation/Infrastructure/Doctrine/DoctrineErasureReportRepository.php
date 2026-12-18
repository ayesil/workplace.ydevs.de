<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Domain\Privacy\ErasureReport;
use App\Organisation\Domain\Privacy\ErasureReportRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(ErasureReportRepository::class)]
final readonly class DoctrineErasureReportRepository implements ErasureReportRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(ErasureReport $report): void
    {
        $this->entityManager->persist($report);
    }

    public function latest(int $limit): array
    {
        return array_values($this->entityManager->getRepository(ErasureReport::class)->findBy([], ['executedAt' => 'DESC'], $limit));
    }

    public function deleteExecutedBefore(DateTimeImmutable $before, int $limit): int
    {
        return (int) $this->entityManager->getConnection()->executeStatement(
            \sprintf('DELETE FROM organisation_erasure_report WHERE executed_at < ? ORDER BY executed_at LIMIT %d', $limit),
            [$before->format('Y-m-d H:i:s')],
        );
    }
}
