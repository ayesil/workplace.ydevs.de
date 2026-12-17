<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Role;

use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

/**
 * A named set of permissions inside one tenant (S01-B25). Roles are an admin
 * tool only: business code checks permissions, never role names.
 */
#[ORM\Entity]
#[ORM\Table(name: 'tenant_role')]
#[ORM\UniqueConstraint(name: 'uniq_tenant_role_name', columns: ['tenant_id', 'name'])]
#[ORM\UniqueConstraint(name: 'uniq_tenant_role_template', columns: ['tenant_id', 'template'])]
class Role implements TenantOwned
{
    public const int MAX_NAME_LENGTH = 80;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(length: self::MAX_NAME_LENGTH)]
    private string $name;

    /** @var Collection<int, RolePermission> */
    #[ORM\OneToMany(targetEntity: RolePermission::class, mappedBy: 'role', cascade: ['persist'], orphanRemoval: true)]
    private Collection $permissions;

    public function __construct(
        RoleId $id,
        TenantId $tenant,
        string $name,
        #[ORM\Column(length: 20, nullable: true)]
        private ?string $template,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
    ) {
        $this->id = $id->uuid();
        $this->tenantId = $tenant->uuid();
        $this->name = $this->validName($name);
        $this->permissions = new ArrayCollection();
    }

    public function id(): RoleId
    {
        return RoleId::fromUuid($this->id);
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function name(): string
    {
        return $this->name;
    }

    /** The template key (`owner`, `admin`, …) or null for a custom role. */
    public function template(): ?string
    {
        return $this->template;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function rename(string $name): void
    {
        $this->name = $this->validName($name);
    }

    /**
     * @return list<string> sorted
     */
    public function permissionNames(): array
    {
        $names = array_values(array_map(static fn (RolePermission $permission): string => $permission->permission(), $this->permissions->toArray()));
        sort($names);

        return $names;
    }

    public function grant(string $permission): void
    {
        if (!\in_array($permission, $this->permissionNames(), true)) {
            $this->permissions->add(new RolePermission(Uuid::v7(), $this, $permission));
        }
    }

    public function revoke(string $permission): void
    {
        foreach ($this->permissions as $entry) {
            if ($entry->permission() === $permission) {
                $this->permissions->removeElement($entry);
            }
        }
    }

    /**
     * @param list<string> $permissions
     */
    public function replacePermissions(array $permissions): void
    {
        foreach (array_diff($this->permissionNames(), $permissions) as $removed) {
            $this->revoke($removed);
        }

        foreach ($permissions as $permission) {
            $this->grant($permission);
        }
    }

    private function validName(string $name): string
    {
        $name = trim($name);
        if ('' === $name || mb_strlen($name) > self::MAX_NAME_LENGTH) {
            throw new InvalidArgumentException(\sprintf('A role name has 1 to %d characters.', self::MAX_NAME_LENGTH));
        }

        return $name;
    }
}
