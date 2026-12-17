<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Setting;

use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

/**
 * One named group of tenant settings (S01-B10). The value is opaque here; the
 * module that owns the setting reads it through a typed accessor that
 * validates it.
 */
#[ORM\Entity]
#[ORM\Table(name: 'tenant_setting')]
#[ORM\UniqueConstraint(name: 'uniq_tenant_setting_name', columns: ['tenant_id', 'name'])]
class TenantSetting implements TenantOwned
{
    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    /**
     * @param array<string, bool|int|string|null> $value
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        TenantId $tenant,
        #[ORM\Column(length: 64)]
        private string $name,
        #[ORM\Column(type: 'json')]
        private array $value,
        #[ORM\Column]
        private DateTimeImmutable $updatedAt,
    ) {
        if (1 !== preg_match('/^[a-z][a-z0-9_.]{2,63}$/', $name)) {
            throw new InvalidArgumentException('A setting name has 3 to 64 lowercase letters, digits, dots or underscores.');
        }
        $this->tenantId = $tenant->uuid();
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function name(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, bool|int|string|null>
     */
    public function value(): array
    {
        return $this->value;
    }

    /**
     * @param array<string, bool|int|string|null> $value
     */
    public function change(array $value, DateTimeImmutable $now): void
    {
        $this->value = $value;
        $this->updatedAt = $now;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
