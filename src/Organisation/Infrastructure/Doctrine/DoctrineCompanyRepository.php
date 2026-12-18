<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Domain\Company\Company;
use App\Organisation\Domain\Company\CompanyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(CompanyRepository::class)]
final readonly class DoctrineCompanyRepository implements CompanyRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(Company $company): void
    {
        $this->entityManager->persist($company);
    }

    public function current(): ?Company
    {
        // The tenant filter limits the query to the current tenant.
        return $this->entityManager->getRepository(Company::class)->findOneBy([]);
    }
}
