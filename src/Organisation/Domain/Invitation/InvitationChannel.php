<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Invitation;

/** E-mail link, printed QR card with fallback code, or a one-time code told in person. */
enum InvitationChannel: string
{
    case Email = 'email';
    case Qr = 'qr';
    case Code = 'code';
}
