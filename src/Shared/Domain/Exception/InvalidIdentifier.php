<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

use InvalidArgumentException;

final class InvalidIdentifier extends InvalidArgumentException
{
    public static function forType(string $type): self
    {
        return new self(\sprintf('The value is not a valid %s.', $type));
    }
}
