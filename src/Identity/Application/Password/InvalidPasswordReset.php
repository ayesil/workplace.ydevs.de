<?php

declare(strict_types=1);

namespace App\Identity\Application\Password;

use RuntimeException;

final class InvalidPasswordReset extends RuntimeException
{
    /**
     * @param array<string, string> $violations field => translation key
     */
    public function __construct(public readonly array $violations)
    {
        parent::__construct('The password reset was rejected.');
    }
}
