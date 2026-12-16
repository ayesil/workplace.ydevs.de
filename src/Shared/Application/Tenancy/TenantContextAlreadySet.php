<?php

declare(strict_types=1);

namespace App\Shared\Application\Tenancy;

use LogicException;

final class TenantContextAlreadySet extends LogicException
{
    public static function create(): self
    {
        return new self('The tenant context is already set to another tenant; it cannot change within one request or message.');
    }
}
