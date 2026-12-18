<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Domain\Holiday\CompanyDay;
use App\Organisation\Domain\Holiday\CompanyDayId;
use App\Organisation\Domain\Holiday\CompanyDayRepository;
use App\Organisation\Domain\Location\LocationId;
use App\Shared\Application\Tenancy\TenantOwnership;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use SortDirection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(CompanyDayRepository::class)]
final readonly class DoctrineCompanyDayRepository implements CompanyDayRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(CompanyDay $day): void
    {
        $this->entityManager->persist($day);
    }

    public function remove(CompanyDay $day): void
    {
        $this->entityManager->remove($day);
    }

    public function get(CompanyDayId $id): CompanyDay
    {
        return $this->ownership->require($this->entityManager->find(CompanyDay::class, $id->uuid()), 'CompanyDay');
    }

    public function inYear(int $year, ?LocationId $location = null): array
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('d')->from(CompanyDay::class, 'd')
            ->where('d.day BETWEEN :from AND :to')
            ->setParameter('from', new DateTimeImmutable(\sprintf('%04d-01-01', $year)), 'date_immutable')
            ->setParameter('to', new DateTimeImmutable(\sprintf('%04d-12-31', $year)), 'date_immutable')
            ->orderBy('d.day', SortDirection::Ascending)->addOrderBy('d.name', SortDirection::Ascending);
        if ($location instanceof LocationId) {
            $query->andWhere('d.locationId IS NULL OR d.locationId = :location')->setParameter('location', $location->uuid(), 'uuid');
        }

        /** @var list<CompanyDay> */
        return $query->getQuery()->getResult();
    }

    public function locationInUse(LocationId $location): bool
    {
        return null !== $this->entityManager->getRepository(CompanyDay::class)->findOneBy(['locationId' => $location->uuid()]);
    }
}
