<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Domain\Setup\SetupState;
use App\Organisation\Domain\Setup\SetupStateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(SetupStateRepository::class)]
final readonly class DoctrineSetupStateRepository implements SetupStateRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function add(SetupState $state): void
    {
        $this->entityManager->persist($state);
    }

    public function find(): ?SetupState
    {
        // The tenant filter limits the query to the current tenant.
        return $this->entityManager->getRepository(SetupState::class)->findOneBy([]);
    }
}
