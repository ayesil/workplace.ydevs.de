<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use SensitiveParameter;

interface InvitationMailer
{
    public function send(string $email, ?string $firstName, string $tenantName, string $inviterName, #[SensitiveParameter] string $token, int $validDays, string $locale): void;
}
