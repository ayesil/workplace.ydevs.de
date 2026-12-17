<?php

declare(strict_types=1);

namespace App\Identity\Domain\Mfa;

use App\Shared\Domain\Id\UserId;

interface MfaTotpRepository
{
    public function add(MfaTotp $totp): void;

    public function findForUser(UserId $user): ?MfaTotp;

    public function remove(MfaTotp $totp): void;

    /**
     * @return list<MfaTotp>
     */
    public function all(): array;
}
