<?php

declare(strict_types=1);

namespace App\Identity\Application\Login;

use SensitiveParameter;

interface PasswordHasher
{
    public function hash(#[SensitiveParameter] string $plainPassword): string;

    public function verify(string $hash, #[SensitiveParameter] string $plainPassword): bool;

    public function needsRehash(string $hash): bool;
}
