<?php

declare(strict_types=1);

namespace App\Identity\UI\Http\Security;

use Symfony\Component\Security\Core\Exception\AuthenticationException;

final class LoginRateLimited extends AuthenticationException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('Too many sign-in attempts.');
    }

    public function getMessageKey(): string
    {
        return 'Too many sign-in attempts.';
    }
}
