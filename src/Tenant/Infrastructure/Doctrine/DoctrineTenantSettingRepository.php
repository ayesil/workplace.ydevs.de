<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Doctrine;

use App\Shared\Application\Tenancy\TenantOwnership;
use App\Tenant\Domain\Setting\TenantSetting;
use App\Tenant\Domain\Setting\TenantSettingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(TenantSettingRepository::class)]
final readonly class DoctrineTenantSettingRepository implements TenantSettingRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantOwnership $ownership,
    ) {
    }

    public function add(TenantSetting $setting): void
    {
        $this->entityManager->persist($setting);
    }

    public function find(string $name): ?TenantSetting
    {
        $setting = $this->entityManager->getRepository(TenantSetting::class)->findOneBy(['name' => $name]);

        return null === $setting ? null : $this->ownership->require($setting, 'TenantSetting');
    }
}
