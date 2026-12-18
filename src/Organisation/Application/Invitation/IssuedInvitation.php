<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use App\Organisation\Domain\Invitation\Invitation;

/** The invitation and, for one-time codes, the code: shown once, never stored. */
final readonly class IssuedInvitation
{
    public function __construct(
        public Invitation $invitation,
        public ?string $code = null,
    ) {
    }
}
