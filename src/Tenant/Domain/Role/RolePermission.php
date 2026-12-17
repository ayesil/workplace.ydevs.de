<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Role;

use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'tenant_role_permission')]
#[ORM\UniqueConstraint(name: 'uniq_tenant_role_permission', columns: ['tenant_id', 'role_id', 'permission'])]
#[ORM\Index(name: 'idx_tenant_role_permission_name', columns: ['tenant_id', 'permission'])]
class RolePermission implements TenantOwned
{
    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        #[ORM\ManyToOne(targetEntity: Role::class, inversedBy: 'permissions')]
        #[ORM\JoinColumn(name: 'role_id', nullable: false, onDelete: 'CASCADE')]
        private Role $role,
        #[ORM\Column(length: 120)]
        private string $permission,
    ) {
        $this->tenantId = $role->tenantId()->uuid();
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function role(): Role
    {
        return $this->role;
    }

    public function permission(): string
    {
        return $this->permission;
    }
}
