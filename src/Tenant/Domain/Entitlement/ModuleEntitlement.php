<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Entitlement;

use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use App\Tenant\Domain\Event\EntitlementChanged;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/** Whether a tenant uses a non-kernel module (S01-B28). A missing row means off. */
#[ORM\Entity]
#[ORM\Table(name: 'tenant_module_entitlement')]
#[ORM\UniqueConstraint(name: 'uniq_tenant_module_entitlement', columns: ['tenant_id', 'module'])]
class ModuleEntitlement implements TenantOwned, RecordsEvents
{
    use EventRecording;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column]
    private bool $enabled = false;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        TenantId $tenant,
        #[ORM\Column(length: 40)]
        private string $module,
        #[ORM\Column]
        private DateTimeImmutable $updatedAt,
    ) {
        $this->tenantId = $tenant->uuid();
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function module(): string
    {
        return $this->module;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function change(bool $enabled, DateTimeImmutable $now): void
    {
        if ($enabled === $this->enabled) {
            return;
        }

        $this->enabled = $enabled;
        $this->updatedAt = $now;
        $this->recordThat(new EntitlementChanged($this->tenantId(), $this->module, $enabled, $now));
    }
}
