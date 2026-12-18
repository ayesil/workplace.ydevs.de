<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Invitation;

/** E-mail invitations wait in a queue because the SMTP account has an hourly limit (S03-O03). */
enum MailStatus: string
{
    case None = 'none';
    case Queued = 'queued';
    case Sent = 'sent';
}
