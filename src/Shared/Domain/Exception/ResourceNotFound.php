<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

use RuntimeException;

/**
 * A resource does not exist or belongs to another tenant. Both cases look the
 * same to the client (404), so the existence of other tenants' data never leaks.
 */
final class ResourceNotFound extends RuntimeException
{
    public static function of(string $type): self
    {
        return new self(\sprintf('%s not found.', $type));
    }
}
