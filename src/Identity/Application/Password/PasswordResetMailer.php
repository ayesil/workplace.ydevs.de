<?php

declare(strict_types=1);

namespace App\Identity\Application\Password;

use App\Identity\Domain\User;
use DateTimeImmutable;
use SensitiveParameter;

interface PasswordResetMailer
{
    /** Queues the e-mail; it must not be sent during the request (timing, S01-B17). */
    public function send(User $user, #[SensitiveParameter] string $token, DateTimeImmutable $expiresAt): void;
}
