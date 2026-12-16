<?php

declare(strict_types=1);

namespace App\Shared\Application\Tenancy;

use LogicException;

final class TenantContextMissing extends LogicException
{
    public static function create(): self
    {
        return new self('No tenant context: tenant-owned data was accessed before the tenant was resolved.');
    }
}
