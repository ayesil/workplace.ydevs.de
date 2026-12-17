<?php

declare(strict_types=1);

namespace App\Identity\Domain\Mfa;

use App\Shared\Domain\Id\UserId;

interface RecoveryCodeRepository
{
    public function add(RecoveryCode $code): void;

    public function findByHash(string $codeHash): ?RecoveryCode;

    public function countUnused(UserId $user): int;

    public function removeAllForUser(UserId $user): void;
}
