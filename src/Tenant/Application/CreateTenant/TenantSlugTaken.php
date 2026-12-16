<?php

declare(strict_types=1);

namespace App\Tenant\Application\CreateTenant;

use DomainException;

final class TenantSlugTaken extends DomainException
{
    public static function create(string $slug): self
    {
        return new self(\sprintf('The tenant slug "%s" is already taken.', $slug));
    }
}
