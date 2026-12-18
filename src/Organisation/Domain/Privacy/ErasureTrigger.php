<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Privacy;

enum ErasureTrigger: string
{
    /** Art. 17 request handled by HR or the owner. */
    case Request = 'request';
    /** The retention period after deactivation ended (S03-B16). */
    case Retention = 'retention';
}
