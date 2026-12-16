<?php

declare(strict_types=1);

namespace App\Identity\Application\Password;

enum PasswordViolation: string
{
    case TooShort = 'validation.password.too_short';
    case TooLong = 'validation.password.too_long';
    case Breached = 'validation.password.breached';
}
