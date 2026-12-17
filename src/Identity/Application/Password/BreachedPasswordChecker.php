<?php

declare(strict_types=1);

namespace App\Identity\Application\Password;

use SensitiveParameter;

interface BreachedPasswordChecker
{
    /**
     * True when the password appears in a known breach, false when it does
     * not, null when the check could not run.
     */
    public function isBreached(#[SensitiveParameter] string $plainPassword): ?bool;
}
