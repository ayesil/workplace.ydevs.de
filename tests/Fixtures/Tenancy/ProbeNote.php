<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Tenancy;

use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/** Test-only tenant-owned entity with an association, for the tenant filter tests. */
#[ORM\Entity]
#[ORM\Table(name: 'test_probe_note')]
class ProbeNote implements TenantOwned
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    public Uuid $id;

    #[ORM\Column(type: 'uuid')]
    public Uuid $tenantId;

    public function __construct(
        TenantId $tenant,
        #[ORM\Column] public string $title,
        #[ORM\ManyToOne(targetEntity: ProbeCategory::class)]
        #[ORM\JoinColumn(nullable: true)]
        public ?ProbeCategory $category = null,
    ) {
        $this->id = Uuid::v7();
        $this->tenantId = $tenant->uuid();
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }
}
