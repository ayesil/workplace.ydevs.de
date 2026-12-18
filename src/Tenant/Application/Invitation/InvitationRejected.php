<?php

declare(strict_types=1);

namespace App\Tenant\Application\Invitation;

use RuntimeException;

/** The invitation is valid, but the input is not (for example the password policy). */
final class InvitationRejected extends RuntimeException
{
    /**
     * @param array<string, string> $violations field => translation key
     */
    public function __construct(public readonly array $violations)
    {
        parent::__construct('The invitation was not accepted.');
    }
}
