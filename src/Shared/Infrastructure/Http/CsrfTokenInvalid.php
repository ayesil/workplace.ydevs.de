<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Lets the SPA tell a stale CSRF token (fetch a new one, retry once) from a missing permission. */
final class CsrfTokenInvalid extends AccessDeniedHttpException
{
    public function __construct()
    {
        parent::__construct('The CSRF token is missing or invalid.');
    }
}
