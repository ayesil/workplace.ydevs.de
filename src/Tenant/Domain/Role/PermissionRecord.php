<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Role;

use App\Shared\Domain\Tenancy\PlatformScoped;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * A row per registered permission, written by `app:permissions:sync`
 * (S01-B24). The code registry is the source; the table lets SQL reports and
 * later admin tools see the same list.
 */
#[ORM\Entity]
#[ORM\Table(name: 'permission')]
#[PlatformScoped(reason: 'Permission names are the same for every tenant.')]
class PermissionRecord
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 120)]
        private string $name,
        #[ORM\Column(length: 255)]
        private string $description,
        #[ORM\Column]
        private bool $administrative,
        #[ORM\Column]
        private DateTimeImmutable $syncedAt,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function update(string $description, bool $administrative, DateTimeImmutable $now): void
    {
        $this->description = $description;
        $this->administrative = $administrative;
        $this->syncedAt = $now;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function isAdministrative(): bool
    {
        return $this->administrative;
    }
}
