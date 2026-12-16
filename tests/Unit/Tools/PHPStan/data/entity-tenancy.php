<?php

declare(strict_types=1);

namespace EntityTenancyFixtures;

use App\Shared\Domain\Tenancy\PlatformScoped;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use Doctrine\ORM\Mapping as ORM;
use LogicException;

#[ORM\Entity]
final class OwnedEntity implements TenantOwned
{
    public function tenantId(): TenantId
    {
        throw new LogicException();
    }
}

#[ORM\Entity]
#[PlatformScoped(reason: 'test')]
final class PlatformEntity
{
}

#[ORM\Entity]
final class UndeclaredEntity
{
}

#[ORM\Entity]
#[PlatformScoped(reason: 'test')]
final class BothEntity implements TenantOwned
{
    public function tenantId(): TenantId
    {
        throw new LogicException();
    }
}

final class NotAnEntity
{
}
