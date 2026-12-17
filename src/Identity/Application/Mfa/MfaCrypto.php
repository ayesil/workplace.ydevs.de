<?php

declare(strict_types=1);

namespace App\Identity\Application\Mfa;

use App\Shared\Domain\Id\UserId;
use SensitiveParameter;

interface MfaCrypto
{
    /** Authenticated encryption bound to the account, so a secret copied to another account does not decrypt. */
    public function encryptSecret(#[SensitiveParameter] string $secret, UserId $user): string;

    public function decryptSecret(string $ciphertext, UserId $user): string;

    /** Keyed hash of a normalised recovery code; a database dump alone cannot test guesses. */
    public function hashRecoveryCode(#[SensitiveParameter] string $normalisedCode): string;
}
