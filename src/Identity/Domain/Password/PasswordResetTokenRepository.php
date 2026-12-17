<?php

declare(strict_types=1);

namespace App\Identity\Domain\Password;

use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;

interface PasswordResetTokenRepository
{
    public function add(PasswordResetToken $token): void;

    public function findByHash(string $tokenHash): ?PasswordResetToken;

    /**
     * @return list<PasswordResetToken>
     */
    public function usableForUser(UserId $user, DateTimeImmutable $now): array;

    public function purgeExpiredBefore(DateTimeImmutable $before): int;
}
